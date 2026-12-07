<?php

namespace Tests\Feature;

use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\ProductEditorial;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class AdminWorkflowHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_delivery_updates_are_validated_and_audited(): void
    {
        $user = User::factory()->create(['email' => 'admin@chanhdayngocthuytien.vn']);
        $user->forceFill(['is_admin' => true])->save();
        $order = Order::create([
            'customer_name' => 'QA', 'phone' => '0900000000', 'address' => 'Test',
            'subtotal' => 100000, 'status' => 'confirmed',
        ]);
        $this->actingAs($user);
        Livewire::test(EditOrder::class, ['record' => $order->id])
            ->fillForm(['delivery_status' => 'pending_confirmation'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertDatabaseCount('order_status_events', 0);

        Livewire::test(EditOrder::class, ['record' => $order->id])
            ->fillForm(['delivery_status' => 'completed', 'subtotal' => '2.00.000'])
            ->call('save')->assertHasFormErrors(['subtotal']);
        $this->assertSame('confirmed', $order->fresh()->status);

        Livewire::test(EditOrder::class, ['record' => $order->id])
            ->fillForm(['delivery_status' => 'completed', 'subtotal' => '2.000.000'])
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame('completed', $order->fresh()->status);
        $this->assertSame(2000000, $order->fresh()->subtotal);
        $this->assertDatabaseHas('order_status_events', [
            'order_id' => $order->id, 'previous_status' => 'confirmed',
            'next_status' => 'completed', 'user_id' => $user->id,
        ]);
    }

    public function test_role_permissions_are_scoped_to_editor_sales_and_support(): void
    {
        $editor = User::factory()->create(['email' => 'editor@chanhdayngocthuytien.vn']);
        $editor->forceFill(['admin_role' => 'editor'])->save();
        $this->assertTrue($editor->fresh()->canAccessPanel(Filament::getPanel('admin')));
        $this->actingAs($editor);
        $this->get('/quan-tri/bai-viet')->assertOk();
        $this->get('/quan-tri/don-hang')->assertForbidden();
        $this->get('/quan-tri/yeu-cau-tu-van')->assertForbidden();
        $sales = User::factory()->create(['email' => 'sales@chanhdayngocthuytien.vn']);
        $sales->forceFill(['admin_role' => 'sales'])->save();
        $this->actingAs($sales);
        $this->get('/quan-tri/don-hang')->assertOk();
        $this->get('/quan-tri/san-pham')->assertForbidden();
        $this->get('/quan-tri/bai-viet')->assertForbidden();
        $support = User::factory()->create(['email' => 'support@chanhdayngocthuytien.vn']);
        $support->forceFill(['admin_role' => 'support'])->save();
        $this->actingAs($support);
        $this->get('/quan-tri/yeu-cau-tu-van')->assertOk();
        $this->get('/quan-tri/don-hang')->assertForbidden();
    }

    public function test_sales_can_find_order_by_receipt_number(): void
    {
        $sales = User::factory()->create(['email' => 'sales2@chanhdayngocthuytien.vn']);
        $sales->forceFill(['admin_role'=>'sales'])->save();
        $first = Order::create(['customer_name'=>'Alpha','phone'=>'0900000000','address'=>'QA','subtotal'=>100000]);
        $second = Order::create(['customer_name'=>'Beta','phone'=>'0900000001','address'=>'QA','subtotal'=>100000]);
        $this->actingAs($sales);
        Livewire::test(\App\Filament\Resources\Orders\Pages\ListOrders::class)
            ->searchTable('#'.$first->id)
            ->assertCanSeeTableRecords([$first])->assertCanNotSeeTableRecords([$second]);
    }

    public function test_support_can_find_consultation_receipt_and_filter_status(): void
    {
        $support = User::factory()->create(['email' => 'support2@chanhdayngocthuytien.vn']);
        $support->forceFill(['admin_role'=>'support'])->save();
        $first = \App\Models\ConsultationRequest::create(['customer_name'=>'Alpha','phone'=>'0900000000','topic'=>'technical','message'=>'QA first','status'=>'new']);
        $second = \App\Models\ConsultationRequest::create(['customer_name'=>'Beta','phone'=>'0900000001','topic'=>'seedling','message'=>'QA second','status'=>'closed']);
        $this->actingAs($support);
        $this->get('/quan-tri/yeu-cau-tu-van/'.$first->id.'/edit')->assertOk()->assertSee('Mã yêu cầu');
        Livewire::test(\App\Filament\Resources\Consultations\Pages\ListConsultations::class)
            ->assertCanSeeTableRecords([$first, $second])
            ->searchTable('#'.$first->id)
            ->assertCanSeeTableRecords([$first])->assertCanNotSeeTableRecords([$second]);
        Livewire::test(\App\Filament\Resources\Consultations\Pages\ListConsultations::class)
            ->filterTable('status', 'closed')
            ->assertCanSeeTableRecords([$second])->assertCanNotSeeTableRecords([$first]);
    }

    public function test_new_catalog_product_gets_an_unpublished_editorial_record(): void
    {
        $product = Product::create([
            'name' => 'QA New Seedling', 'slug' => 'qa-new-seedling',
            'category' => 'seedlings', 'price' => 185000, 'is_active' => true,
        ]);
        $entry = ProductEditorial::ensure($product);
        $this->assertSame('product', $entry->kind);
        $this->assertSame('giong-qa-new-seedling', $entry->slug);
        $this->assertFalse($entry->is_published);
        $this->assertDatabaseCount('storefront_entries', 1);
        ProductEditorial::ensure($product);
        $this->assertDatabaseCount('storefront_entries', 1);
        $this->expectException(ValidationException::class);
        ProductEditorial::validateForRelease($product,$entry);
    }
}
