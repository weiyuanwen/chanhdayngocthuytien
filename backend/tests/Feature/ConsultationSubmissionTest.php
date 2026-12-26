<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsultationSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_request_is_persisted(): void
    {
        $this->postJson('/api/yeu-cau-tu-van', ['customer_name' => 'Test customer', 'phone' => '0900000000', 'topic' => 'technical', 'message' => 'Testing in isolated database'])->assertCreated()->assertJsonStructure(['request_number']);
        $this->assertDatabaseHas('consultation_requests', ['customer_name' => 'Test customer', 'status' => 'new', 'topic' => 'technical']);
    }

    public function test_invalid_request_is_rejected(): void
    {
        $this->postJson('/api/yeu-cau-tu-van', ['phone' => '123', 'topic' => 'bad'])->assertUnprocessable()->assertJsonValidationErrors(['customer_name', 'phone', 'topic', 'message']);
        $this->assertDatabaseCount('consultation_requests', 0);
    }

    public function test_fake_repeating_digit_phone_is_rejected(): void
    {
        $this->postJson('/api/yeu-cau-tu-van', ['customer_name' => 'Test', 'phone' => '0999999999',
            'topic' => 'technical', 'message' => 'Xin chào'])
            ->assertUnprocessable()->assertJsonValidationErrors(['phone']);
        $this->assertDatabaseCount('consultation_requests', 0);
    }

    public function test_message_with_a_promotional_link_is_rejected(): void
    {
        $this->postJson('/api/yeu-cau-tu-van', ['customer_name' => 'Agent', 'phone' => '0912345678',
            'topic' => 'other', 'message' => 'Trải nghiệm miễn phí tại https://app.gopany.com/r/NGUYEN40'])
            ->assertUnprocessable()->assertJsonValidationErrors(['message']);
        $this->assertDatabaseCount('consultation_requests', 0);
    }

    public function test_seedling_form_saves_the_selected_product_province_and_boxes(): void
    {
        $product = Product::create(['name' => 'NTT One', 'slug' => 'test-ntt-one', 'price' => 2000000]);
        $this->postJson('/api/yeu-cau-tu-van', [
            'customer_name' => 'Khách thử',
            'phone' => '+84912345678',
            'product_id' => $product->id,
            'province' => 'Gia Lai',
            'box_quantity' => 3,
        ])->assertCreated();

        $this->assertDatabaseHas('consultation_requests', [
            'phone' => '+84912345678',
            'product_id' => $product->id,
            'province' => 'Gia Lai',
            'box_quantity' => 3,
            'message' => '',
        ]);
    }
}
