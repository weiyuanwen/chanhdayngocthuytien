<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Services\OrderAddresses;
use App\Services\OrderCsvImport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Rap2hpoutre\FastExcel\FastExcel;
use Tests\TestCase;

class OrderSpreadsheetTest extends TestCase
{
    use RefreshDatabase;

    public function test_excel_template_and_csv_aliases_share_import_and_duplicate_detection(): void
    {
        $template = resource_path('templates/mau-theo-doi-don-hang.xlsx');
        $this->assertSame(0, app(OrderCsvImport::class)->run($template)['total']);
        $headers = (new FastExcel)->withoutHeaders()->import($template)->first();
        $this->assertCount(17, $headers);
        $this->assertSame('TÌNH TRẠNG', $headers[2]);
        $this->assertSame('SĐT', $headers[8]);
        $row = ['', 'Khách kiểm thử', 'Đã giao', '3/12/2026', 'NTT One', '2',
            'Số 10', '', '0900000000', '100', '200', '50', '', '', '', '', ''];
        $badRow = $row;
        $badRow[5] = 'sai';
        $prefix = tempnam(sys_get_temp_dir(), 'orders-');
        try {
            (new FastExcel([array_combine($headers, $row), array_combine($headers, $badRow)]))->export($prefix.'.xlsx');
            $headers[2] = 'TÌNH TRẠNG ĐH';
            $headers[8] = 'SỐ ĐIỆN THOẠI';
            (new FastExcel([array_combine($headers, $row), array_combine($headers, $badRow)]))->export($prefix.'.csv');

            $import = app(OrderCsvImport::class);
            $this->assertSame(['total' => 2, 'created' => 2, 'failed' => 0, 'skipped' => 0,
                'errors' => [], 'next_offset' => null], $import->run($prefix.'.xlsx'));
            $this->assertSame(['total' => 2, 'created' => 0, 'failed' => 0, 'skipped' => 2,
                'errors' => [], 'next_offset' => null], $import->run($prefix.'.csv'));
            $this->assertDatabaseHas('orders', ['phone' => '0900000000', 'deposit' => 50, 'subtotal' => 200]);
            $this->assertDatabaseCount('order_items', 2);
        } finally {
            foreach (glob($prefix.'*') as $file) {
                unlink($file);
            }
        }
    }

    public function test_chunked_import_matches_single_pass(): void
    {
        $template = resource_path('templates/mau-theo-doi-don-hang.xlsx');
        $headers = (new FastExcel)->withoutHeaders()->import($template)->first();
        $rowA = ['', 'Khách A', 'Đã giao', '3/12/2026', 'NTT One', '1', 'Số 1', '', '0900000001', '100', '100', '', '', '', '', '', ''];
        $rowB = ['', 'Khách B', 'Đã giao', '3/12/2026', 'NTT One', '1', 'Số 2', '', '0900000002', '100', '100', '', '', '', '', '', ''];
        $prefix = tempnam(sys_get_temp_dir(), 'orders-chunk-');
        try {
            (new FastExcel([array_combine($headers, $rowA), array_combine($headers, $rowB)]))->export($prefix.'.xlsx');

            $import = app(OrderCsvImport::class);
            $first = $import->run($prefix.'.xlsx', offset: 0, limit: 1);
            $this->assertSame(['total' => 1, 'created' => 1, 'failed' => 0, 'skipped' => 0,
                'errors' => [], 'next_offset' => 1], $first);
            $second = $import->run($prefix.'.xlsx', offset: 1, limit: 1);
            $this->assertSame(['total' => 1, 'created' => 1, 'failed' => 0, 'skipped' => 0,
                'errors' => [], 'next_offset' => null], $second);
            $this->assertDatabaseCount('orders', 2);
            $this->assertDatabaseHas('orders', ['phone' => '0900000001']);
            $this->assertDatabaseHas('orders', ['phone' => '0900000002']);
        } finally {
            foreach (glob($prefix.'*') as $file) {
                unlink($file);
            }
        }
    }

    public function test_order_infers_unique_scoped_typo_and_preserves_unmatched_text(): void
    {
        DB::table('address_units')->insert([
            ['level' => 'province', 'code' => 'test-p', 'name' => 'Gia Lai', 'type' => 'Tỉnh', 'province_code' => null, 'district_code' => null],
            ['level' => 'district', 'code' => 'test-d', 'name' => 'Kbang', 'type' => 'Huyện', 'province_code' => 'test-p', 'district_code' => null],
            ['level' => 'ward', 'code' => 'test-w', 'name' => 'Krông', 'type' => 'Xã', 'province_code' => 'test-p', 'district_code' => 'test-d'],
        ]);

        Product::create(['name' => 'NTT One', 'slug' => 'ntt-one', 'price' => 100, 'is_active' => true]);
        $this->postJson('/api/don-hang', [
            'customer_name' => 'Khách kiểm thử', 'phone' => '0900000000',
            'address' => 'Số 10, xã Kroong, Gia Lai',
            'items' => [['product_slug' => 'ntt-one', 'quantity' => 1]],
        ])->assertCreated();
        $this->assertDatabaseHas('orders', [
            'address' => 'Số 10', 'province_code' => 'test-p', 'district_code' => 'test-d', 'ward_code' => 'test-w',
        ]);
        $addresses = app(OrderAddresses::class);
        $unmatched = ['address' => 'Số 10 đường Gia Lai'];
        $this->assertSame($unmatched, $addresses->normalizeForSave($unmatched));
        $conflict = ['address' => 'Số 10, xã Kroong, Gia Lai', 'district_code' => 'another-district'];
        $this->assertSame($conflict, $addresses->normalizeForSave($conflict));

        DB::table('address_units')->insert([
            'level' => 'ward', 'code' => 'test-w2', 'name' => 'Krông', 'type' => 'Xã',
            'province_code' => 'test-p', 'district_code' => 'another-district',
        ]);
        $this->assertSame([
            'address' => 'Số 10, xã Kroong', 'province_code' => 'test-p', 'district_code' => null, 'ward_code' => null,
        ], $addresses->normalizeForSave(['address' => 'Số 10, xã Kroong, Gia Lai']));
    }
}
