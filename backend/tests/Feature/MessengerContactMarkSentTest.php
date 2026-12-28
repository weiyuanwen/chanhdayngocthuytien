<?php

namespace Tests\Feature;

use App\Models\MessengerContact;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessengerContactMarkSentTest extends TestCase
{
    use RefreshDatabase;

    private function contact(string $account = 'Chanh Dây', string $id = '100000261441286'): MessengerContact
    {
        return MessengerContact::create(['facebook_account_name' => $account, 'conversation_id' => $id,
            'contact_name' => 'A', 'conversation_url' => 'https://www.facebook.com/messages/t/'.$id,
            'first_seen_at' => now(), 'last_seen_at' => now()]);
    }

    public function test_requires_configured_token(): void
    {
        config(['services.messenger.sync_token' => null]);
        $this->postJson('/api/messenger/contacts/1/mark-sent', [])->assertStatus(503);
        config(['services.messenger.sync_token' => 'secret-token']);
        $this->withToken('wrong')->postJson('/api/messenger/contacts/1/mark-sent', [])->assertStatus(401);
    }

    public function test_marks_sent_and_increments_count(): void
    {
        config(['services.messenger.sync_token' => 'secret-token']);
        $contact = $this->contact();
        $this->withToken('secret-token')
            ->postJson("/api/messenger/contacts/{$contact->conversation_id}/mark-sent",
                ['facebook_account_name' => 'Chanh Dây', 'attempt_id' => 'attempt-1'])
            ->assertOk()->assertJsonPath('sent_count', 1);
        $this->assertSame(1, $contact->fresh()->sent_count);
        $this->assertNotNull($contact->fresh()->last_sent_at);
    }

    public function test_retry_with_same_attempt_id_does_not_double_increment(): void
    {
        config(['services.messenger.sync_token' => 'secret-token']);
        $contact = $this->contact();
        $body = ['facebook_account_name' => 'Chanh Dây', 'attempt_id' => 'attempt-1'];
        $this->withToken('secret-token')->postJson("/api/messenger/contacts/{$contact->conversation_id}/mark-sent", $body)->assertOk();
        $this->withToken('secret-token')->postJson("/api/messenger/contacts/{$contact->conversation_id}/mark-sent", $body)
            ->assertOk()->assertJsonPath('sent_count', 1);
        $this->assertSame(1, $contact->fresh()->sent_count);
    }

    public function test_stores_message_and_truncates_instead_of_rejecting(): void
    {
        config(['services.messenger.sync_token' => 'secret-token']);
        $contact = $this->contact();
        $url = "/api/messenger/contacts/{$contact->conversation_id}/mark-sent";
        $this->withToken('secret-token')->postJson($url, ['facebook_account_name' => 'Chanh Dây', 'attempt_id' => 'a1', 'message' => 'Chào anh chị'])->assertOk();
        $this->assertSame('Chào anh chị', $contact->fresh()->last_sent_message);
        $this->withToken('secret-token')->postJson($url, ['facebook_account_name' => 'Chanh Dây', 'attempt_id' => 'a2', 'message' => str_repeat('ạ', 20001)])->assertOk();
        $this->assertSame(20000, mb_strlen($contact->fresh()->last_sent_message));
    }

    public function test_same_message_as_last_time_is_not_listed_but_a_different_one_is(): void
    {
        config(['services.messenger.sync_token' => 'secret-token']);
        $this->contact(id: '1');
        $this->contact(id: '2')->markSent('old');
        $this->contact(id: '3');
        $this->withToken('secret-token')->postJson('/api/messenger/contacts/1/mark-sent',
            ['facebook_account_name' => 'Chanh Dây', 'attempt_id' => 'a', 'message' => 'abc', 'message_key' => 'key-abc'])->assertOk();
        $list = fn (string $extra = '') => $this->withToken('secret-token')
            ->getJson('/api/messenger/contacts?facebook_account_name=Chanh+D%C3%A2y&unsent_only=1'.$extra)->assertOk()->json('data.*.conversation_id');

        $this->assertSame(['3'], $list());
        $this->assertSame(['3'], $list('&message_key=key-abc'));
        $this->assertSame(['3', '1'], $list('&message_key=key-xyz'));
    }

    public function test_blocked_contact_keeps_its_reason_and_is_not_listed_for_sending(): void
    {
        $this->postJson('/api/messenger/contacts/1/mark-blocked', [])->assertStatus(503);
        config(['services.messenger.sync_token' => 'secret-token']);
        $contact = $this->contact(id: '1');
        $this->contact(id: '2');
        $body = ['facebook_account_name' => 'Chanh Dây', 'reason' => 'Không thấy ô soạn tin nhắn'];
        $this->withToken('secret-token')->postJson('/api/messenger/contacts/1/mark-blocked', $body)->assertOk();
        $this->withToken('secret-token')->postJson('/api/messenger/contacts/1/mark-blocked', ['facebook_account_name' => 'Khác'] + $body)->assertStatus(404);

        $list = '/api/messenger/contacts?facebook_account_name=Chanh+D%C3%A2y';
        $this->assertSame(['2'], $this->getJson($list.'&unsent_only=1&message_key=k')->assertOk()->json('data.*.conversation_id'));
        $all = collect($this->getJson($list)->assertOk()->json('data'))->keyBy('conversation_id');
        $this->assertSame('Không thấy ô soạn tin nhắn', $all['1']['blocked_reason']);
        $this->assertNotNull($all['1']['blocked_at']);
        $this->assertSame(0, $contact->fresh()->sent_count);

        $contact->fresh()->markSent('a1'); // a message got through after all
        $this->assertNull($contact->fresh()->blocked_at);
    }

    public function test_different_attempt_id_increments_again(): void
    {
        config(['services.messenger.sync_token' => 'secret-token']);
        $contact = $this->contact();
        $base = ['facebook_account_name' => 'Chanh Dây'];
        $this->withToken('secret-token')->postJson("/api/messenger/contacts/{$contact->conversation_id}/mark-sent", $base + ['attempt_id' => 'attempt-1'])->assertOk();
        $this->withToken('secret-token')->postJson("/api/messenger/contacts/{$contact->conversation_id}/mark-sent", $base + ['attempt_id' => 'attempt-2'])
            ->assertOk()->assertJsonPath('sent_count', 2);
    }

    public function test_404_for_mismatched_account_or_unknown_conversation(): void
    {
        config(['services.messenger.sync_token' => 'secret-token']);
        $contact = $this->contact('Chanh Dây', '42');
        $this->withToken('secret-token')->postJson('/api/messenger/contacts/42/mark-sent', ['facebook_account_name' => 'Khác', 'attempt_id' => 'a'])->assertStatus(404);
        $this->withToken('secret-token')->postJson('/api/messenger/contacts/999/mark-sent', ['facebook_account_name' => 'Chanh Dây', 'attempt_id' => 'a'])->assertStatus(404);
        $this->assertSame(0, $contact->fresh()->sent_count);
    }
}
