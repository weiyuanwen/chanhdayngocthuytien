<?php

namespace App\Console\Commands;

use App\Services\HistoricalCustomerOrderImport;
use Illuminate\Console\Command;
use RuntimeException;

class ImportHistoricalCustomerOrders extends Command
{
    protected $signature = 'customers:import-historical {file} {--dry-run : Chạy thử, không lưu vào database}';

    protected $description = 'Nhập khách hàng và đơn hàng lịch sử từ File tổng hợp khách hàng 2024–2026.xlsx';

    public function handle(HistoricalCustomerOrderImport $importer): int
    {
        try {
            $pretend = (bool) $this->option('dry-run');
            $counts = $importer->run($this->argument('file'), $pretend);
            $this->info(($pretend ? '[Chạy thử, chưa lưu] ' : '').
                "Tổng {$counts['total']} dòng · Thêm thành công {$counts['created']} · Thêm thất bại {$counts['failed']} · Bỏ qua {$counts['skipped']}.");
            foreach ($counts['errors'] as $error) {
                $this->warn($error);
            }
            if ($counts['failed'] > count($counts['errors'])) {
                $this->warn('Chỉ hiển thị 100 lỗi đầu tiên.');
            }

            return self::SUCCESS;
        } catch (RuntimeException $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }
    }
}
