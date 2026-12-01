<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\Process\Process;

class ImportAddresses extends Command
{
    protected $signature = 'addresses:import {file? : Use a local JSON snapshot instead of downloading}';

    protected $description = 'Import the province, district and ward address catalog';

    public function handle(): int
    {
        $temporaryFile = null;

        try {
            $file = $this->argument('file');
            if ($file === null) {
                $temporaryFile = tempnam(sys_get_temp_dir(), 'ntt-addresses-');
                if ($temporaryFile === false) {
                    throw new RuntimeException('Cannot create a temporary address snapshot.');
                }

                (new Process(['python3', base_path('scripts/download-addresses.py'), $temporaryFile]))
                    ->setTimeout(180)->mustRun();

                $file = $temporaryFile;
            }
            if (! is_file($file) || ! is_readable($file)) {
                throw new RuntimeException('Cannot read the address snapshot.');
            }

            $snapshot = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
            $rows = [];
            $counts = [];

            foreach (['province' => 'provinces', 'district' => 'districts', 'ward' => 'wards'] as $level => $key) {
                if (empty($snapshot[$key]) || ! is_array($snapshot[$key])) {
                    throw new RuntimeException("Missing {$key} in snapshot.");
                }

                foreach ($snapshot[$key] as $unit) {
                    $code = (string) ($unit['code'] ?? '');
                    $province = isset($unit['province_code']) ? (string) $unit['province_code'] : null;
                    $district = isset($unit['district_code']) ? (string) $unit['district_code'] : null;
                    $id = "{$level}:{$code}";
                    if (! preg_match('/^\d{1,16}$/D', $code) || empty($unit['name']) || empty($unit['type']) || isset($rows[$id])) {
                        throw new RuntimeException("Invalid or duplicate address code {$id}.");
                    }

                    if ($level !== 'province' && ! isset($rows["province:{$province}"])) {
                        throw new RuntimeException("Missing parent province for {$id}.");
                    }

                    if ($level === 'ward' && ($rows["district:{$district}"]['province_code'] ?? null) !== $province) {
                        throw new RuntimeException("Invalid parent district for {$id}.");
                    }

                    $rows[$id] = [
                        'level' => $level,
                        'code' => $code,
                        'name' => $unit['name'],
                        'type' => $unit['type'],
                        'province_code' => $province,
                        'district_code' => $district,
                    ];
                }

                $counts[$level] = count($snapshot[$key]);
            }

            DB::transaction(function () use ($rows): void {
                foreach (array_chunk($rows, 500) as $batch) {
                    DB::table('address_units')->upsert(array_values($batch), ['level', 'code'], [
                        'name', 'type', 'province_code', 'district_code',
                    ]);
                }
            });

            foreach ($counts as $level => $count) {
                $this->info("Imported {$count} {$level} records.");
            }

            return self::SUCCESS;
        } catch (\Exception $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        } finally {
            if ($temporaryFile) {
                unlink($temporaryFile);
            }
        }
    }
}
