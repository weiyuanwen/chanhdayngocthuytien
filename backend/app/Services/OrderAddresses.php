<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderAddresses
{
    public static function options(string $level, ?string $province = null, ?string $district = null): array
    {
        if (($level === 'district' && ! $province) || ($level === 'ward' && ! $district)) {
            return [];
        }

        return DB::table('address_units')->where('level', $level)
            ->when($province, fn ($query) => $query->where('province_code', $province))
            ->when($district, fn ($query) => $query->where('district_code', $district))
            ->orderBy('name')->pluck('name', 'code')->all();
    }

    public function matchProvince(string $value): ?string
    {
        $needle = self::normalize($value);
        $needle = ['dak lak' => 'dak lak', 'dak nong' => 'dak nong', 'kom tum' => 'kon tum'][$needle] ?? $needle;
        foreach (self::options('province') as $code => $name) {
            if ($needle === self::normalize($name)) {
                return (string) $code;
            }
        }

        return null;
    }

    public function matchDistrict(?string $province, string $address): ?string
    {
        $segments = preg_split('/[,;\n-]+/', $address);
        $address = ' '.self::normalize($address).' ';
        $matches = [];

        foreach (self::options('district', $province) as $code => $name) {
            $needle = self::normalize($name);
            if (str_contains($address, " huyen {$needle} ")
                || str_contains($address, " thi xa {$needle} ")
                || str_contains($address, " thanh pho {$needle} ")
                || in_array($needle, array_map(self::normalize(...), $segments), true)) {
                $matches[] = (string) $code;
            }
        }

        return count($matches) === 1 ? $matches[0] : null;
    }

    public function splitStructuredAddress(string $address): ?array
    {
        $parts = array_map('trim', explode(',', $address));
        if (count($parts) < 4) {
            return null;
        }

        $provinceName = array_pop($parts);
        $districtName = array_pop($parts);
        $wardName = array_pop($parts);
        $codes = [];
        foreach (['province' => $provinceName, 'district' => $districtName, 'ward' => $wardName] as $level => $label) {
            $query = DB::table('address_units')->where('level', $level)
                ->when($codes['province_code'] ?? null, fn ($query, $code) => $query->where('province_code', $code))
                ->when($codes['district_code'] ?? null, fn ($query, $code) => $query->where('district_code', $code));
            $label = self::normalize($label);
            $matches = $query->get(['code', 'name', 'type'])->filter(function ($row) use ($label) {
                $name = self::normalize($row->name);

                return $label === $name || $label === self::normalize($row->type.' '.$row->name);
            });
            if ($matches->count() !== 1) {
                return null;
            }

            $codes[$level.'_code'] = $matches->first()->code;
        }

        return ['address' => implode(', ', $parts), ...$codes];
    }

    public static function normalize(string $value): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii($value, 'vi'))));
    }
}
