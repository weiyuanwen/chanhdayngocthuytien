<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ConsultationRequest;
use App\Services\OrderCustomer;
use App\Support\ConsultationSpamFilter;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ConsultationController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $seedlingForm = $request->hasAny(['product_id', 'province', 'box_quantity']);
        $data = $request->validate([
            'request_id' => ['nullable', 'uuid'],
            'customer_name' => ['required', 'string', 'max:160'],
            'phone' => ['required', 'string', 'regex:/^[0-9+(). -]{9,18}$/'],
            'email' => ['nullable', 'email', 'max:254'],
            'topic' => [$seedlingForm ? 'nullable' : 'required', 'in:seedling,technical,dealership,promotion,other'],
            'message' => [$seedlingForm ? 'nullable' : 'required', 'string', 'max:2000'],
            'product_id' => ['nullable', 'integer', Rule::exists('products', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'province' => ['nullable', Rule::in(ConsultationRequest::GROWING_REGIONS)],
            'box_quantity' => ['nullable', 'integer', 'min:1', 'max:1000000'],
        ]);

        $digits = preg_replace('/[^0-9]/', '', $data['phone']);
        if (strlen($digits) < 9 || strlen($digits) > 15) {
            throw ValidationException::withMessages(['phone' => 'Vui lòng nhập số điện thoại hợp lệ.']);
        }
        if ($seedlingForm && ! preg_match('/^84[0-9]{9}$/D', $digits)) {
            throw ValidationException::withMessages(['phone' => 'Vui lòng nhập số điện thoại Việt Nam hợp lệ.']);
        }
        if (ConsultationSpamFilter::isFakePhone($digits)) {
            Log::warning('Consultation submission blocked: phone looks fake', ['phone' => $data['phone']]);
            throw ValidationException::withMessages(['phone' => 'Vui lòng nhập số điện thoại hợp lệ.']);
        }
        if (ConsultationSpamFilter::containsPromotionalLink($data['message'] ?? '')) {
            Log::warning('Consultation submission blocked: message looks promotional', [
                'phone' => $data['phone'], 'message' => $data['message'],
            ]);
            throw ValidationException::withMessages(['message' => 'Nội dung không hợp lệ.']);
        }

        $key = $data['request_id'] ?? null;
        $payload = [
            'customer_name' => $data['customer_name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'topic' => $data['topic'] ?? 'seedling',
            'message' => $data['message'] ?? '',
            'product_id' => $data['product_id'] ?? null,
            'province' => $data['province'] ?? null,
            'box_quantity' => $data['box_quantity'] ?? null,
        ];
        $hash = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));
        if ($key && ($existing = ConsultationRequest::withTrashed()->where('request_id', $key)->first())) {
            return $this->replay($existing, $hash);
        }

        try {
            $item = DB::transaction(function () use ($payload, $key, $hash): ConsultationRequest {
                OrderCustomer::link([
                    'customer_name' => $payload['customer_name'],
                    'phone' => $payload['phone'],
                    'email' => $payload['email'],
                    'channel' => 'website',
                ], forceWebsiteSource: true);

                $item = ConsultationRequest::create([
                    ...$payload,
                    'request_id' => $key,
                    'request_hash' => $key ? $hash : null,
                ]);
                \App\Support\WebsiteNotificationPublisher::record('website.consultation.created', $item->id);

                return $item;
            }, 3);
        } catch (UniqueConstraintViolationException $error) {
            if ($key && ($existing = ConsultationRequest::withTrashed()->where('request_id', $key)->first())) {
                return $this->replay($existing, $hash);
            }
            throw $error;
        }

        return $this->receipt($item, 201);
    }

    private function replay(ConsultationRequest $item, string $hash): JsonResponse
    {
        if (! hash_equals($item->request_hash ?? '', $hash)) {
            return response()->json(['message' => 'Mã yêu cầu đã được sử dụng cho dữ liệu khác.'], 409);
        }

        return $this->receipt($item, 200);
    }

    private function receipt(ConsultationRequest $item, int $status): JsonResponse
    {
        return response()->json(['request_number' => $item->id, 'message' => 'Đã nhận yêu cầu tư vấn.'], $status);
    }
}
