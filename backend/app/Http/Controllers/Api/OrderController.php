<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Services\OrderCustomer;
use App\Services\OrderAddresses;
use Illuminate\Validation\Rule;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $province = $request->input('province_code');
        $district = $request->input('district_code');
        $province = is_string($province) ? $province : null;
        $district = is_string($district) ? $district : null;

        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:160'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+(). -]{9,18}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'address_only' => ['sometimes', 'boolean'],
            'address' => ['required', 'string', 'max:1000'],
            'province_code' => ['nullable', 'required_with:district_code', 'string', Rule::exists('address_units', 'code')->where('level', 'province')],
            'district_code' => ['nullable', 'required_with:province_code,ward_code', 'string', Rule::exists('address_units', 'code')->where('level', 'district')
                ->where('province_code', $province)],
            'ward_code' => ['nullable', 'required_with:district_code', 'string', Rule::exists('address_units', 'code')->where('level', 'ward')
                ->where('district_code', $district)->where('province_code', $province)],
            'note' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:10'],
            'items.*.product_name' => ['required', 'string', 'max:160'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
        ]);

        $order = DB::transaction(function () use ($data): Order {
            $phone = Customer::normalizePhone($data['phone']);
            if (strlen($phone) < 9 || strlen($phone) > 15) {
                throw ValidationException::withMessages(['phone' => 'Số điện thoại không hợp lệ.']);
            }

            $address = [
                'address' => $data['address'],
                'province_code' => $data['province_code'] ?? null,
                'district_code' => $data['district_code'] ?? null,
                'ward_code' => $data['ward_code'] ?? null,
            ];
            if ($data['address_only'] ?? false) {
                $address['province_code'] = $address['district_code'] = $address['ward_code'] = null;
            } elseif (! $address['province_code']) {
                $address = app(OrderAddresses::class)->splitStructuredAddress($address['address']) ?? $address;
            }

            $customer = OrderCustomer::link([
                ...$address,
                'phone' => $phone,
                'customer_name' => $data['customer_name'],
                'email' => $data['email'] ?? null,
                'channel' => 'website',
            ]);

            $order = Order::create([
                ...$customer,
                ...$address,
                'customer_name' => $data['customer_name'],
                'phone' => $data['phone'],
                'note' => $data['note'] ?? null,
                'status' => 'pending_confirmation',
                'payment_method' => 'cod',
                'channel' => 'website',
                'subtotal' => 0,
            ]);

            $subtotal = 0;
            foreach ($data['items'] as $item) {
                $product = Product::query()->where('is_active', true)->where('name', $item['product_name'])->first();
                if (! $product) {
                    throw ValidationException::withMessages(['items' => 'Sản phẩm không còn khả dụng. Vui lòng tải lại trang.']);
                }
                $subtotal += $product->price * $item['quantity'];
                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => $product->price,
                    'quantity' => $item['quantity'],
                ]);
            }

            $order->update(['subtotal' => $subtotal]);

            return $order;
        });

        return response()->json([
            'message' => 'Đã nhận yêu cầu. Nhân viên chăm sóc khách hàng sẽ gọi xác nhận.',
            'order_number' => $order->id,
            'status' => $order->status,
            'payment_method' => $order->payment_method,
        ], 201);
    }
}
