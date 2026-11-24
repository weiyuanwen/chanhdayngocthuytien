<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:160'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+(). -]{9,18}$/'],
            'email' => ['nullable', 'email', 'max:254'],
            'address' => ['required', 'string', 'max:1000'],
            'note' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:10'],
            'items.*.product_name' => ['required', 'string', 'max:160'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
        ]);

        $order = DB::transaction(function () use ($data): Order {
            $order = Order::create([
                'customer_name' => $data['customer_name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'address' => $data['address'],
                'note' => $data['note'] ?? null,
                'status' => 'pending_confirmation',
                'payment_method' => 'cod',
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
