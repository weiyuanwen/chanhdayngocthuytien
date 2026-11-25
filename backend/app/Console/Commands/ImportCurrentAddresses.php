<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class ImportCurrentAddresses extends Command
{
    protected $signature = 'addresses:import-current {file? : Checked-in CC BY 4.0 two-tier dataset} {--apply : Write data in an atomic transaction}';
    protected $description = 'Validate and optionally import the 2025+ Vietnamese provinces/wards, without changing legacy addresses';

    public function handle(): int
    {
        try {
            $path = $this->argument('file') ?: database_path('data-current-addresses.json');
            if (! is_readable($path)) throw new RuntimeException('Snapshot not readable');
            $snapshot = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
            $provinces = $snapshot['provinces'] ?? null;
            $wards = $snapshot['wards'] ?? null;
            if (($snapshot['license'] ?? null) !== 'CC BY 4.0'
                || ! is_array($provinces) || count($provinces) !== 34
                || ! is_array($wards) || count($wards) !== 3321) {
                throw new RuntimeException('Dataset license or 34/3321 counts invalid');
            }
            $codes = [];
            foreach ($provinces as $p) {
                if (! is_array($p) || ! preg_match('/^[0-9]{2}$/D', $p['code'] ?? '')
                    || ! is_string($p['label'] ?? null) || trim($p['label']) === ''
                    || isset($codes[$p['code']])) throw new RuntimeException('Invalid province');
                $codes[$p['code']] = true;
            }
            $wardCodes = [];
            foreach ($wards as $x) {
                if (! is_array($x) || ! preg_match('/^[0-9]{5}$/D', $x['code'] ?? '')
                    || ! isset($codes[$x['province_code'] ?? ''])
                    || ! is_string($x['label'] ?? null) || trim($x['label']) === ''
                    || isset($wardCodes[$x['code']])) throw new RuntimeException('Invalid ward');
                $wardCodes[$x['code']] = true;
            }
            if (! $this->option('apply')) {
                $this->info('Valid 34 provinces and 3321 wards (dry run). Use --apply to import.');
                return self::SUCCESS;
            }
            DB::transaction(function () use ($provinces, $wards): void {
                foreach (array_chunk($provinces, 200) as $chunk) {
                    DB::table('current_provinces')->upsert($chunk, ['code'], ['label']);
                }
                foreach (array_chunk($wards, 200) as $chunk) {
                    DB::table('current_wards')->upsert($chunk, ['code'], ['province_code', 'label']);
                }
                // Remove rows no longer in a freshly reviewed snapshot.
                DB::table('current_wards')->whereNotIn('code', array_column($wards, 'code'))->delete();
                DB::table('current_provinces')->whereNotIn('code', array_column($provinces, 'code'))->delete();
            });
            $this->info('Imported 34 provinces, 3321 wards, source as of '.$snapshot['data_as_of'].'.');
            return self::SUCCESS;
        } catch (Throwable $error) {
            $this->error($error->getMessage());
            return self::FAILURE;
        }
    }
}
