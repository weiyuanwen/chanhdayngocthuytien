<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\ConsultationRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
class ConsultationController extends Controller {
    public function store(Request $request): JsonResponse {
        $data = $request->validate([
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
        $item = ConsultationRequest::create($data);
        return response()->json(['request_number'=>$item->id,'message'=>'Đã nhận yêu cầu tư vấn.'],201);
    }
}
