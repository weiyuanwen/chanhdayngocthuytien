<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class ImportAddresses extends Command
{
    protected $signature = 'addresses:import {--provinces= : Tệp JSON trang đầu của danh sách tỉnh}';

    protected $description = 'Nhập tỉnh, huyện và xã theo địa chỉ cũ từ tinhthanhpho.com';

    public function handle(): int
    {
        try {
            $file = $this->option('provinces') ?: database_path('data-provinces-page-1.json');
            if (!is_readable($file)) {
                throw new RuntimeException("Không đọc được tệp: {$file}");
            }
            $seed = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
            $provinces = $this->list('provinces', $seed);
            $districts = [];
            $wards = [];
            foreach ($provinces as $province) {
                $this->line($province['label']);
                foreach ($this->list("provinces/{$province['code']}/districts") as $district) {
                    $districts[] = $district + ['province_code' => $province['code']];
                    foreach ($this->list("districts/{$district['code']}/wards") as $ward) {
                        $wards[] = $ward + ['district_code' => $district['code']];
                    }
                }
            }
            DB::transaction(function () use ($provinces, $districts, $wards): void {
                foreach (['provinces' => $provinces, 'districts' => $districts, 'wards' => $wards] as $table => $rows) {
                    foreach (array_chunk($rows, 250) as $chunk) {
                        DB::table($table)->upsert($chunk, ['code']);
                    }
                }
            });
            $this->info(sprintf('Đã nhập %d tỉnh, %d huyện, %d xã.', count($provinces), count($districts), count($wards)));

            return self::SUCCESS;
        } catch (Throwable $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }
    }

    private function list(string $path, ?array $seed = null): array
    {
        $limit = $seed['metadata']['limit'] ?? 100;
        $rows = [];
        for ($page = 1; $page <= 100; $page++) {
            $result = $page === 1 && $seed !== null ? $seed : Cache::store('file')->remember(
                "addresses:v1:{$path}:{$limit}:{$page}",
                now()->addDay(),
                function () use ($path, $limit, $page): array {
                    usleep(700_000);
                    $request = Http::acceptJson()->timeout(15);
                    $token = config('services.tinhthanhpho.token');
                    if (is_string($token) && $token !== '') {
                        $request = $request->withToken($token);
                    }
                    $result = $request->get("https://tinhthanhpho.com/api/v1/{$path}", [
                        'limit' => $limit,
                        'page' => $page,
                    ])->throw()->json();
                    $this->validatePage($result, $path, $page);

                    return $result;
                }
            );
            $this->validatePage($result, $path, $page);
            foreach ($result['data'] as $entry) {
                $code = $entry['code'];
                $name = $entry['name'];
                $prefix = $entry['type'].' ';
                $rows[$code] = ['code' => $code, 'label' => str_starts_with($name, $prefix) ? $name : $prefix.$name];
            }
            if (count($rows) === $result['metadata']['total']) {
                return array_values($rows);
            }
            if (!$result['data']) {
                break;
            }
        }
        throw new RuntimeException("Danh sách chưa đủ dữ liệu: {$path}");
    }

    private function validatePage(mixed $result, string $path, int $page): void
    {
        if (!is_array($result) || ($result['success'] ?? false) !== true
            || !is_array($result['data'] ?? null) || !is_int($result['metadata']['total'] ?? null)
            || ($result['metadata']['page'] ?? null) !== $page) {
            throw new RuntimeException("Phản hồi địa chỉ không hợp lệ: {$path}, trang {$page}");
        }
    }
}
