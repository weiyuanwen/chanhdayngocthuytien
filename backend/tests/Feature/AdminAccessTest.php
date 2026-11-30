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
        $user->fill(['is_admin'=>true])->save();
        $panel = Filament::getPanel('admin');
        $this->assertFalse($user->fresh()->canAccessPanel($panel));
        $this->actingAs($user)->get('/admin')->assertForbidden();
        $this->artisan('admin:access', ['email'=>$user->email,'action'=>'grant'])->assertSuccessful();
        $this->assertTrue($user->fresh()->canAccessPanel($panel));
        $this->artisan('admin:access', ['email'=>$user->email,'action'=>'revoke'])->assertFailed();
        $second = User::factory()->create();
        $this->artisan('admin:access', ['email'=>$second->email,'action'=>'grant'])->assertSuccessful();
        $this->artisan('admin:access', ['email'=>$user->email,'action'=>'revoke'])->assertSuccessful();
        $this->assertFalse($user->fresh()->canAccessPanel($panel));
    }

    public function test_admin_can_see_operational_dashboard_and_order_lines(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['is_admin'=>true])->save();
        $product = \App\Models\Product::create(['name'=>'QA seedling','slug'=>'qa-seedling','price'=>2000000]);
        $order = \App\Models\Order::create(['customer_name'=>'QA Customer','phone'=>'0900000000','address'=>'Gia Lai','subtotal'=>4000000]);
        $order->items()->create(['product_id'=>$product->id,'product_name'=>$product->name,'unit_price'=>2000000,'quantity'=>2]);
        \App\Models\ConsultationRequest::create(['customer_name'=>'QA','phone'=>'0900000000','topic'=>'seedling','message'=>'QA test']);
        $this->actingAs($user);
        $this->get('/admin')->assertOk();
        \Livewire\Livewire::test(\App\Filament\Widgets\CustomerCareOverview::class)->assertSee('Đơn chờ xác nhận')->assertSee('Yêu cầu tư vấn mới');
        $this->get('/admin/orders')->assertOk();
        $this->get('/admin/orders/'.$order->id.'/edit')->assertOk()->assertSee('QA seedling')->assertSee('2 thùng');
        \Livewire\Livewire::test(\App\Filament\Resources\Orders\Pages\EditOrder::class,['record'=>$order->id])
            ->fillForm(['status'=>'confirmed'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('confirmed',$order->fresh()->status);
        $this->assertNotNull($order->fresh()->confirmed_at);
    }
}
