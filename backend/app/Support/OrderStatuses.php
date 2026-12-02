<?php

namespace App\Support;

use App\Models\CustomOrderStatus;
use App\Models\Order;
use App\Services\OrderAddresses;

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
        return CustomOrderStatus::query()->orderBy('label')->pluck('label', 'code')->all();
    }

    public static function options(): array
    {
        return Order::STATUSES + self::custom();
    }

    public static function label(string $code): string
    {
        return Order::STATUSES[$code]
            ?? CustomOrderStatus::withTrashed()->whereKey($code)->value('label')
            ?? $code;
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

        $existing = CustomOrderStatus::withTrashed()->get()->first(
            fn (CustomOrderStatus $status): bool => OrderAddresses::normalize($status->label) === $key,
        );

        if ($existing) {
            if (! $existing->trashed()) {
                return false;
            }

            $existing->label = $label;
            $existing->restore();

            return true;
        }

        CustomOrderStatus::query()->create([
            'code' => 'custom_'.substr(hash('sha256', $key), 0, 24),
            'label' => $label,
        ]);

        return true;
    }

    public static function update(string $code, string $label): bool
    {
        $key = OrderAddresses::normalize($label);
        $status = CustomOrderStatus::query()->findOrFail($code);

        $systemLabels = array_map(OrderAddresses::normalize(...), array_values(Order::STATUSES));
        if (in_array($key, $systemLabels, true) || array_key_exists($key, self::IMPORT_ALIASES)) {
            return false;
        }

        $duplicate = CustomOrderStatus::withTrashed()->get()->first(
            fn (CustomOrderStatus $candidate): bool => $candidate->code !== $code
                && OrderAddresses::normalize($candidate->label) === $key,
        );

        if ($duplicate) {
            return false;
        }

        $status->update(['label' => $label]);

        return true;
    }

    public static function delete(string $code): void
    {
        CustomOrderStatus::query()->findOrFail($code)->delete();
    }
}
