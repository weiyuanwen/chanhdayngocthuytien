<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\MessengerContact;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessengerContactPhoneTest extends TestCase
{
    use RefreshDatabase;

    private function contact(): MessengerContact
    {
        return MessengerContact::create([
            'facebook_account_name' => 'Chanh Dây',
            'conversation_id' => '100000261441286',
            'contact_name' => 'Dao Quan',
            'conversation_url' => 'https://www.facebook.com/messages/t/100000261441286',
            'first_seen_at' => now(),
            'last_seen_at' => now(),
        ]);
    }

    public function test_phone_links_existing_customer_without_renaming(): void
    {
        $customer = Customer::create(['name' => 'Chị Lan', 'phone' => '0901234567']);
        $contact = $this->contact();

        $contact->assignPhone('+84 901 234 567');

        $this->assertSame('0901234567', $contact->fresh()->phone);
        $this->assertSame($customer->id, $contact->fresh()->customer_id);
        $this->assertSame('Chị Lan', $customer->fresh()->name);
        $this->assertSame(1, Customer::count());
    }

    public function test_phone_creates_customer_when_missing(): void
    {
        $contact = $this->contact();

        $contact->assignPhone('0912345678');

        $customer = $contact->fresh()->customer;
        $this->assertSame('Dao Quan', $customer->name);
        $this->assertSame('0912345678', $customer->phone);
        $this->assertSame('facebook', $customer->acquisition_channel);
        $this->assertTrue($customer->messengerContacts->contains($contact));
    }

    public function test_blank_phone_unlinks(): void
    {
        $contact = $this->contact();
        $contact->assignPhone('0912345678');

        $contact->assignPhone('  ');

        $this->assertNull($contact->fresh()->phone);
        $this->assertNull($contact->fresh()->customer_id);
        $this->assertSame(1, Customer::count());
    }

    public function test_phone_matching_hidden_customer_restores_it(): void
    {
        $customer = Customer::create(['name' => 'Chị Lan', 'phone' => '0901234567']);
        $customer->delete();
        $contact = $this->contact();

        $contact->assignPhone('0901234567');

        $this->assertSame($customer->id, $contact->fresh()->customer_id);
        $this->assertFalse($customer->fresh()->trashed());
        $this->assertSame(1, Customer::withTrashed()->count());
    }
}
