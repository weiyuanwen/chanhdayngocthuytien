<?php

namespace App\Console\Commands;

use App\Services\OrderCsvImport;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use RuntimeException;

class ImportOrders extends Command
{
    protected $signature = 'orders:import {file}';

    protected $description = 'Nhập bảng theo dõi đơn hàng từ CSV';

    public function handle(OrderCsvImport $importer): int
    {
        try {
            $counts = $importer->run($this->argument('file'));
            $this->info("Đã nhập {$counts['created']} đơn, bỏ qua {$counts['skipped']} đơn đã nhập.");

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
