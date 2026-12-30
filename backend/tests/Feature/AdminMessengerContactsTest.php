<?php

namespace Tests\Feature;

use App\Filament\Resources\Customers\CustomerMessengerContacts;
use App\Filament\Resources\MessengerContacts\EditMessengerContact;
use App\Filament\Resources\MessengerContacts\ListMessengerContacts;
use App\Models\Customer;
use App\Models\MessengerContact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminMessengerContactsTest extends TestCase
{
    use RefreshDatabase;

    private function contact(): MessengerContact
    {
        return MessengerContact::create([
            'facebook_account_name' => 'Chanh Dây', 'conversation_id' => '100000261441286', 'contact_name' => 'Dao Quan',
            'conversation_url' => 'https://www.facebook.com/messages/t/100000261441286', 'first_seen_at' => now(), 'last_seen_at' => now(),
        ]);
    }

    public function test_editor_cannot_access(): void
    {
        $this->actingAs(User::factory()->create(['admin_role' => 'editor', 'email' => 'editor'.uniqid().'@chanhdayngocthuytien.vn']));
        $this->get('/quan-tri/khach-messenger')->assertForbidden();
    }

    public function test_support_lists_and_sets_phone_linking_customer(): void
    {
        $this->actingAs(User::factory()->create(['admin_role' => 'support', 'email' => 'support'.uniqid().'@chanhdayngocthuytien.vn']));
        $contact = $this->contact();
        $this->get('/quan-tri/khach-messenger')->assertOk()->assertSee('Dao Quan');

        Livewire::test(EditMessengerContact::class, ['record' => $contact->id])
            ->fillForm(['phone' => '0901 234 567'])->call('save')->assertHasNoFormErrors();

        $this->assertSame('0901234567', $contact->fresh()->phone);
        $this->assertSame(Customer::sole()->id, $contact->fresh()->customer_id);
    }

    public function test_newly_scanned_contacts_come_first(): void
    {
        $this->actingAs(User::factory()->create(['admin_role' => 'support', 'email' => 'support'.uniqid().'@chanhdayngocthuytien.vn']));
        $new = $this->contact();
        // Added earlier, but seen again by a later scan.
        $old = MessengerContact::create(['conversation_id' => '42', 'contact_name' => 'Khách Cũ', 'first_seen_at' => now()->subDay(), 'last_seen_at' => now()->addMinute()]
            + $new->only('facebook_account_name', 'conversation_url'));

        Livewire::test(ListMessengerContacts::class)->assertCanSeeTableRecords([$new, $old], inOrder: true);
    }

    public function test_filters_by_sent_status_and_shows_message(): void
    {
        $this->actingAs(User::factory()->create(['admin_role' => 'support', 'email' => 'support'.uniqid().'@chanhdayngocthuytien.vn']));
        $sent = $this->contact();
        $sent->markSent('a1', 'Chào anh chị');
        $unsent = MessengerContact::create(['conversation_id' => '42', 'contact_name' => 'Chưa Gửi'] + $sent->only('facebook_account_name', 'conversation_url'));

        Livewire::test(ListMessengerContacts::class)
            ->assertCanSeeTableRecords([$sent, $unsent])->assertSee('Chào anh chị')
            ->filterTable('last_sent_at', true)->assertCanSeeTableRecords([$sent])->assertCanNotSeeTableRecords([$unsent])
            ->filterTable('last_sent_at', false)->assertCanSeeTableRecords([$unsent])->assertCanNotSeeTableRecords([$sent]);
    }

    public function test_shows_filters_and_unblocks_blocked_contacts(): void
    {
        $this->actingAs(User::factory()->create(['admin_role' => 'support', 'email' => 'support'.uniqid().'@chanhdayngocthuytien.vn']));
        $blocked = $this->contact();
        $blocked->markBlocked('Không thấy ô soạn tin nhắn');
        $open = MessengerContact::create(['conversation_id' => '42', 'contact_name' => 'Bình Thường'] + $blocked->only('facebook_account_name', 'conversation_url'));

        Livewire::test(ListMessengerContacts::class)->assertSee('Không thấy ô soạn tin nhắn')
            ->filterTable('blocked_at', true)->assertCanSeeTableRecords([$blocked])->assertCanNotSeeTableRecords([$open])
            ->resetTableFilters()->assertTableActionHidden('unblock', $open)->callTableAction('unblock', $blocked);
        $this->assertNull($blocked->fresh()->blocked_at);
    }

    public function test_invalid_phone_rejected(): void
    {
        $this->actingAs(User::factory()->create(['admin_role' => 'support', 'email' => 'support'.uniqid().'@chanhdayngocthuytien.vn']));
        $contact = $this->contact();

        Livewire::test(EditMessengerContact::class, ['record' => $contact->id])
            ->fillForm(['phone' => 'abc12'])->call('save')->assertHasFormErrors(['phone']);

        $this->assertNull($contact->fresh()->customer_id);
        $this->assertSame(0, Customer::count());
    }

    public function test_customer_page_lists_conversations(): void
    {
        $this->actingAs(User::factory()->create(['admin_role' => 'support', 'email' => 'support'.uniqid().'@chanhdayngocthuytien.vn']));
        $contact = $this->contact();
        $contact->assignPhone('0901234567');

        Livewire::test(CustomerMessengerContacts::class, ['record' => $contact->fresh()->customer])
            ->assertCanSeeTableRecords([$contact]);
    }
}
