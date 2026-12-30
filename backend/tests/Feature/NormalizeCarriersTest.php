<?php

namespace Tests\Feature;

use App\Filament\Pages\OrderReports;
use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\StaffMembers\ManageStaffMembers;
use App\Models\Carrier;
use App\Models\Order;
use App\Models\StaffMember;
use App\Models\User;
use App\Services\HistoricalCustomerOrderImport;
use App\Services\OrderCsvImport;
use App\Support\DeliveryNames;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Rap2hpoutre\FastExcel\FastExcel;
use Tests\TestCase;

class NormalizeCarriersTest extends TestCase
{
    use RefreshDatabase;

    public function test_names_split_into_carrier_and_first_deliverer(): void
    {
        foreach ([
            'Ngọc, Tâm' => [null, 'Anh Ngọc'],
            'A.ngọc Giao' => [null, 'Anh Ngọc'],
            'A. Tâm Giao Trực Tiếp' => [null, 'Tâm'],
            'C.vân & A Tâm Giao' => [null, 'Thuý Vân'],
            'Bé Em Giao' => [null, 'Bé Em'],
            'Quỳnh Nhi, Ngọc, Tâm' => ['Quỳnh Nhi', 'Anh Ngọc'],
            'Quỳnh Nhi , Kt' => ['Quỳnh Nhi', null],
            'Quỳnh Nhi Hoặc Tiến Đạt' => ['Quỳnh Nhi', null],
            'Quỳnh Nhi (129)' => ['Quỳnh Nhi', null],
            'Tuấn Diệu/Như Ys' => ['Tuấn Diệu', null],
            'Tiết Đạt, Hào Nhi' => ['Tiến Đạt', null],
            'Tuấn Kiệt (Anh Bảy)' => ['Anh Bảy', null],
            'Trực Tiếp' => ['Công Ty Giao', null],
            'Công Ty Giao' => ['Công Ty Giao', null],
            'Tự Lấy Bớt 50K Tiền Xăng' => ['Tự Lấy', null],
            'Thành Công' => ['Thành Công', null],
            '' => [null, null],
        ] as $input => [$carrier, $deliverer]) {
            $this->assertSame(['carrier' => $carrier, 'deliverer' => $deliverer], DeliveryNames::split($input), $input);
        }
    }

    public function test_command_previews_then_applies_once(): void
    {
        $pair = Carrier::create(['name' => 'Ngọc, Tâm']);
        $keep = Carrier::create(['name' => 'Gia Bảo']);
        $staff = StaffMember::create(['name' => 'Tâm, Anh Ngọc']);
        $make = fn (array $data) => Order::create($data + ['customer_name' => 'A', 'phone' => '0901234567', 'address' => 'x']);
        $order = $make(['carrier_id' => $pair->id, 'staff_member_id' => $staff->id]);
        $other = $make(['carrier_id' => $keep->id]);

        $this->artisan('orders:normalize-carriers')->assertSuccessful();
        $this->assertSame($pair->id, $order->fresh()->carrier_id);
        $this->assertSame(1, StaffMember::count());

        $this->artisan('orders:normalize-carriers', ['--apply' => true])->assertSuccessful();
        $this->artisan('orders:normalize-carriers', ['--apply' => true])->assertSuccessful();

        $order->refresh();
        $this->assertNull($order->carrier_id);
        $this->assertSame('Ngọc, Tâm', $order->carrier_raw);
        $this->assertSame('Anh Ngọc', $order->deliverer->name);
        $this->assertSame('Tâm', $order->salesperson);
        $this->assertSame('Tâm', $order->staffMember->name);
        $this->assertSoftDeleted($pair);
        $this->assertSame($keep->id, $other->fresh()->carrier_id);
        $this->assertNull($other->fresh()->carrier_raw);
    }

