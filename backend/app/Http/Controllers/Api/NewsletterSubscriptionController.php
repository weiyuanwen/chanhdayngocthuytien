<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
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

        $phone = Customer::normalizePhone($data['phone']);
        if (! preg_match('/^0(?:3[2-9]|5[25689]|7[06789]|8[1-9]|9[0-46-9])[0-9]{7}$/D', $phone)) {
            throw ValidationException::withMessages([
                'phone' => 'Vui lòng nhập số điện thoại di động Việt Nam hợp lệ.',
            ]);
        }

        DB::transaction(fn () => OrderCustomer::link([
            'customer_name' => 'Khách đăng ký nhận tin',
            'phone' => $phone,
            'channel' => 'website',
        ], forceWebsiteSource: true), 3);

        return response()->json(['message' => 'Đã lưu số điện thoại đăng ký nhận tin.']);
    }
}
