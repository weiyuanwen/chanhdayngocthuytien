<?php

namespace App\Support;

use App\Services\OrderAddresses;

/** Splits the free-text "Nhà xe" value into a carrier and the staff member who delivered; the first name listed wins. */
final class DeliveryNames
{
    public const COMPANY = 'Công Ty Giao';

    public const SELF_PICKUP = 'Tự Lấy';

    private const PEOPLE = [
        'ngoc' => 'Anh Ngọc', 'tam' => 'Tâm', 'tien' => 'Tiến', 'van' => 'Thuý Vân', 'thuy van' => 'Thuý Vân',
        'thanh' => 'Thành', 'be em' => 'Bé Em', 'bi tung' => 'Bi Tùng',
    ];

    private const CARRIERS = [
        'truc tiep' => self::COMPANY, 'cong ty' => self::COMPANY, 'da giao' => self::COMPANY, 'tu giao' => self::COMPANY,
        'tu cho' => self::SELF_PICKUP, 'khach cho' => self::SELF_PICKUP, 'nhon lay' => self::SELF_PICKUP, 'sang toi lay' => self::SELF_PICKUP,
        'tuan dieuu' => 'Tuấn Diệu', 'nhu ys' => 'Như Ý', 'tiet dat' => 'Tiến Đạt',
        'quynh bnhi' => 'Quỳnh Nhi', 'xe quynh nhi' => 'Quỳnh Nhi', 'quynh nhi nha hieu' => 'Quỳnh Nhi',
        'gia baor tram ca' => 'Gia Bảo', 'gia bao quoc dat' => 'Gia Bảo',
        'xe phuong trang' => 'Phương Trang', 'tuan kiet anh bay' => 'Anh Bảy',
    ];

    /** @return array{carrier: ?string, deliverer: ?string} */
    public static function split(?string $value): array
    {
        $result = ['carrier' => null, 'deliverer' => null];
        $whole = self::CARRIERS[OrderAddresses::normalize((string) $value)] ?? null;

        foreach ($whole ? [$whole] : self::parts($value) as $part) {
            $person = self::person($part);
            if ($person) {
                $result['deliverer'] ??= $person;
            } else {
                $result['carrier'] ??= self::carrier($part);
            }
        }

        return $result;
    }

    /** The staff member credited with an order when several are listed. */
    public static function staff(?string $value): ?string
    {
        $first = self::parts($value)[0] ?? null;

        return $first === null ? null : (self::person($first) ?? $first);
    }

    /** @return list<string> */
    private static function parts(?string $value): array
    {
        $parts = preg_split('/[,;\/&]|\shoặc\s/iu', (string) $value);

        return array_values(array_filter(array_map(trim(...), $parts), fn (string $part): bool => $part !== ''));
    }

    private static function person(string $name): ?string
    {
        $key = preg_replace(['/^(anh|a|chi|c) /', '/ (giao|cho)( truc tiep)?$/'], '', OrderAddresses::normalize($name));

        return self::PEOPLE[$key] ?? null;
    }

    private static function carrier(string $name): string
    {
        $key = OrderAddresses::normalize($name);
        if (str_starts_with($key, 'tu lay')) {
            return self::SELF_PICKUP;
        }

        // "Quỳnh Nhi (129)" is the carrier plus a note.
        return self::CARRIERS[$key] ?? (trim(preg_replace('/\s*\([^)]*\)\s*$/u', '', $name)) ?: $name);
    }
}
