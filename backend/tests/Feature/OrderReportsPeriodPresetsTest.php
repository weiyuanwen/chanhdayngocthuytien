<?php

namespace Tests\Feature;

use App\Filament\Pages\OrderReports;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class OrderReportsPeriodPresetsTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_three_and_six_month_shortcuts_apply_rolling_date_ranges(): void
    {
        Carbon::setTestNow('2026-12-13 10:00:00', 'Asia/Ho_Chi_Minh');
        $this->signInAsAdmin();

        Livewire::test(OrderReports::class)
            ->assertSee('3 tháng gần đây')
            ->assertSee('6 tháng gần đây')
            ->call('selectPeriod', 'last-3-months')
            ->assertSet('from', '2026-09-13')
            ->assertSet('until', '2026-12-13')
            ->call('selectPeriod', 'last-6-months')
            ->assertSet('from', '2026-06-13')
            ->assertSet('until', '2026-12-13');
    }

    public function test_all_time_shortcut_uses_earliest_and_latest_delivered_order_dates(): void
    {
        Carbon::setTestNow('2026-12-13 10:00:00', 'Asia/Ho_Chi_Minh');
        $this->signInAsAdmin();

        $this->createOrder('2025-11-04', 'completed');
        $this->createOrder('2026-10-22', 'completed');
        $this->createOrder('2024-01-01', 'pending');
        Livewire::test(OrderReports::class)
            ->assertSee('Từ trước đến nay')
            ->call('selectPeriod', 'all-time')
            ->assertSet('from', '2025-11-04')
            ->assertSet('until', '2026-10-22');
    }

    private function signInAsAdmin(): void
    {
        $admin = User::factory()->create(['email' => 'period-presets@chanhdayngocthuytien.vn']);
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);
    }

    private function createOrder(string $deliveryDate, string $status): void
    {
        Order::create([
            'customer_name' => 'Khách thử',
            'phone' => '0900000000',
            'address' => 'Địa chỉ thử',
            'status' => $status,
            'subtotal' => 0,
            'delivery_date' => $deliveryDate,
        ]);
    }
}
