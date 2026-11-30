<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_submit_a_cod_request_and_server_sets_product_price(): void
    {
        Product::create([
            'name' => 'Chanh dây NTT One',
            'slug' => 'chanh-day-ntt-one',
            'price' => 2250000,
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/orders', [
            'customer_name' => 'Nguyễn An',
            'phone' => '0987358181',
            'address' => 'Chư Sê, Gia Lai',
            'items' => [[
                'product_name' => 'Chanh dây NTT One',
                'quantity' => 2,
                'unit_price' => 1,
            ]],
        ]);

        $response->assertCreated()
            ->assertJsonPath('status', 'pending_confirmation')
            ->assertJsonPath('payment_method', 'cod');

        $this->assertDatabaseHas('orders', [
            'customer_name' => 'Nguyễn An',
            'status' => 'pending_confirmation',
            'payment_method' => 'cod',
            'subtotal' => 4500000,
        ]);
        $this->assertDatabaseHas('order_items', [
            'product_name' => 'Chanh dây NTT One',
            'unit_price' => 2250000,
            'quantity' => 2,
        ]);
    }

    public function test_address_only_order_skips_address_lookup(): void
    {
        Product::create(['name' => 'Chanh dây NTT One', 'slug' => 'chanh-day-ntt-one', 'price' => 2250000]);
        $this->mock(\App\Services\OrderAddresses::class)->shouldNotReceive('splitStructuredAddress');

        $address = '10 Nguyễn Huệ, Quận 1, TP. Hồ Chí Minh';
        $this->postJson('/api/orders', [
            'customer_name' => 'Nguyễn An',
            'phone' => '0987358181',
            'address' => $address,
            'address_only' => true,
            'items' => [['product_name' => 'Chanh dây NTT One', 'quantity' => 1]],
        ])->assertCreated();

        $this->assertDatabaseHas('orders', [
            'address' => $address,
            'province_code' => null,
            'district_code' => null,
            'ward_code' => null,
        ]);
    }

    public function test_order_requires_valid_customer_and_active_catalog_product(): void
    {
        $response = $this->postJson('/api/orders', [
            'customer_name' => 'A',
            'phone' => '123',
            'address' => '',
            'items' => [['product_name' => 'Không tồn tại', 'quantity' => 1]],
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['phone', 'address']);
        $this->assertDatabaseCount('orders', 0);
    }
}
