<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'request_id' => ['nullable', 'uuid'],
            'customer_name' => ['required', 'string', 'max:160'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+(). -]{9,18}$/'],
            'email' => ['nullable', 'email', 'max:254'],
            'address' => ['required', 'string', 'max:1000'],
            'note' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:10'],
            'items.*.product_name' => ['required_without:items.*.product_slug', 'nullable', 'string', 'max:160'],
            'items.*.product_slug' => ['nullable', 'string', 'max:160', 'regex:/^[a-z0-9-]+$/D'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
        ]);
        $digits = preg_replace('/[^0-9]/', '', $data['phone']);
        if (strlen($digits) < 9 || strlen($digits) > 15) {
            throw ValidationException::withMessages(['phone' => 'Vui lòng nhập số điện thoại hợp lệ.']);
        }
        $key = $data['request_id'] ?? null;
        // Hash only validated business data, not untrusted prices or extra fields.
        $payload = [
            'customer_name'=>$data['customer_name'], 'phone'=>$data['phone'],
            'email'=>$data['email']??null, 'address'=>$data['address'], 'note'=>$data['note']??null,
            'items'=>array_map(fn($i)=>['product_slug'=>$i['product_slug']??null,'product_name'=>$i['product_name']??null,'quantity'=>(int)$i['quantity']],$data['items']),
        ];
        $hash = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));
        if ($key && ($existing = Order::where('request_id', $key)->first())) {
            return $this->replay($existing, $hash);
        }
        try {
            // Retry transient deadlocks only; all work is transactional, with no external side effects.
            $order = DB::transaction(function () use ($payload, $key, $hash): Order {
                // Resolve every line before claiming the unique request ID. Invalid
                // requests should never insert an order or contend on its unique key.
                $subtotal = 0;
                $seen = [];
                $lines = [];
                foreach ($payload['items'] as $item) {
                    $query = Product::query()->where('is_active', true);
                    $product = $item['product_slug']
                        ? $query->where('slug', $item['product_slug'])->first()
                        : $query->where('name', $item['product_name'])->first();
                    if (! $product) {
                        throw ValidationException::withMessages(['items'=>'Sản phẩm không còn khả dụng. Vui lòng tải lại trang.']);
                    }
                    if (isset($seen[$product->id])) {
                        throw ValidationException::withMessages(['items'=>'Mỗi giống chỉ được xuất hiện một lần trong đơn hàng.']);
                    }
                    $seen[$product->id] = true;
                    $subtotal += $product->price * $item['quantity'];
                    $lines[] = [
                        'product_id'=>$product->id, 'product_name'=>$product->name,
                        'unit_price'=>$product->price, 'quantity'=>$item['quantity'],
                    ];
                }
                $order = Order::create([
                    ...collect($payload)->except('items')->all(),
                    'request_id'=>$key, 'request_hash'=>$key ? $hash : null,
                    'status'=>'pending_confirmation', 'payment_method'=>'cod', 'subtotal'=>$subtotal,
                ]);
                $order->items()->createMany($lines);
                return $order;
            }, 5);
        } catch (UniqueConstraintViolationException $e) {
            // Concurrent retries can race the initial lookup; the DB unique index arbitrates.
            if ($key && ($existing = Order::where('request_id', $key)->first())) {
                return $this->replay($existing, $hash);
            }
            throw $e;
        }
        return $this->receipt($order, 201);
    }

    private function replay(Order $order, string $hash): JsonResponse
    {
        if (!hash_equals($order->request_hash ?? '', $hash)) {
            return response()->json(['message'=>'Mã yêu cầu đã được sử dụng cho dữ liệu khác.'], 409);
        }
        return $this->receipt($order, 200);
    }

    private function receipt(Order $order, int $status): JsonResponse
    {
        return response()->json([
            'message'=>'Đã nhận yêu cầu. Nhân viên chăm sóc khách hàng sẽ gọi xác nhận.',
            'order_number'=>$order->id, 'status'=>$order->status, 'payment_method'=>$order->payment_method,
        ], $status);
    }
}
