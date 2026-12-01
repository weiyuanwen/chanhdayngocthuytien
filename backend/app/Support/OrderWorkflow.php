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

    public static function canTransition(string $from, string $to): bool
    {
        return $from === $to || in_array($to, self::NEXT[$from] ?? [], true);
    }

    public static function options(string $current): array
    {
        $allowed = [$current, ...(self::NEXT[$current] ?? [])];

        return array_intersect_key(self::STATUSES, array_flip($allowed));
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
