<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AddressController
{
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
