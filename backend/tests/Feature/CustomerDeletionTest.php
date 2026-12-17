<?php

namespace Tests\Feature;

use App\Filament\Resources\Customers\ListCustomers;
use App\Models\Customer;
use App\Models\User;
use App\Support\CustomerDeletion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CustomerDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_unlocks_soft_deletion_for_authorized_staff(): void
    {
        $this->actingAs(User::factory()->create(['admin_role' => 'support']));
        $first = Customer::create(['name' => 'A', 'phone' => '0900000001', 'acquisition_channel' => 'website']);
        $second = Customer::create(['name' => 'B', 'phone' => '0900000002']);

        $page = Livewire::test(ListCustomers::class)
            ->assertTableBulkActionHidden('hideSelected')
            ->set('tableSearch', 'wrong-code');
        $this->assertFalse(CustomerDeletion::allowed());
        $page->set('tableSearch', '25251325')->assertSet('tableSearch', '')
            ->assertTableBulkActionVisible('hideSelected')
            ->callTableBulkAction('hideSelected', [$first, $second]);
        $this->assertSoftDeleted($first);
        $this->assertSoftDeleted($second);
    }

    public function test_unlock_requires_permission_and_expires(): void
    {
        $this->actingAs(User::factory()->create(['admin_role' => 'editor']));
        $this->assertFalse(CustomerDeletion::unlock('25251325'));
        $this->actingAs(User::factory()->create(['admin_role' => 'support']));
        $this->assertTrue(CustomerDeletion::unlock('25251325'));
        $this->travel(16)->minutes();
        $this->assertFalse(CustomerDeletion::allowed());
    }
}