    public function test_both_imports_split_the_carrier_column(): void
    {
        $prefix = tempnam(sys_get_temp_dir(), 'deliverer-');
        try {
            $headers = (new FastExcel)->withoutHeaders()->import(resource_path('templates/mau-theo-doi-don-hang.xlsx'))->first();
            $row = ['', 'Khách mới', 'Đã giao', '3/12/2026', 'NTT One', '1', 'Số 1', '', '0900000001', '100', '100', '', 'Quỳnh Nhi, Ngọc, Tâm', '', 'Tâm, Anh Ngọc', '', ''];
            (new FastExcel([array_combine($headers, $row)]))->export($prefix.'.xlsx');
            $this->assertSame(1, app(OrderCsvImport::class)->run($prefix.'.xlsx')['created']);

            $headers = ['STT', 'Ngày tháng năm', 'Tên khách', 'Địa chỉ', 'Số điện thoại', 'Số lượng', 'Loại giống', 'Tên xe vận chuyển'];
            $row = [1, '3/12/2026', 'Khách cũ', 'Số 2', '0900000002', '1 T', '', 'Ngọc, Tâm'];
            (new FastExcel([array_combine($headers, $row)]))->export($prefix.'-old.xlsx');
            $this->assertSame(1, app(HistoricalCustomerOrderImport::class)->run($prefix.'-old.xlsx')['created']);
        } finally {
            foreach (glob($prefix.'*') as $file) {
                unlink($file);
            }
        }

        $new = Order::where('phone', '0900000001')->sole();
        $this->assertSame(['Quỳnh Nhi', 'Anh Ngọc', 'Tâm'], [$new->shippingCarrier->name, $new->deliverer->name, $new->staffMember->name]);
        $old = Order::where('phone', '0900000002')->sole();
        $this->assertNull($old->carrier_id);
        $this->assertSame('Anh Ngọc', $old->deliverer->name);
        $this->assertSame('Ngọc, Tâm', $old->import_values['ten xe van chuyen']);
        $this->assertSame(['Quỳnh Nhi'], Carrier::pluck('name')->all());
    }

    public function test_staff_listed_together_merge_into_the_existing_first_person(): void
    {
        $tam = StaffMember::create(['name' => 'Tâm']);
        $ngoc = StaffMember::create(['name' => 'Anh Ngọc']);
        $both = StaffMember::create(['name' => 'Tâm, Ngọc']);
        $order = Order::create(['customer_name' => 'A', 'phone' => '0901234567', 'address' => 'x', 'staff_member_id' => $both->id]);

        $this->artisan('orders:normalize-carriers', ['--apply' => true])->assertSuccessful();

        $this->assertSame($tam->id, $order->fresh()->staff_member_id);
        $this->assertSame([$tam->id, $ngoc->id], StaffMember::orderBy('id')->pluck('id')->all());

        $admin = User::factory()->create(['email' => 'admin@chanhdayngocthuytien.vn']);
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);
        Livewire::test(ManageStaffMembers::class)
            ->callTableAction('edit', $tam, ['name' => 'Tâm, Ngọc'])->assertHasTableActionErrors(['name' => 'regex']);
        Livewire::test(ManageStaffMembers::class)
            ->callTableAction('edit', $tam, ['name' => 'Tâm A'])->assertHasNoTableActionErrors();
    }

    public function test_admin_pages_show_the_deliverer(): void
    {
        $admin = User::factory()->create(['email' => 'admin@chanhdayngocthuytien.vn']);
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);
        $staff = StaffMember::create(['name' => 'Bé Em']);
        $data = ['customer_name' => 'A', 'phone' => '0901234567', 'address' => 'x', 'status' => 'completed', 'delivery_date' => today()];
        $order = Order::create($data + ['deliverer_id' => $staff->id]);
        $other = Order::create($data);

        Livewire::test(ListOrders::class)->assertSee('NGƯỜI GIAO')->searchTable('Bé Em')
            ->assertCanSeeTableRecords([$order])->assertCanNotSeeTableRecords([$other]);
        Livewire::test(EditOrder::class, ['record' => $order->id])->assertSee('Người giao')->assertSet('data.deliverer_id', $staff->id);
        Livewire::test(ManageStaffMembers::class)->assertTableColumnStateSet('deliveries_count', 1, $staff);
        Livewire::test(OrderReports::class)->assertSee('Đơn đã giao theo người giao');
    }
}
