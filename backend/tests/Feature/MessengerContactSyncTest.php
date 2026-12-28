<?php

namespace Tests\Feature;

use App\Models\MessengerContact;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MessengerContactSyncTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/messenger/contacts/sync';

    private function row(string $id, string $name): array
    {
        return ['conversation_id' => $id, 'contact_name' => $name, 'conversation_url' => 'https://www.facebook.com/messages/t/'.$id];
    }

    private function sync(array $contacts, string $token = 'secret-token')
    {
        return $this->withToken($token)->postJson(self::URL, ['facebook_account_name' => 'Chanh Dây', 'contacts' => $contacts]);
    }

    public function test_requires_configured_token(): void
    {
        config(['services.messenger.sync_token' => null]);
        $this->sync([$this->row('1', 'A')])->assertStatus(503);

        config(['services.messenger.sync_token' => 'secret-token']);
        $this->sync([$this->row('1', 'A')], 'wrong')->assertStatus(401);
        $this->assertSame(0, MessengerContact::count());
    }

    public function test_creates_then_updates_without_touching_phone(): void
    {
        config(['services.messenger.sync_token' => 'secret-token']);
        $this->sync([$this->row('100000261441286', 'Dao Quan'), $this->row('61595066275091', 'Nguyễn Văn Sơn')])
            ->assertOk()->assertExactJson(['created' => 2, 'updated' => 0]);

        $contact = MessengerContact::where('conversation_id', '100000261441286')->first();
        $contact->assignPhone('0912345678');
        $firstSeen = $contact->fresh()->first_seen_at;
        $this->travel(1)->hours();

        $this->sync([$this->row('100000261441286', 'Đào Quân'), $this->row('61595066275091', 'Nguyễn Văn Sơn')])
            ->assertOk()->assertExactJson(['created' => 0, 'updated' => 2]);

        $contact = $contact->fresh();
        $this->assertSame('Đào Quân', $contact->contact_name);
        $this->assertSame('0912345678', $contact->phone);
        $this->assertNotNull($contact->customer_id);
        $this->assertTrue($contact->first_seen_at->equalTo($firstSeen));
        $this->assertTrue($contact->last_seen_at->greaterThan($firstSeen));
    }

    public function test_duplicate_ids_in_batch_count_once(): void
    {
        config(['services.messenger.sync_token' => 'secret-token']);
        $this->sync([$this->row('42', 'Old'), $this->row('42', 'New')])
            ->assertOk()->assertExactJson(['created' => 1, 'updated' => 0]);
        $this->assertSame('New', MessengerContact::sole()->contact_name);
    }

    public function test_lists_contacts_paginated_with_phone_and_total(): void
    {
        config(['services.messenger.sync_token' => 'secret-token']);
        $this->getJson('/api/messenger/contacts?facebook_account_name=Chanh+D%C3%A2y')->assertStatus(401);

        $this->sync(array_map(fn ($i) => $this->row((string) $i, 'K'.$i), range(1, 25)))->assertOk();
        $this->withToken('secret-token')->postJson(self::URL, ['facebook_account_name' => 'Khác', 'contacts' => [$this->row('999', 'Other')]])->assertOk();
        MessengerContact::where('conversation_id', '1')->first()->assignPhone('0901234567');

        $first = $this->withToken('secret-token')->getJson('/api/messenger/contacts?facebook_account_name=Chanh+D%C3%A2y&per_page=20')
            ->assertOk()->assertJsonPath('total', 25)->assertJsonPath('last_page', 2)->assertJsonCount(20, 'data');
        $this->assertSame(['conversation_id', 'contact_name', 'conversation_url', 'phone', 'customer_name', 'last_seen_at', 'last_message_at', 'last_message_label', 'last_sent_message_key', 'blocked_at', 'blocked_reason'], array_keys($first->json('data.0')));
        $this->assertSame('0901234567', collect($first->json('data'))->firstWhere('conversation_id', '1')['phone']);

        $this->withToken('secret-token')->getJson('/api/messenger/contacts?facebook_account_name=Chanh+D%C3%A2y&per_page=20&page=2')
            ->assertOk()->assertJsonCount(5, 'data')->assertJsonPath('current_page', 2);
    }

    public function test_stores_last_message_time_and_lists_it(): void
    {
        config(['services.messenger.sync_token' => 'secret-token']);
        $row = $this->row('7', 'A') + ['last_message_at' => '2026-11-19T08:00:00+07:00', 'last_message_label' => '5 tuần trước'];
        $this->sync([$row, $this->row('8', 'B')])->assertOk();

        $contact = MessengerContact::where('conversation_id', '7')->first();
        $this->assertTrue($contact->last_message_at->equalTo('2026-11-19T01:00:00Z'));
        $this->assertSame('5 tuần trước', $contact->last_message_label);
        $this->assertNull(MessengerContact::where('conversation_id', '8')->first()->last_message_at);

        // A later scan without a time keeps the stored one.
        $this->sync([$this->row('7', 'A')])->assertOk();
        $this->assertSame('5 tuần trước', $contact->fresh()->last_message_label);

        // The time is captured once: a later scan with a newer label does not overwrite it...
        $this->sync([$this->row('7', 'A') + ['last_message_at' => '2026-12-24T08:00:00+07:00', 'last_message_label' => '2 giờ trước']])->assertOk();
        $this->assertSame('5 tuần trước', $contact->fresh()->last_message_label);
        $this->assertTrue($contact->fresh()->last_message_at->equalTo('2026-11-19T01:00:00Z'));

        // ...but a contact saved before the feature existed (no time yet) gets it on the next scan.
        $this->sync([$this->row('8', 'B') + ['last_message_at' => '2026-12-20T08:00:00+07:00', 'last_message_label' => '4 ngày trước']])->assertOk();
        $this->assertSame('4 ngày trước', MessengerContact::where('conversation_id', '8')->first()->last_message_label);

        $item = collect($this->withToken('secret-token')->getJson('/api/messenger/contacts?facebook_account_name=Chanh+D%C3%A2y')->json('data'))
            ->firstWhere('conversation_id', '7');
        $this->assertSame('5 tuần trước', $item['last_message_label']);
        $this->assertNotNull($item['last_message_at']);

        $this->sync([$this->row('9', 'C') + ['last_message_at' => 'không phải ngày']])->assertStatus(422);
    }

    public function test_filters_by_weeks_since_last_message(): void
    {
        config(['services.messenger.sync_token' => 'secret-token']);
        $this->freezeSecond();
        foreach (['1' => 3, '2' => 7, '3' => 13, '4' => 14, '5' => 19 * 7, '6' => 20 * 7, '7' => null] as $id => $days) {
            MessengerContact::create(['facebook_account_name' => 'Chanh Dây', 'conversation_id' => (string) $id, 'contact_name' => 'K'.$id,
                'conversation_url' => 'https://www.facebook.com/messages/t/'.$id, 'last_seen_at' => now(),
                'last_message_at' => $days === null ? null : now()->subDays($days)]);
        }
        $get = fn (string $weeks) => $this->withToken('secret-token')
            ->getJson('/api/messenger/contacts?facebook_account_name=Chanh+D%C3%A2y&last_message_weeks='.$weeks);

        $this->assertSame(['1'], $get('0')->json('data.*.conversation_id'));
        $this->assertSame(['2', '3'], $get('1')->json('data.*.conversation_id'));
        $this->assertSame(['5'], $get('19')->json('data.*.conversation_id'));
        $this->assertSame(['2', '3', '4', '5'], $get('1-19')->json('data.*.conversation_id'));
        $get('abc')->assertStatus(422);
    }

    public function test_unsent_only_excludes_sent_and_orders_by_first_seen_at(): void
    {
        config(['services.messenger.sync_token' => 'secret-token']);
        $this->sync([$this->row('1', 'A'), $this->row('2', 'B')])->assertOk();
        $this->travel(1)->hours();
        $this->sync([$this->row('3', 'C')])->assertOk();
        MessengerContact::where('conversation_id', '2')->first()->markSent('a1');

        $result = $this->withToken('secret-token')->getJson('/api/messenger/contacts?facebook_account_name=Chanh+D%C3%A2y&unsent_only=1')->assertOk();
        $this->assertSame(['1', '3'], collect($result->json('data'))->pluck('conversation_id')->all());
    }

    public function test_last_message_date_range_filters(): void
    {
        config(['services.messenger.sync_token' => 'secret-token']);
        $this->sync([$this->row('1', 'A') + ['last_message_at' => '2026-12-01T00:00:00Z'], $this->row('2', 'B') + ['last_message_at' => '2026-12-20T00:00:00Z']])->assertOk();

        $result = $this->withToken('secret-token')->getJson('/api/messenger/contacts?facebook_account_name=Chanh+D%C3%A2y&last_message_from=2026-12-10')->assertOk();
        $this->assertSame(['2'], collect($result->json('data'))->pluck('conversation_id')->all());
    }

    public function test_unsent_only_orders_by_first_seen_at_then_id_for_stable_paging(): void
    {
        config(['services.messenger.sync_token' => 'secret-token']);
        $this->sync([$this->row('1', 'A'), $this->row('2', 'B')])->assertOk();

        DB::enableQueryLog();
        $this->withToken('secret-token')->getJson('/api/messenger/contacts?facebook_account_name=Chanh+D%C3%A2y&unsent_only=1')->assertOk();
        $log = DB::getQueryLog();
        DB::disableQueryLog();

        $select = null;
        foreach ($log as $entry) {
            if (str_contains($entry['query'], 'order by')) {
                $select = $entry;
            }
        }
        $this->assertNotNull($select, 'expected the contacts select query to be logged');
        $this->assertMatchesRegularExpression('/order by .*?first_seen_at.*? asc, .*?id.*? asc/i', $select['query']);
    }

    public function test_last_message_to_date_includes_whole_day_in_app_timezone(): void
    {
        config(['services.messenger.sync_token' => 'secret-token']);
        $this->sync([
            $this->row('1', 'A') + ['last_message_at' => '2026-12-10T22:00:00+07:00'],
            $this->row('2', 'B') + ['last_message_at' => '2026-12-11T01:00:00+07:00'],
        ])->assertOk();

        $result = $this->withToken('secret-token')->getJson('/api/messenger/contacts?facebook_account_name=Chanh+D%C3%A2y&last_message_to=2026-12-10')->assertOk();
        $this->assertSame(['1'], collect($result->json('data'))->pluck('conversation_id')->all());
    }

    public function test_last_message_from_converts_utc_offset_to_app_timezone(): void
    {
        config(['services.messenger.sync_token' => 'secret-token']);
        $this->sync([
            $this->row('1', 'A') + ['last_message_at' => '2026-12-09T18:00:00+07:00'],
            $this->row('2', 'B') + ['last_message_at' => '2026-12-10T08:00:00+07:00'],
        ])->assertOk();

        // 2026-12-10T00:30:00Z == 2026-12-10T07:30:00+07:00
        $result = $this->withToken('secret-token')
            ->getJson('/api/messenger/contacts?facebook_account_name=Chanh+D%C3%A2y&last_message_from='.urlencode('2026-12-10T00:30:00Z'))
            ->assertOk();
        $this->assertSame(['2'], collect($result->json('data'))->pluck('conversation_id')->all());
    }

    public function test_rejects_foreign_url_and_oversized_batch(): void
    {
        config(['services.messenger.sync_token' => 'secret-token']);
        $this->sync([['conversation_id' => '1', 'contact_name' => 'A', 'conversation_url' => 'https://evil.test/messages/t/1']])->assertStatus(422);
        $this->sync([['conversation_id' => '1', 'contact_name' => 'A', 'conversation_url' => 'https://www.facebook.com/messages/t/2']])->assertStatus(422);
        $this->sync(array_map(fn ($i) => $this->row((string) $i, 'K'.$i), range(1, 501)))->assertStatus(422);
        $this->assertSame(0, MessengerContact::count());
    }

    public function test_searches_by_name_phone_or_messenger_link(): void
    {
        config(['services.messenger.sync_token' => 'secret-token']);
        foreach (['111' => 'Tran Lan', '222' => 'Le Binh', '1112' => 'Pham Huy'] as $id => $name) {
            $contact = \App\Models\MessengerContact::create(['facebook_account_name' => 'Shop', 'conversation_id' => (string) $id, 'contact_name' => $name,
                'conversation_url' => 'https://www.facebook.com/messages/t/'.$id, 'first_seen_at' => now(), 'last_seen_at' => now()]);
            if ($id === 222) {
                $contact->assignPhone('0912000999');
            }
        }
        $ids = fn (string $term) => $this->withToken('secret-token')
            ->getJson('/api/messenger/contacts?unsent_only=1&facebook_account_name=Shop&search='.urlencode($term))->assertOk()->json('data.*.conversation_id');

        $this->assertSame(['111'], $ids('lan'));
        $this->assertSame(['222'], $ids('+84 912 000 999'));
        $this->assertSame(['111'], $ids('https://www.facebook.com/messages/t/111/'));
        $this->assertSame(['1112'], $ids('https://www.facebook.com/messages/e2ee/t/1112?x=1'));
        $this->assertSame(['111'], $ids('111'));
        $this->assertSame([], $ids('https://www.facebook.com/messages/t/999'));
        $this->assertSame([], $ids('%'));
        \App\Models\MessengerContact::where('conversation_id', '111')->first()->markBlocked('x');
        $this->assertSame([], $ids('lan'));
    }
}
