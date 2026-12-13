<?php

namespace Tests\Feature;

use App\Filament\Pages\OrderReports;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class OrderReportsTopBuyersTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_reports_lists_top_three_buyers_by_total_boxes_in_each_province(): void
    {
        $admin = User::factory()->create(['email' => 'top-buyers@chanhdayngocthuytien.vn']);
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);

        DB::table('address_units')->insert([
            ['level' => 'province', 'code' => 'P1', 'name' => 'Tỉnh A', 'type' => 'Tỉnh', 'province_code' => null, 'district_code' => null],
            ['level' => 'province', 'code' => 'P2', 'name' => 'Tỉnh B', 'type' => 'Tỉnh', 'province_code' => null, 'district_code' => null],
        ]);

        $this->createDeliveredOrder('Người mua A', '0900000001', 'P1', 3);
        $this->createDeliveredOrder('Người mua A', '0900000001', 'P1', 4);
        $this->createDeliveredOrder('Người mua B', '0900000002', 'P1', 6);
        $this->createDeliveredOrder('Người mua C', '0900000003', 'P1', 5);
        $this->createDeliveredOrder('Người mua ít', '0900000004', 'P1', 2);
        $this->createDeliveredOrder('Người mua tỉnh B', '0900000005', 'P2', 8);
        $this->createDeliveredOrder('Khách không định danh', '', 'P1', 100);

        $component = Livewire::test(OrderReports::class)
            ->assertSee('Top 3 khách mua nhiều nhất theo tỉnh')
            ->assertSee('Tỉnh A')
            ->assertSee('Tỉnh B')
            ->assertSee('Người mua A')
            ->assertSee('Người mua B')
            ->assertSee('Người mua C')
            ->assertSee('Người mua tỉnh B')
            ->assertDontSee('Người mua ít')
            ->assertDontSee('Khách không định danh');

        $html = $component->html();
        $this->assertLessThan(strpos($html, 'Người mua B'), strpos($html, 'Người mua A'));
        $this->assertLessThan(strpos($html, 'Người mua C'), strpos($html, 'Người mua B'));
        $this->assertStringContainsString('7 thùng', $html);
        $this->assertStringContainsString('2 đơn', $html);
    }

    private function createDeliveredOrder(string $name, string $phone, string $province, int $quantity): void
    {
        $order = Order::create([
            'customer_name' => $name,
            'phone' => $phone,
            'address' => 'Địa chỉ thử',
            'status' => 'completed',
            'subtotal' => $quantity * 1_000_000,
            'delivery_date' => '2026-12-12',
            'province_code' => $province,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_name' => 'Giống thử',
            'unit_price' => 1_000_000,
            'quantity' => $quantity,
        ]);
    }
}
