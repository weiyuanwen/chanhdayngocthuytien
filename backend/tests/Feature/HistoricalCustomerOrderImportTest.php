<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Services\HistoricalCustomerOrderImport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Rap2hpoutre\FastExcel\FastExcel;
use Tests\TestCase;

class HistoricalCustomerOrderImportTest extends TestCase
{
    use RefreshDatabase;

    private const HEADERS = ['STT', 'Ngày tháng năm', 'Tên khách', 'Địa chỉ', 'Số điện thoại', 'Số lượng', 'Loại giống', 'Tên xe vận chuyển'];

    public function test_quantity_unit_conversion_and_product_matching(): void
    {
        Product::create(['name' => 'NTT One', 'slug' => 'chanh-day-ntt-one', 'price' => 100, 'is_active' => true]);

        $rows = [
            [1, '3/12/2026', 'Chị A', 'Số 1', '0900000001', '150 C', 'NTTONE', 'Gia Bảo'],
            [2, '', 'Chị B', 'Số 2', '0900000002', '2 T', 'ĐN1', ''],
        ];
        $prefix = tempnam(sys_get_temp_dir(), 'historical-');
        try {
            (new FastExcel(array_map(fn ($row) => array_combine(self::HEADERS, $row), $rows)))->export($prefix.'.xlsx');

            $import = app(HistoricalCustomerOrderImport::class);
            $result = $import->run($prefix.'.xlsx');

            $this->assertSame(['total' => 2, 'created' => 2, 'skipped' => 0, 'failed' => 0, 'errors' => [], 'next_offset' => null], $result);
            $this->assertDatabaseHas('order_items', ['product_name' => 'NTT One', 'quantity' => 1.5]);
            $this->assertDatabaseHas('order_items', ['unit_price' => 0, 'quantity' => 2]);
        } finally {
            foreach (glob($prefix.'*') as $file) {
                unlink($file);
            }
        }
    }

    public function test_chunked_import_matches_single_pass(): void
    {
        $rows = [
            [1, '3/12/2026', 'Chị A', 'Số 1', '0900000001', '1 T', '', ''],
            [2, '4/12/2026', 'Chị B', 'Số 2', '0900000002', '2 T', '', ''],
        ];
        $prefix = tempnam(sys_get_temp_dir(), 'historical-chunk-');
        try {
            (new FastExcel(array_map(fn ($row) => array_combine(self::HEADERS, $row), $rows)))->export($prefix.'.xlsx');

            $import = app(HistoricalCustomerOrderImport::class);
            $first = $import->run($prefix.'.xlsx', offset: 0, limit: 1);
            $this->assertSame(['total' => 1, 'created' => 1, 'skipped' => 0, 'failed' => 0,
                'errors' => [], 'next_offset' => 1], $first);
            $second = $import->run($prefix.'.xlsx', offset: 1, limit: 1);
            $this->assertSame(['total' => 1, 'created' => 1, 'skipped' => 0, 'failed' => 0,
                'errors' => [], 'next_offset' => null], $second);
            $this->assertDatabaseCount('orders', 2);
        } finally {
            foreach (glob($prefix.'*') as $file) {
                unlink($file);
            }
        }
    }
}
