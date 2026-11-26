<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\ConsultationRequest;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
class ConsultationController extends Controller {
    public function store(Request $request): JsonResponse {
        $data = $request->validate([
            'request_id'=>['nullable','uuid'],
            'customer_name'=>['required','string','max:160'],
            'phone'=>['required','string','regex:/^[0-9+(). -]{9,18}$/'],
            'email'=>['nullable','email','max:254'],
            'topic'=>['required','in:seedling,technical,dealership,promotion,other'],
            'message'=>['required','string','max:2000'],
        ]);
        $digits = preg_replace('/[^0-9]/', '', $data['phone']);
        if (strlen($digits) < 9 || strlen($digits) > 15) {
            throw \Illuminate\Validation\ValidationException::withMessages(['phone'=>'Vui lòng nhập số điện thoại hợp lệ.']);
        }
        $key = $data['request_id'] ?? null;
        $payload = [
            'customer_name'=>$data['customer_name'],
            'phone'=>$data['phone'],
            'email'=>$data['email'] ?? null,
            'topic'=>$data['topic'],
            'message'=>$data['message'],
        ];
        $hash = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));
        if ($key && ($existing = ConsultationRequest::where('request_id', $key)->first())) {
            return $this->replay($existing, $hash);
        }
        try {
            $item = ConsultationRequest::create([
                ...$payload, 'request_id'=>$key, 'request_hash'=>$key ? $hash : null,
            ]);
        } catch (UniqueConstraintViolationException $e) {
            if ($key && ($existing = ConsultationRequest::where('request_id', $key)->first())) {
                return $this->replay($existing, $hash);
            }
            throw $e;
        }
        return $this->receipt($item, 201);
    }

    private function replay(ConsultationRequest $item, string $hash): JsonResponse {
        if (!hash_equals($item->request_hash ?? '', $hash)) {
            return response()->json(['message'=>'Mã yêu cầu đã được sử dụng cho dữ liệu khác.'], 409);
        }
        return $this->receipt($item, 200);
    }

    private function receipt(ConsultationRequest $item, int $status): JsonResponse {
        return response()->json(['request_number'=>$item->id,'message'=>'Đã nhận yêu cầu tư vấn.'], $status);
    }
}
