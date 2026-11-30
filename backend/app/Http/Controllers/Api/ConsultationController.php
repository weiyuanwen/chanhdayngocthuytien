<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ConsultationRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ConsultationController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $seedlingForm = $request->hasAny(['product_id', 'province', 'box_quantity']);
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:160'],
            'phone' => ['required', 'string', 'regex:/^[0-9+(). -]{9,18}$/'],
            'email' => ['nullable', 'email', 'max:254'],
            'topic' => [$seedlingForm ? 'nullable' : 'required', 'in:seedling,technical,dealership,promotion,other'],
            'message' => [$seedlingForm ? 'nullable' : 'required', 'string', 'max:2000'],
            'product_id' => ['nullable', 'integer', Rule::exists('products', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'province' => ['nullable', Rule::in(['Đắk Lắk', 'Lâm Đồng', 'Đắk Nông', 'Gia Lai', 'Kon Tum', 'Khác'])],
            'box_quantity' => ['nullable', 'integer', 'min:1', 'max:1000000'],
        ]);
        $digits = preg_replace('/[^0-9]/', '', $data['phone']);
        if (strlen($digits) < 9 || strlen($digits) > 15) {
            throw ValidationException::withMessages(['phone' => 'Vui lòng nhập số điện thoại hợp lệ.']);
        }
        if ($seedlingForm && ! preg_match('/^84[0-9]{9}$/D', $digits)) {
            throw ValidationException::withMessages(['phone' => 'Vui lòng nhập số điện thoại Việt Nam hợp lệ.']);
        }

        $data['topic'] ??= 'seedling';
        $data['message'] ??= '';
        $item = ConsultationRequest::create($data);

        return response()->json(['request_number' => $item->id, 'message' => 'Đã nhận yêu cầu tư vấn.'], 201);
    }
}
