<?php

namespace Tests\Feature;

use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Models\Carrier;
use App\Models\Order;
use App\Models\Product;
use App\Models\StaffMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class AdminOrderEditorTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_editor_exposes_the_tracking_and_customer_fields(): void
    {
        $admin = User::factory()->create(['email' => 'orders-admin@chanhdayngocthuytien.vn']);
        $admin->forceFill(['is_admin' => true])->save();
        $order = Order::create([
            'customer_name' => 'Khách thử',
            'phone' => '0900000000',
            'address' => 'Địa chỉ thử',
            'subtotal' => 100000,
        ]);

        $this->actingAs($admin)
            ->get('/quan-tri/don-hang/'.$order->id.'/edit')
            ->assertOk()
            ->assertSee('Nhóm KH')
            ->assertSee('Nguồn khách')
            ->assertSee('Tỉnh/thành')
            ->assertSee('Quận/huyện')
            ->assertSee('Xã/phường')
            ->assertSee('Địa chỉ cụ thể')
            ->assertSee('Sản phẩm và số tiền')
            ->assertSee('Tiền cọc')
            ->assertSee('Ngày giao')
            ->assertSee('Nhà xe')
            ->assertSee('Nhân viên lên đơn');
    }

    public function test_order_editor_saves_customer_address_items_and_delivery_tracking(): void
    {
        $admin = User::factory()->create(['email' => 'orders-admin@chanhdayngocthuytien.vn']);
        $admin->forceFill(['is_admin' => true])->save();
        $product = Product::create(['name' => 'NTT One', 'slug' => 'ntt-one', 'category' => 'seedlings', 'price' => 2200000, 'is_active' => true]);
        $carrier = Carrier::create(['name' => 'Nhà xe QA', 'is_active' => true]);
        $staff = StaffMember::create(['name' => 'Nhân viên QA', 'is_active' => true]);
        DB::table('address_units')->insert([
            ['level' => 'province', 'code' => 'P1', 'name' => 'Tỉnh thử', 'type' => 'Tỉnh', 'province_code' => null, 'district_code' => null],
            ['level' => 'district', 'code' => 'D1', 'name' => 'Huyện thử', 'type' => 'Huyện', 'province_code' => 'P1', 'district_code' => null],
            ['level' => 'ward', 'code' => 'W1', 'name' => 'Xã thử', 'type' => 'Xã', 'province_code' => 'P1', 'district_code' => 'D1'],
        ]);
        $order = Order::create([
            'customer_name' => 'Khách thử', 'phone' => '0900000000', 'address' => 'Địa chỉ cũ', 'subtotal' => 100000,
        ]);

        $this->actingAs($admin);
        Livewire::test(EditOrder::class, ['record' => $order->id])
            ->fillForm([
                'customer_name' => 'Nguyễn Văn A',
                'phone' => '0912345678',
                'email' => 'a@example.com',
                'customer_type' => 'dealer',
                'channel' => 'facebook',
                'province_code' => 'P1',
                'district_code' => 'D1',
                'ward_code' => 'W1',
                'address' => 'Thôn Hăngring',
                'items' => [[
                    'product_id' => $product->id,
                    'product_name' => 'Tên không dùng để lưu',
                    'quantity' => 2,
                    'unit_price' => '2.200.000',
                ]],
                'subtotal' => '4.400.000',
                'deposit' => '500.000',
                'deposit_note' => 'Cọc trước',
                'payment_method' => 'bank_transfer',
                'delivery_date' => '2026-12-05',
                'closed_date' => '2026-11-29',
                'carrier_id' => $carrier->id,
                'staff_member_id' => $staff->id,
                'note' => 'Giao buổi sáng',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $saved = $order->fresh();
        $this->assertSame('Nguyễn Văn A', $saved->customer_name);
        $this->assertSame('dealer', $saved->customer_type);
        $this->assertSame('facebook', $saved->channel);
        $this->assertSame('P1', $saved->province_code);
        $this->assertSame('D1', $saved->district_code);
        $this->assertSame('W1', $saved->ward_code);
        $this->assertSame(4400000, $saved->subtotal);
        $this->assertSame(500000, $saved->deposit);
        $this->assertSame($carrier->id, $saved->carrier_id);
        $this->assertSame($staff->id, $saved->staff_member_id);
        $this->assertSame('NTT One', $saved->items()->sole()->product_name);
        $this->assertSame(2200000, $saved->items()->sole()->unit_price);
        $this->assertSame('2.00', $saved->items()->sole()->quantity);
    }
}
