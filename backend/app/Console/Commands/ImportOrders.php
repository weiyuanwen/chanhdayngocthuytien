<?php

namespace App\Console\Commands;

use App\Services\OrderCsvImport;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use RuntimeException;

class ImportOrders extends Command
{
    protected $signature = 'orders:import {file}';

    protected $description = 'Nhập bảng theo dõi đơn hàng từ CSV hoặc Excel (.xlsx)';

    public function handle(OrderCsvImport $importer): int
    {
        try {
            $counts = $importer->run($this->argument('file'));
            $this->info("Tổng {$counts['total']} dòng · Thêm thành công {$counts['created']} · Thêm thất bại {$counts['failed']} · Bỏ qua {$counts['skipped']}.");
            foreach ($counts['errors'] as $error) {
                $this->warn($error);
            }
            if ($counts['failed'] > count($counts['errors'])) {
                $this->warn('Chỉ hiển thị 100 lỗi đầu tiên.');
            }

            return self::SUCCESS;
        } catch (QueryException) {
            $this->error('Không lưu được dữ liệu. Lần nhập đã được hủy.');

            return self::FAILURE;
        } catch (RuntimeException $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }
    }
}
