<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderAddresses;
use App\Services\OrderCustomer;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $province = $request->input('province_code');
        $district = $request->input('district_code');
        $data = $request->validate([
            'request_id' => ['nullable', 'uuid'],
            'customer_name' => ['required', 'string', 'max:160'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+(). -]{9,18}$/'],
            'email' => ['nullable', 'email', 'max:254'],
            'address_only' => ['sometimes', 'boolean'],
            'address' => ['required', 'string', 'max:1000'],
            'province_code' => ['nullable', 'required_with:district_code', 'string', Rule::exists('address_units', 'code')->where('level', 'province')],
            'district_code' => ['nullable', 'required_with:province_code,ward_code', 'string', Rule::exists('address_units', 'code')->where('level', 'district')->where('province_code', $province)],
            'ward_code' => ['nullable', 'required_with:district_code', 'string', Rule::exists('address_units', 'code')->where('level', 'ward')->where('district_code', $district)->where('province_code', $province)],
            'note' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:10'],
            'items.*.product_name' => ['nullable', 'string', 'max:160'],
            'items.*.product_slug' => ['nullable', 'string', 'max:160', 'regex:/^[a-z0-9-]+$/D'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
        ]);

        foreach ($data['items'] as $index => $item) {
            if (blank($item['product_name'] ?? null) && blank($item['product_slug'] ?? null)) {
                throw ValidationException::withMessages([
                    "items.$index.product_name" => 'Vui lòng chọn tên hoặc mã sản phẩm.',
                ]);
            }
        }

        $normalizedPhone = Customer::normalizePhone($data['phone']);
        if (strlen($normalizedPhone) < 9 || strlen($normalizedPhone) > 15) {
            throw ValidationException::withMessages(['phone' => 'Vui lòng nhập số điện thoại hợp lệ.']);
        }

        $payload = [
            'customer_name' => $data['customer_name'], 'phone' => $normalizedPhone,
            'email' => $data['email'] ?? null, 'address' => $data['address'], 'note' => $data['note'] ?? null,
            'address_only' => (bool) ($data['address_only'] ?? false),
            'province_code' => $data['province_code'] ?? null, 'district_code' => $data['district_code'] ?? null,
            'ward_code' => $data['ward_code'] ?? null,
            'items' => array_map(fn (array $item) => [
                'product_slug' => $item['product_slug'] ?? null,
                'product_name' => $item['product_name'] ?? null,
                'quantity' => (int) $item['quantity'],
            ], $data['items']),
        ];
        $key = $data['request_id'] ?? null;
        $hash = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));
        if ($key && ($existing = Order::where('request_id', $key)->first())) {
            return $this->replay($existing, $hash);
        }

        try {
            $order = DB::transaction(function () use ($payload, $key, $hash): Order {
                $subtotal = 0;
                $seen = [];
                $lines = [];
                foreach ($payload['items'] as $item) {
                    $query = Product::query()->where('is_active', true);
                    $product = $item['product_slug']
                        ? $query->where('slug', $item['product_slug'])->first()
                        : $query->where('name', $item['product_name'])->first();
                    if (! $product) {
                        throw ValidationException::withMessages(['items' => 'Sản phẩm không còn khả dụng. Vui lòng tải lại trang.']);
                    }
                    if (isset($seen[$product->id])) {
                        throw ValidationException::withMessages(['items' => 'Mỗi giống chỉ được xuất hiện một lần trong đơn hàng.']);
                    }
                    $seen[$product->id] = true;
                    $subtotal += $product->price * $item['quantity'];
                    $lines[] = ['product_id' => $product->id, 'product_name' => $product->name,
                        'unit_price' => $product->price, 'quantity' => $item['quantity']];
                }

                $address = [
                    'address' => $payload['address'], 'province_code' => $payload['province_code'],
                    'district_code' => $payload['district_code'], 'ward_code' => $payload['ward_code'],
                ];
                if ($payload['address_only']) {
                    $address['province_code'] = $address['district_code'] = $address['ward_code'] = null;
                } elseif (! $address['province_code']) {
                    $address = app(OrderAddresses::class)->normalizeForSave($address);
                }
                $customer = OrderCustomer::link([
                    ...$address, 'phone' => $payload['phone'], 'customer_name' => $payload['customer_name'],
                    'email' => $payload['email'], 'channel' => 'website',
                ], forceWebsiteSource: true);
                $order = Order::create([
                    ...collect($payload)->except(['items', 'address_only', 'province_code', 'district_code', 'ward_code'])->all(),
                    ...$customer, ...$address,
                    'submitted_via_order_api' => true,
                    'request_id' => $key, 'request_hash' => $key ? $hash : null,
                    'status' => 'pending_confirmation', 'payment_method' => 'cod', 'channel' => 'website', 'subtotal' => $subtotal,
                ]);
                $order->items()->createMany($lines);

                \App\Support\WebsiteNotificationPublisher::record('website.order.created', $order->id);

                return $order;
            }, 5);
        } catch (UniqueConstraintViolationException $error) {
            if ($key && ($existing = Order::where('request_id', $key)->first())) {
                return $this->replay($existing, $hash);
            }
            throw $error;
        }

        return $this->receipt($order, 201);
    }

    private function replay(Order $order, string $hash): JsonResponse
    {
        if (! hash_equals($order->request_hash ?? '', $hash)) {
            return response()->json(['message' => 'Mã yêu cầu đã được sử dụng cho dữ liệu khác.'], 409);
        }

        return $this->receipt($order, 200);
    }

    private function receipt(Order $order, int $status): JsonResponse
    {
        return response()->json([
            'message' => 'Đã nhận yêu cầu. Nhân viên chăm sóc khách hàng sẽ gọi xác nhận.',
            'order_number' => $order->id, 'status' => $order->status, 'payment_method' => $order->payment_method,
        ], $status);
    }
}
