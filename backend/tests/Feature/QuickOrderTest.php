<?php

namespace Tests\Feature;

use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class QuickOrderTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-30 09:15:00');
        $this->actingAs(User::factory()->create(['admin_role' => 'sales', 'email' => 'sales@chanhdayngocthuytien.vn']));
        $this->product = Product::create(['name' => 'NTT One', 'slug' => 'ntt-one', 'category' => 'seedlings', 'price' => 2250000, 'is_active' => true]);
    }

    public function test_creates_an_order_that_can_be_completed_later(): void
    {
        Livewire::test(ListOrders::class)->mountAction('quickOrder')
            ->assertActionDataSet(fn (array $data): bool => str_starts_with((string) $data['ordered_at'], '2026-12-30 09:15'))
            ->setActionData(['customer_name' => 'Chị Lan', 'phone' => '0901 234 567', 'product_id' => $this->product->id, 'quantity' => 2.5, 'address' => 'Thôn 3'])
            ->callMountedAction()->assertHasNoActionErrors()->assertNotified();

        $order = Order::sole();
        $this->assertSame(['Chị Lan', 'Thôn 3', 'pending_confirmation', 5625000], [$order->customer_name, $order->address, $order->status, $order->subtotal]);
        $this->assertSame(Customer::sole()->id, $order->customer_id);
        $this->assertSame('0901234567', Customer::sole()->phone);
        $this->assertSame('2026-12-30', $order->closed_date->toDateString());
        $this->assertSame('2026-12-30 09:15', $order->created_at->format('Y-m-d H:i'));
        $this->assertSame('2.50', $order->items()->sole()->quantity);

        $this->assertSame([$this->product->id, 'NTT One', 2250000], [$order->items()->sole()->product_id, $order->items()->sole()->product_name, $order->items()->sole()->unit_price]);

        Livewire::test(EditOrder::class, ['record' => $order->id])->fillForm(['note' => 'Gọi trước'])->call('save')->assertHasNoFormErrors();
        $this->assertSame(['Gọi trước', 5625000], [$order->fresh()->note, $order->fresh()->subtotal]);
    }

    public function test_keeps_an_earlier_order_time_and_rejects_bad_input(): void
    {
        $valid = ['customer_name' => 'Anh Bình', 'phone' => null, 'product_id' => $this->product->id, 'quantity' => 1, 'address' => 'Thôn 1', 'ordered_at' => '2026-12-28 14:30:00'];
        Livewire::test(ListOrders::class)->callAction('quickOrder', $valid)->assertHasNoActionErrors();
        $order = Order::sole();
        $this->assertSame('2026-12-28 14:30', $order->created_at->format('Y-m-d H:i'));
        $this->assertSame([null, Order::WALK_IN], [$order->customer_id, $order->customer_type]);

        Livewire::test(ListOrders::class)
            ->callAction('quickOrder', ['customer_name' => '', 'quantity' => 0, 'address' => '', 'ordered_at' => '2027-01-05 08:00:00'])
            ->assertHasActionErrors(['customer_name', 'product_id', 'quantity', 'address', 'ordered_at']);
        $hidden = Product::create(['name' => 'Cũ', 'slug' => 'cu', 'category' => 'seedlings', 'price' => 1, 'is_active' => false]);
        Livewire::test(ListOrders::class)->callAction('quickOrder', ['product_id' => $hidden->id] + $valid)->assertHasActionErrors(['product_id']);
        $this->assertSame(1, Order::count());
    }
}
