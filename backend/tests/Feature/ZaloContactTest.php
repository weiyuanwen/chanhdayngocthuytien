<?php

namespace Tests\Feature;

use App\Filament\Resources\ZaloContacts\ListZaloContacts;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use App\Models\ZaloContact;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ZaloContactTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.messenger.sync_token' => 'secret-token']);
        $this->withToken('secret-token');
    }

    private function customer(string $phone, string $status = 'completed', ?string $delivered = null): Customer
    {
        $customer = Customer::create(['name' => 'Khách '.$phone, 'phone' => $phone, 'customer_type' => 'returning']);
        Order::create(['customer_id' => $customer->id, 'customer_name' => $customer->name, 'phone' => $phone, 'address' => 'Gia Lai', 'status' => $status,
            'customer_type' => 'returning', 'subtotal' => 0, 'payment_method' => 'cod', 'delivery_date' => $delivered ?? today()->toDateString()]);

        return $customer;
    }

    private function phones(string $query = ''): array
    {
        return $this->getJson('/api/zalo/contacts?'.$query)->assertOk()->json('data.*.phone');
    }

    public function test_requires_the_token(): void
    {
        $id = $this->customer('0901234567')->id;
        $this->withToken('wrong');
        $this->getJson('/api/zalo/contacts')->assertStatus(401);
        foreach (['profile', 'mark-sent', 'mark-blocked'] as $action) {
            $this->postJson("/api/zalo/contacts/$id/$action", [])->assertStatus(401);
        }
    }

    public function test_lists_only_past_customers_with_a_mobile_number(): void
    {
        $this->customer('0901234567');
        $this->customer('0901234568', 'confirmed');
        $this->customer('0901234569', 'cancelled');
        $this->customer('0901234570', 'returned');
        $this->customer('0263123456');
        $this->customer('84901234571234');
        $this->customer('0901234572')->delete();
        Customer::create(['name' => 'Chưa mua', 'phone' => '0901234573', 'customer_type' => 'new']);

        $this->assertSame(['0901234567'], $this->phones());
    }

    public function test_filters_by_weeks_since_the_last_delivery(): void
    {
        $this->customer('0901234567', delivered: today()->subWeeks(1)->toDateString());
        $old = $this->customer('0901234568', delivered: today()->subWeeks(20)->toDateString());
        $both = $this->customer('0901234569', delivered: today()->subWeeks(20)->toDateString());
        Order::create(['customer_id' => $both->id, 'customer_name' => 'B', 'phone' => $both->phone, 'address' => 'x', 'status' => 'completed', 'customer_type' => 'returning',
            'subtotal' => 0, 'payment_method' => 'cod', 'delivery_date' => today()->toDateString()]);

        $this->assertSame([$old->phone], $this->phones('last_order_weeks=13-25'));
        $this->assertSame(['0901234567', '0901234569'], $this->phones('last_order_weeks=0-3'));
        $this->getJson('/api/zalo/contacts?last_order_weeks=abc')->assertStatus(422);
    }

    public function test_profile_is_saved_without_renaming_the_customer(): void
    {
        $customer = $this->customer('0901234567');
        $body = ['zalo_name' => 'Lan Zalo', 'avatar_url' => 'https://ava.example/a.jpg?key=1', 'zalo_account_name' => 'Shop'];
        $this->postJson("/api/zalo/contacts/{$customer->id}/profile", $body)->assertOk();
        $this->postJson("/api/zalo/contacts/{$customer->id}/profile", ['zalo_name' => 'Lan Mới'] + $body)->assertOk();
        $this->postJson("/api/zalo/contacts/{$customer->id}/profile", ['avatar_url' => 'javascript:alert(1)'] + $body)->assertStatus(422);

        $contact = ZaloContact::sole();
        $this->assertSame(['Lan Mới', 'https://ava.example/a.jpg?key=1', 'Shop'], [$contact->zalo_name, $contact->avatar_url, $contact->zalo_account_name]);
        $this->assertSame('Khách 0901234567', $customer->fresh()->name);
        $this->assertSame(['0901234567'], $this->phones()); // found, not messaged yet
        $this->postJson('/api/zalo/contacts/999/profile', $body)->assertStatus(404);
    }

    public function test_sent_is_idempotent_and_the_same_message_is_not_repeated(): void
    {
        $customer = $this->customer('0901234567');
        $body = ['attempt_id' => 'a1', 'message' => 'Chào', 'message_key' => 'k1'];
        $this->postJson("/api/zalo/contacts/{$customer->id}/mark-sent", $body)->assertOk()->assertJsonPath('sent_count', 1);
        $this->postJson("/api/zalo/contacts/{$customer->id}/mark-sent", $body)->assertOk()->assertJsonPath('sent_count', 1);
        $new = $this->customer('0901234568');

        $this->assertSame([$new->phone], $this->phones());
        $this->assertSame([$new->phone], $this->phones('message_key=k1'));
        $this->assertSame([$new->phone, $customer->phone], $this->phones('message_key=k2'));
        $this->assertSame('Chào', ZaloContact::sole()->last_sent_message);
    }

    public function test_blocked_customers_are_not_listed_and_a_late_send_keeps_the_block(): void
    {
        $customer = $this->customer('0901234567');
        $this->postJson("/api/zalo/contacts/{$customer->id}/mark-blocked", ['reason' => 'Không tìm thấy số này trên Zalo'])->assertOk();
        $this->assertSame([], $this->phones('message_key=k'));
        $this->postJson("/api/zalo/contacts/{$customer->id}/mark-sent", ['attempt_id' => 'a'])->assertOk();
        $this->assertNotNull(ZaloContact::sole()->blocked_at);
    }

    public function test_admin_lists_blocks_and_unblocks(): void
    {
        $contact = ZaloContact::create(['customer_id' => $this->customer('0901234567')->id, 'zalo_name' => 'Lan Zalo']);
        $this->actingAs(User::factory()->create(['admin_role' => 'editor', 'email' => 'editor'.uniqid().'@chanhdayngocthuytien.vn']));
        $this->get('/quan-tri/khach-zalo')->assertForbidden();
        $this->actingAs(User::factory()->create(['admin_role' => 'support', 'email' => 'support'.uniqid().'@chanhdayngocthuytien.vn']));
        $this->get('/quan-tri/khach-zalo')->assertOk()->assertSee('Lan Zalo')->assertSee('0901234567');

        Livewire::test(ListZaloContacts::class)->callTableAction('block', $contact);
        $this->assertSame([], $this->phones());
        Livewire::test(ListZaloContacts::class)->filterTable('blocked_at', true)->assertCanSeeTableRecords([$contact])->callTableAction('unblock', $contact);
        $this->assertSame(['0901234567'], $this->phones());
    }

    public function test_searches_by_name_zalo_name_or_phone(): void
    {
        $a = $this->customer('0901234567');
        $a->update(['name' => 'Tran Lan']);
        $b = $this->customer('0912000999');
        $b->update(['name' => 'Le 100% Binh']);
        ZaloContact::create(['customer_id' => $b->id, 'zalo_name' => 'Vuon Xanh']);
        $this->customer('0933000111', 'cancelled')->update(['name' => 'Tran Huy']);

        foreach (['lan' => '0901234567', 'xanh' => '0912000999', '100%' => '0912000999', '34567' => '0901234567',
            '+84 901.234.567' => '0901234567', '0901 234' => '0901234567'] as $term => $phone) {
            $this->assertSame([$phone], $this->phones('search='.urlencode((string) $term)), (string) $term);
        }
        $this->assertSame([], $this->phones('search=huy'));
        $this->assertSame([], $this->phones('search=_'));
        $this->assertCount(2, $this->phones('search='));
    }
}
