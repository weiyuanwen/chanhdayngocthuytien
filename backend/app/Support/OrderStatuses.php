<?php

namespace App\Support;

use App\Models\Order;
use App\Services\OrderAddresses;
use Illuminate\Support\Facades\DB;

final class OrderStatuses
{
    private const IMPORT_ALIASES = [
        '' => 'pending_confirmation',
        'chua giao' => 'confirmed',
        'huy hang' => 'cancelled',
        'cho cskh xac nhan' => 'pending_confirmation',
        'dang giao hang' => 'shipping',
        'hoan tat' => 'completed',
    ];

    public static function custom(): array
    {
        return DB::table('custom_order_statuses')->orderBy('label')->pluck('label', 'code')->all();
    }

    public static function options(): array
    {
        return Order::STATUSES + self::custom();
    }

    public static function label(string $code): string
    {
        return Order::STATUSES[$code] ?? self::custom()[$code] ?? $code;
    }

    public static function importLookup(): array
    {
        $lookup = self::IMPORT_ALIASES;
        foreach (self::options() as $code => $label) {
            $lookup[OrderAddresses::normalize($label)] = $code;
        }

        return $lookup;
    }

    public static function add(string $label): bool
    {
        $key = OrderAddresses::normalize($label);
        if (array_key_exists($key, self::importLookup())) {
            return false;
        }

        return DB::table('custom_order_statuses')->insertOrIgnore([
            'code' => 'custom_'.substr(hash('sha256', $key), 0, 24),
            'label' => $label,
        ]) === 1;
    }
}
