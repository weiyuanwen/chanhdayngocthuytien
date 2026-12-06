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

        $street = implode(', ', array_filter($parts, fn (string $part): bool => $part !== ''));

        return $street === '' ? null : ['address' => $street, ...$codes];
    }

    public function normalizeForSave(array $data): array
    {
        if (blank($data['address'] ?? null) || filled($data['ward_code'] ?? null)) {
            return $data;
        }

        $location = $this->splitImportedAddress($data['address'], $data['province_code'] ?? null);
        if (! $location || (filled($data['district_code'] ?? null) && $data['district_code'] !== $location['district_code'])) {
            return $data;
        }

        return array_replace($data, $location);
    }

    public function splitImportedAddress(string $address, ?string $provinceCode): ?array
    {
        $structured = $this->splitStructuredAddress($address);
        if ($structured && (! $provinceCode || $structured['province_code'] === $provinceCode)) {
            return $structured;
        }

        $province = $this->matchSuffix($address, 'province');
        if ($province && $provinceCode && $province['code'] !== $provinceCode) {
            return null;
        }

        $provinceCode ??= $province['code'] ?? null;
        $localAddress = $province['remaining'] ?? $address;
        $ward = $this->matchSuffix($localAddress, 'ward', $provinceCode, explicitOnly: true);
        $district = $ward ? null : $this->matchSuffix($localAddress, 'district', $provinceCode);
        $districtCode = $district['code'] ?? null;
        $provinceCode ??= $district['province_code'] ?? null;
        $street = $district['remaining'] ?? $localAddress;

        $ward ??= $this->matchSuffix($street, 'ward', $provinceCode, $districtCode);
        $provinceCode ??= $ward['province_code'] ?? null;
        $districtCode ??= $ward['district_code'] ?? null;

        if (! $provinceCode || (! $districtCode && ! $province)) {
            return null;
        }

        // Keep the locality as part of a place name, such as “Bưu điện Tú An”.
        if ($ward && $ward['separated'] && filled($ward['remaining'])) {
            $street = $ward['remaining'];
        }

        return [
            'address' => filled($street) ? $street : $address,
            'province_code' => $provinceCode,
            'district_code' => $districtCode,
            'ward_code' => $ward['code'] ?? null,
        ];
    }

    private function matchSuffix(string $address, string $level, ?string $province = null, ?string $district = null, bool $explicitOnly = false): ?array
    {
        $units = DB::table('address_units')->where('level', $level)
            ->when($province, fn ($query) => $query->where('province_code', $province))
            ->when($district, fn ($query) => $query->where('district_code', $district))
            ->get(['code', 'name', 'type', 'province_code', 'district_code']);

        preg_match_all('/[\p{L}\p{N}]+/u', $address, $tokens, PREG_OFFSET_CAPTURE);
        foreach (array_slice($tokens[0], -12) as [, $offset]) {
            $originalSuffix = substr($address, $offset);
            $suffix = self::normalize($originalSuffix);
            $explicitWard = $level === 'ward' && preg_match('/^(?:xa|phuong|thi tran|dac khu) (.+)$/D', $suffix, $wardName);
            if ($explicitOnly && ! $explicitWard) {
                continue;
            }

            $prefix = substr($address, 0, $offset);
            if ($level === 'district' && preg_match('/(?:^| )(?:xa|phuong|thi tran|dac khu)$/D', self::normalize($prefix))) {
                continue;
            }

            $separated = preg_match('/[,;:–—-]\s*$/u', $prefix) === 1;
            $bareNameAllowed = $prefix === '' || $separated || ($level === 'ward' && $district);
            $matches = $units->filter(fn ($unit): bool => ($bareNameAllowed && $suffix === self::normalize($unit->name))
                || $suffix === self::normalize($unit->type.' '.$unit->name)
                || ($explicitWard && $wardName[1] === self::normalize($unit->name)));

            if ($matches->isEmpty() && $explicitWard && $province && strlen($wardName[1]) >= 5) {
                // Correct only a repeated-letter typo, within a known province.
                $collapse = static fn (string $name): string => preg_replace('/([a-z])\1+/', '$1', $name);
                $matches = $units->filter(function ($unit) use ($collapse, $wardName): bool {
                    $name = self::normalize($unit->name);

                    return $collapse($wardName[1]) === $collapse($name)
                        && levenshtein($wardName[1], $name) === 1;
                });
            }

            if ($matches->count() > 1 && preg_match('/[^\x00-\x7F]/u', $originalSuffix)) {
                $withAccents = static fn (string $value): string => trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', Str::lower($value)));
                $exactMatches = $matches->filter(fn ($unit): bool => in_array($withAccents($originalSuffix), [
                    $withAccents($unit->name),
                    $withAccents($unit->type.' '.$unit->name),
                ], true));
                if ($exactMatches->count() === 1) {
                    $matches = $exactMatches;
                }
            }

            if ($matches->isNotEmpty()) {
                $match = $matches->first();

                return $matches->count() === 1 ? [
                    'code' => (string) $match->code,
                    'province_code' => $match->province_code,
                    'district_code' => $match->district_code,
                    'separated' => $explicitWard || $separated,
                    'remaining' => preg_replace('/[\s,;:–—-]+$/u', '', $prefix),
                ] : null;
            }
        }

        return null;
    }

    public function splitImportedAddress(string $address, ?string $provinceCode): ?array
    {
        $structured = $this->splitStructuredAddress($address);
        if ($structured && (! $provinceCode || $structured['province_code'] === $provinceCode)) {
            return $structured;
        }

        $province = $this->matchSuffix($address, 'province');
        if ($province && $provinceCode && $province['code'] !== $provinceCode) {
            return null;
        }

        $provinceCode ??= $province['code'] ?? null;
        $localAddress = $province['remaining'] ?? $address;
        $ward = $this->matchSuffix($localAddress, 'ward', $provinceCode, explicitOnly: true);
        $district = $ward ? null : $this->matchSuffix($localAddress, 'district', $provinceCode);
        $districtCode = $district['code'] ?? null;
        $provinceCode ??= $district['province_code'] ?? null;
        $street = $district['remaining'] ?? $localAddress;

        $ward ??= $this->matchSuffix($street, 'ward', $provinceCode, $districtCode);
        $provinceCode ??= $ward['province_code'] ?? null;
        $districtCode ??= $ward['district_code'] ?? null;

        if (! $provinceCode || blank($street) || (! $districtCode && ! $province)) {
            return null;
        }

        // Keep the locality as part of a place name, such as “Bưu điện Tú An”.
        if ($ward && $ward['separated'] && filled($ward['remaining'])) {
            $street = $ward['remaining'];
        }

        return [
            'address' => $street,
            'province_code' => $provinceCode,
            'district_code' => $districtCode,
            'ward_code' => $ward['code'] ?? null,
        ];
    }

    private function matchSuffix(string $address, string $level, ?string $province = null, ?string $district = null, bool $explicitOnly = false): ?array
    {
        $units = DB::table('address_units')->where('level', $level)
            ->when($province, fn ($query) => $query->where('province_code', $province))
            ->when($district, fn ($query) => $query->where('district_code', $district))
            ->get(['code', 'name', 'type', 'province_code', 'district_code']);

        preg_match_all('/[\p{L}\p{N}]+/u', $address, $tokens, PREG_OFFSET_CAPTURE);
        foreach (array_slice($tokens[0], -12) as [, $offset]) {
            $originalSuffix = substr($address, $offset);
            $suffix = self::normalize($originalSuffix);
            $explicitWard = $level === 'ward' && preg_match('/^(?:xa|phuong|thi tran|dac khu) (.+)$/D', $suffix, $wardName);
            if ($explicitOnly && ! $explicitWard) {
                continue;
            }

            $prefix = substr($address, 0, $offset);
            if ($level === 'district' && preg_match('/(?:^| )(?:xa|phuong|thi tran|dac khu)$/D', self::normalize($prefix))) {
                continue;
            }

            $matches = $units->filter(fn ($unit): bool => $suffix === self::normalize($unit->name)
                || $suffix === self::normalize($unit->type.' '.$unit->name)
                || ($explicitWard && $wardName[1] === self::normalize($unit->name)));

            if ($matches->isEmpty() && $explicitWard && $province && strlen($wardName[1]) >= 5) {
                // Correct only a repeated-letter typo, within a known province.
                $collapse = static fn (string $name): string => preg_replace('/([a-z])\1+/', '$1', $name);
                $matches = $units->filter(function ($unit) use ($collapse, $wardName): bool {
                    $name = self::normalize($unit->name);

                    return $collapse($wardName[1]) === $collapse($name)
                        && levenshtein($wardName[1], $name) === 1;
                });
            }

            if ($matches->count() > 1 && preg_match('/[^\x00-\x7F]/u', $originalSuffix)) {
                $withAccents = static fn (string $value): string => trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', Str::lower($value)));
                $exactMatches = $matches->filter(fn ($unit): bool => in_array($withAccents($originalSuffix), [
                    $withAccents($unit->name),
                    $withAccents($unit->type.' '.$unit->name),
                ], true));
                if ($exactMatches->count() === 1) {
                    $matches = $exactMatches;
                }
            }

            if ($matches->isNotEmpty()) {
                $match = $matches->first();

                return $matches->count() === 1 ? [
                    'code' => (string) $match->code,
                    'province_code' => $match->province_code,
                    'district_code' => $match->district_code,
                    'separated' => $explicitWard || preg_match('/[,;:–—-]\s*$/u', $prefix) === 1,
                    'remaining' => preg_replace('/[\s,;:–—-]+$/u', '', $prefix),
                ] : null;
            }
        }

        return null;
    }

    public static function normalize(string $value): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii($value, 'vi'))));
    }
}
