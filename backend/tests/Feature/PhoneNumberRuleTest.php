<?php

namespace Tests\Feature;

use App\Filament\Resources\Customers\CreateCustomer;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\StaffMembers\ManageStaffMembers;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Rules\PhoneNumber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Livewire\Livewire;
use Tests\TestCase;

class PhoneNumberRuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_ten_digits_from_0_or_eleven_from_84(): void
    {
        $passes = fn (string $phone): bool => Validator::make(['phone' => $phone], ['phone' => new PhoneNumber])->passes();
        foreach (['0901234567', '84901234567', '+84901234567', '0901 234 567', '0901.234.567', '+84 (901) 234-567'] as $phone) {
            $this->assertTrue($passes($phone), $phone);
        }
        foreach (['090123456', '09012345678', '901234567', '1901234567', '8490123456', '849012345678', '0084901234567', '0901234567/0902', '0901234567a'] as $phone) {
            $this->assertFalse($passes($phone), $phone);
        }
    }

    public function test_admin_forms_apply_the_rule(): void
    {
        $admin = User::factory()->create(['email' => 'admin@chanhdayngocthuytien.vn']);
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);
        $product = Product::create(['name' => 'NTT One', 'slug' => 'ntt-one', 'category' => 'seedlings', 'price' => 100, 'is_active' => true]);
        $quick = ['customer_name' => 'A', 'product_id' => $product->id, 'quantity' => 1, 'address' => 'x'];

        Livewire::test(ListOrders::class)->callAction('quickOrder', $quick + ['phone' => '09012345678'])->assertHasActionErrors(['phone']);
        Livewire::test(ListOrders::class)->callAction('quickOrder', $quick + ['phone' => '84901234567'])->assertHasNoActionErrors();
        $order = Order::sole();
        $this->assertSame(['0901234567', '0901234567'], [$order->phone, Customer::sole()->phone]);

        Livewire::test(EditOrder::class, ['record' => $order->id])->fillForm(['phone' => '123456789'])->call('save')->assertHasFormErrors(['phone']);
        Livewire::test(CreateCustomer::class)->fillForm(['name' => 'B', 'phone' => '02691234567'])->call('create')->assertHasFormErrors(['phone']);
        Livewire::test(ManageStaffMembers::class)->callAction('create', ['name' => 'C', 'phone' => '12345'])->assertHasActionErrors(['phone']);

        // An order saved before the rule can still be edited without touching its phone.
        $order->forceFill(['phone' => '09012345678'])->saveQuietly();
        Livewire::test(EditOrder::class, ['record' => $order->id])->fillForm(['note' => 'ok'])->call('save')->assertHasNoFormErrors();
        $this->assertSame(['09012345678', 'ok'], [$order->fresh()->phone, $order->fresh()->note]);
    }
}
