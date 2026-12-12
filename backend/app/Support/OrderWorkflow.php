<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

final class OrderWorkflow
{
    public const STATUSES = [
        'pending_confirmation' => 'Chờ CSKH xác nhận',
        'confirmed' => 'Đã xác nhận',
        'preparing' => 'Đang chuẩn bị',
        'shipping' => 'Đang giao hàng',
        'completed' => 'Hoàn tất',
        'cancelled' => 'Đã hủy',
    ];

    private const NEXT = [
        'pending_confirmation' => ['confirmed', 'cancelled'],
        'confirmed' => ['preparing', 'cancelled'],
        'preparing' => ['shipping', 'cancelled'],
        'shipping' => ['completed'],
        'completed' => [],
        'cancelled' => [],
    ];

    public const DELIVERY_STATUSES = [
        'pending_confirmation' => 'Chưa giao',
        'completed' => 'Đã giao',
        'cancelled' => 'Huỷ hàng',
        'returned' => 'Hoàn hàng',
    ];

    public static function deliveryStatus(string $status): string
    {
        return match ($status) {
            'completed', 'returned', 'cancelled' => $status,
            'customer_cancelled' => 'cancelled',
            default => 'pending_confirmation',
        };
    }

    public static function deliveryVisibility(): array
    {
        return \App\Models\WebsiteSetting::current()->options['order_status_visibility'] ?? [];
    }

    public static function deliveryOptions(?string $current = null): array
    {
        $visibility = self::deliveryVisibility();
        $choices = self::DELIVERY_STATUSES + OrderStatuses::options();
        $defaults = self::DELIVERY_STATUSES + OrderStatuses::custom();
        $visible = array_filter($choices, fn (string $code): bool => $visibility[$code] ?? isset($defaults[$code]), ARRAY_FILTER_USE_KEY);

        if ($current !== null) {
            $selection = self::deliverySelection($current, $visibility);
            $visible[$selection] ??= $choices[$selection] ?? OrderStatuses::label($selection);
        }

        return $visible;
    }

    public static function deliverySelection(string $status, ?array $visibility = null): string
    {
        $visibility ??= self::deliveryVisibility();

        // Keep existing delivery labels for legacy workflow statuses unless configured.
        return array_key_exists($status, $visibility) || ! isset(\App\Models\Order::STATUSES[$status])
            ? $status
            : self::deliveryStatus($status);
    }

    public static function fromDeliverySelection(?string $current, string $selected): string
    {
        if (! array_key_exists($selected, self::deliveryOptions($current))) {
            throw ValidationException::withMessages(['data.delivery_status' => 'Tình trạng này không còn trong danh sách chọn.']);
        }

        return $current !== null && self::deliverySelection($current) === $selected ? $current : $selected;
    }

    public static function canTransition(string $from, string $to): bool
    {
        return $from === $to || array_key_exists($to, self::options($from));
    }

    public static function options(string $current): array
    {
        $allowed = [$current, ...(self::NEXT[$current] ?? [])];

        $builtIn = \App\Models\Order::STATUSES;
        $custom = OrderStatuses::custom();
        $options = array_intersect_key($builtIn + $custom, array_flip($allowed));
        if (in_array($current, ['pending_confirmation', 'confirmed', 'preparing', 'shipping'], true)) {
            $options += $custom;
        }

        return $options + [$current => OrderStatuses::label($current)];
    }

    public static function validate(string $from, string $to): void
    {
        if (! self::canTransition($from, $to)) {
            throw ValidationException::withMessages([
                'data.status' => 'Không thể chuyển đơn hàng từ trạng thái hiện tại sang trạng thái đã chọn.',
            ]);
        }
    }
}
