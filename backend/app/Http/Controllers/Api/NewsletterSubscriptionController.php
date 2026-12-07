<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ConsultationRequest;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Ramsey\Uuid\Uuid;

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

        // Reuse the consultation request's unique key for concurrent newsletter submissions.
        $key = Uuid::uuid5(Uuid::NAMESPACE_URL, 'newsletter:'.hash_hmac('sha256', $phone, config('app.key')))->toString();
        ConsultationRequest::firstOrCreate([
            'request_id' => $key,
        ], [
            'customer_name' => 'Khách đăng ký nhận tin',
            'phone' => $phone,
            'topic' => ConsultationRequest::TOPIC_NEWSLETTER,
            'message' => 'Đăng ký nhận tin từ website.',
        ]);

        return response()->json(['message' => 'Đã lưu số điện thoại đăng ký nhận tin.']);
    }
}
