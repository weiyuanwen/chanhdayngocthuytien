<?php
namespace Tests\Feature;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_users_cannot_access_admin_or_mass_assign_privilege(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['is_admin' => true])->save();
        $panel = Filament::getPanel('admin');
        $this->assertFalse($user->fresh()->canAccessPanel($panel));
        $this->actingAs($user)->get('/quan-tri')->assertForbidden();
        $companyUser = User::factory()->create(['email' => 'staff@chanhdayngocthuytien.vn']);
        $this->assertTrue($companyUser->canAccessPanel($panel));
    }

    public function test_admin_can_see_operational_dashboard_and_order_lines(): void
    {
        $user = User::factory()->create(['email' => 'admin@chanhdayngocthuytien.vn']);
        $user->forceFill(['is_admin'=>true])->save();
        $product = \App\Models\Product::create(['name'=>'QA seedling','slug'=>'qa-seedling','price'=>2000000]);
        $order = \App\Models\Order::create(['customer_name'=>'QA Customer','phone'=>'0900000000','address'=>'Gia Lai','subtotal'=>4000000]);
        $order->items()->create(['product_id'=>$product->id,'product_name'=>$product->name,'unit_price'=>2000000,'quantity'=>2]);
        \App\Models\ConsultationRequest::create(['customer_name'=>'QA','phone'=>'0900000000','topic'=>'seedling','message'=>'QA test']);
        $this->actingAs($user);
        $this->get('/quan-tri')->assertOk();
        \Livewire\Livewire::test(\App\Filament\Widgets\CustomerCareOverview::class)->assertSee('Đơn chờ xác nhận')->assertSee('Yêu cầu tư vấn mới');
        $this->get('/quan-tri/don-hang')->assertOk();
        $this->get('/quan-tri/don-hang/'.$order->id.'/edit')->assertOk()->assertSee('QA seedling');
        \Livewire\Livewire::test(\App\Filament\Resources\Orders\Pages\EditOrder::class,['record'=>$order->id])
            ->fillForm(['delivery_status'=>'completed'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('completed',$order->fresh()->status);
        $this->assertNotNull($order->fresh()->confirmed_at);
    }

    public function test_empty_report_charts_show_vietnamese_text(): void
    {
        $this->assertSame('Chưa có dữ liệu', __('filament-widgets::chart.empty.heading', locale: 'vi'));
        $this->assertSame('Bộ lọc', __('filament-widgets::chart.actions.filter.label', locale: 'vi'));
    }

    public function test_carrier_and_staff_lists_show_the_active_column_on_desktop_only(): void
    {
        $admin = User::factory()->create(['email' => 'lists@chanhdayngocthuytien.vn']);
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);
        \App\Models\Carrier::create(['name' => 'Xe Quỳnh Nhi']);
        \App\Models\StaffMember::create(['name' => 'Tâm']);

        $html = $this->get('/quan-tri/nha-xe')->assertOk()->assertSee('Xe Quỳnh Nhi')->getContent();
        $this->assertMatchesRegularExpression('/fi-ta-header-cell-is-active[^"]*md:fi-visible/', $html);
        $html = $this->get('/quan-tri/nhan-vien')->assertOk()->assertSee('Tâm')->getContent();
        $this->assertMatchesRegularExpression('/fi-ta-header-cell-is-active[^"]*md:fi-visible/', $html);
    }
}
