<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\OrderCustomer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NewsletterSubscriptionController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'regex:/^[0-9+(). -]{9,18}$/'],
        ]);

        $digits = preg_replace('/\D/', '', $data['phone']);
        if (strlen($digits) < 9 || strlen($digits) > 15) {
            throw ValidationException::withMessages([
                'phone' => 'Vui lòng nhập số điện thoại hợp lệ.',
            ]);
        }

        DB::transaction(fn () => OrderCustomer::link([
            'customer_name' => 'Khách đăng ký nhận tin',
            'phone' => $data['phone'],
            'channel' => 'website',
        ], forceWebsiteSource: true), 3);

        return response()->json(['message' => 'Đã lưu số điện thoại đăng ký nhận tin.']);
    }
}
