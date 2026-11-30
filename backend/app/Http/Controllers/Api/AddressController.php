<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AddressController
{
    public function __invoke(Request $request): JsonResponse
    {
        $province = $request->query('province');
        $district = $request->query('district');
        if (($province !== null && (! is_string($province) || ! preg_match('/^\d{2}$/D', $province)))
            || ($district !== null && (! is_string($district) || ! preg_match('/^\d{3}$/D', $district)))) {
            return response()->json(['message' => 'Mã tỉnh hoặc huyện không hợp lệ.'], 400);
        }

        $query = DB::table('address_units');
        if ($district !== null) {
            $query->where('level', 'ward')->where('district_code', $district);
            if ($province !== null) $query->where('province_code', $province);
        } elseif ($province !== null) {
            $query->where('level', 'district')->where('province_code', $province);
        } else {
            $query->where('level', 'province');
        }

        $items = $query->orderBy('name')->orderBy('code')
            ->paginate(min(100, max(1, $request->integer('per_page', 100))), ['code', 'name', 'type'])
            ->withQueryString()
            ->through(fn ($unit) => [
                'code' => $unit->code,
                'label' => str_starts_with($unit->name, $unit->type.' ') ? $unit->name : $unit->type.' '.$unit->name,
            ]);

        return response()->json($items);
    }

    public function currentProvinces(): JsonResponse
    {
        return response()->json(DB::table('current_provinces')->orderBy('label')->get(['code', 'label']));
    }

    public function currentWards(string $province): JsonResponse
    {
        return response()->json(DB::table('current_wards')->where('province_code', $province)->orderBy('label')->get(['code', 'label']));
    }

    public function provinces(): JsonResponse
    {
        return response()->json(DB::table('provinces')->orderBy('label')->get(['code', 'label']));
    }

    public function districts(string $province): JsonResponse
    {
        return response()->json(DB::table('districts')->where('province_code', $province)->orderBy('label')->get(['code', 'label']));
    }

    public function wards(string $district): JsonResponse
    {
        return response()->json(DB::table('wards')->where('district_code', $district)->orderBy('label')->get(['code', 'label']));
    }
}
