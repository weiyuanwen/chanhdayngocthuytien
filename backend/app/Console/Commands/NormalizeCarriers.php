<?php

namespace App\Console\Commands;

use App\Models\Carrier;
use App\Models\StaffMember;
use App\Support\DeliveryNames;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class NormalizeCarriers extends Command
{
    protected $signature = 'orders:normalize-carriers {--apply : Write the changes; without it nothing is saved}';

    protected $description = 'Split carrier names into carrier and deliverer, and credit orders to the first name listed';

    public function handle(): int
    {
        $rows = [];
        DB::beginTransaction();

        try {
            foreach (Carrier::withTrashed()->orderBy('id')->get() as $carrier) {
                ['carrier' => $name, 'deliverer' => $person] = DeliveryNames::split($carrier->name);
                $orders = DB::table('orders')->where('carrier_id', $carrier->id);
                $count = $orders->count();
                if (($name === $carrier->name && ! $person) || ($carrier->trashed() && $count === 0)) {
                    continue;
                }

                if ($count > 0) {
                    $target = $name === null ? null : Carrier::withTrashed()->firstOrCreate(['name' => $name]);
                    // Query builder on purpose: this is a clean-up, not an edit, so updated_at stays as it was.
                    $orders->update([
                        'carrier_raw' => DB::raw('COALESCE(carrier_raw, carrier)'),
                        'carrier' => $target?->name,
                        'carrier_id' => $target?->id,
                    ] + ($person ? ['deliverer_id' => DB::raw('COALESCE(deliverer_id, '.(int) $this->staffId($person).')')] : []));
                }
                $carrier->delete();
                $rows[] = [$carrier->name, $name ?? '—', $person ?? '—', $count];
            }

            foreach (StaffMember::withTrashed()->orderBy('id')->get() as $staff) {
                $name = DeliveryNames::staff($staff->name);
                $orders = DB::table('orders')->where('staff_member_id', $staff->id);
                $count = $orders->count();
                if ($name === $staff->name || ($staff->trashed() && $count === 0)) {
                    continue;
                }
                $orders->update(['staff_member_id' => $this->staffId($name), 'salesperson' => $name]);
                DB::table('orders')->where('deliverer_id', $staff->id)->update(['deliverer_id' => $this->staffId($name)]);
                $staff->delete();
                $rows[] = [$staff->name.' (nhân viên lên đơn)', '—', $name, $count];
            }

            $this->option('apply') ? DB::commit() : DB::rollBack();
        } catch (\Throwable $exception) {
            DB::rollBack();
            throw $exception;
        }

        $this->table(['Tên cũ', 'Nhà xe', 'Nhân viên', 'Số đơn'], $rows);
        $this->info(($this->option('apply') ? 'Đã cập nhật ' : 'Chạy thử, chưa lưu: ').array_sum(array_column($rows, 3)).' đơn, '.count($rows).' tên.');

        return self::SUCCESS;
    }

    private function staffId(string $name): int
    {
        return StaffMember::withTrashed()->firstOrCreate(['name' => $name])->id;
    }
}
