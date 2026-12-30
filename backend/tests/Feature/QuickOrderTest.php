<?php

namespace Tests\Feature;

use App\Filament\Pages\Dashboard;
use App\Filament\Resources\Orders\Pages\CreateOrder;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Filament\Forms\Components\Select;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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
        $this->get('/quan-tri/don-hang')->assertOk()->assertSee('Đơn hàng')->assertDontSee('Đơn Đặt Hàng')->assertDontSee('Theo dõi đơn hàng');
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

    public function test_dashboard_opens_the_same_form(): void
    {
        $data = ['customer_name' => 'Chị Lan', 'phone' => '0901234567', 'product_id' => $this->product->id, 'quantity' => 2, 'address' => 'Thôn 3'];
        $this->get('/quan-tri')->assertOk()->assertSee("mountAction('quickOrder')", false);
        Livewire::test(Dashboard::class)->callAction('quickOrder', $data)->assertHasNoActionErrors()->assertNotified();
        $this->assertSame(4500000, Order::sole()->subtotal);

        $this->actingAs(User::factory()->create(['admin_role' => 'support', 'email' => 'support@chanhdayngocthuytien.vn']));
        $canCreate = \App\Filament\Resources\Orders\OrderResource::canCreate();
        $this->assertSame($canCreate, str_contains($this->get('/quan-tri')->assertOk()->getContent(), "mountAction('quickOrder')"));
    }

    public function test_saves_the_selected_province_district_and_ward(): void
    {
        DB::table('address_units')->insert([
            ['level' => 'province', 'code' => 'P1', 'name' => 'Gia Lai', 'type' => 'Tỉnh', 'province_code' => null, 'district_code' => null],
            ['level' => 'district', 'code' => 'D1', 'name' => 'Chư Sê', 'type' => 'Huyện', 'province_code' => 'P1', 'district_code' => null],
            ['level' => 'ward', 'code' => 'W1', 'name' => 'Ia Blang', 'type' => 'Xã', 'province_code' => 'P1', 'district_code' => 'D1'],
            ['level' => 'province', 'code' => 'P2', 'name' => 'Đắk Lắk', 'type' => 'Tỉnh', 'province_code' => null, 'district_code' => null],
        ]);
        $data = ['customer_name' => 'Chị Lan', 'phone' => '0901234567', 'product_id' => $this->product->id, 'quantity' => 1, 'address' => 'Thôn 3'];
        $picked = ['province_code' => 'P1', 'district_code' => 'D1', 'ward_code' => 'W1'];

        Livewire::test(ListOrders::class)->callAction('quickOrder', $data + $picked)->assertHasNoActionErrors();
        $this->assertSame(['address' => 'Thôn 3'] + $picked, Order::sole()->only(['address', 'province_code', 'district_code', 'ward_code']));
        $this->assertSame($picked, Customer::sole()->only(array_keys($picked)));

        Livewire::test(ListOrders::class)->mountAction('quickOrder')->setActionData($data + $picked)
            ->set('mountedActions.0.data.province_code', 'P2')
            ->assertActionDataSet(['district_code' => null, 'ward_code' => null]);
    }

    public function test_orders_only_offer_the_sales_provinces_but_keep_a_saved_one(): void
    {
        $names = ['Gia Lai', 'Đắk Lắk', 'Đắk Nông', 'Kon Tum', 'Lâm Đồng', 'Ninh Thuận', 'Bình Phước', 'Đồng Nai', 'Hà Nội'];
        DB::table('address_units')->insert(array_map(fn (string $name, int $i): array => [
            'level' => 'province', 'code' => (string) (10 + $i), 'name' => $name, 'type' => 'Tỉnh', 'province_code' => null, 'district_code' => null,
        ], $names, array_keys($names)));
        $sales = ['Đắk Lắk', 'Đắk Nông', 'Gia Lai', 'Kon Tum', 'Lâm Đồng', 'Ninh Thuận', 'Bình Phước'];
        $order = Order::create(['customer_name' => 'A', 'phone' => '0901234567', 'address' => 'x', 'province_code' => '17']);
        $offered = fn (array $expected) => fn (Select $field): bool => array_values($field->getOptions()) === $expected;

        Livewire::test(CreateOrder::class)->assertFormFieldExists('province_code', $offered($sales));
        Livewire::test(EditOrder::class, ['record' => $order->id])
            ->assertFormFieldExists('province_code', $offered([...$sales, 'Đồng Nai']))
            ->fillForm(['note' => 'Giữ tỉnh'])->call('save')->assertHasNoFormErrors();
        $this->assertSame(['17', 'Giữ tỉnh'], [$order->fresh()->province_code, $order->fresh()->note]);

        Livewire::test(ListOrders::class)->callAction('quickOrder', ['customer_name' => 'B', 'product_id' => $this->product->id, 'quantity' => 1, 'address' => 'x', 'province_code' => '18'])
            ->assertHasActionErrors(['province_code']);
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
