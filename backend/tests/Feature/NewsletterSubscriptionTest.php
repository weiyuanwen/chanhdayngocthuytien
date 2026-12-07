<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewsletterSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_vietnamese_mobile_is_saved_as_a_consultation_request(): void
    {
        $this->postJson('/api/dang-ky-nhan-tin', ['phone' => '0700 000 000'])
            ->assertOk()
            ->assertJsonPath('message', 'Đã lưu số điện thoại đăng ký nhận tin.');

        $this->assertDatabaseHas('consultation_requests', [
            'phone' => '0700000000',
            'topic' => 'newsletter',
            'status' => 'new',
        ]);
        $this->assertDatabaseCount('customers', 0);
    }

    public function test_non_vietnamese_mobile_numbers_are_rejected(): void
    {
        foreach (['02812345678', '1234567890', '0501234567', '0712345678', '0801234567', '0951234567', '090000000'] as $index => $phone) {
            $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.'.($index + 1)])
                ->postJson('/api/dang-ky-nhan-tin', ['phone' => $phone])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('phone');
        }

        $this->assertDatabaseCount('consultation_requests', 0);
        $this->assertDatabaseCount('customers', 0);
    }

    public function test_local_and_international_formats_share_one_newsletter_request(): void
    {
        $this->postJson('/api/dang-ky-nhan-tin', ['phone' => '+84 900 000 001'])
            ->assertOk();

        $this->postJson('/api/dang-ky-nhan-tin', ['phone' => '0900 000 001'])->assertOk();

        $this->assertDatabaseHas('consultation_requests', ['phone' => '0900000001', 'topic' => 'newsletter']);
        $this->assertDatabaseCount('consultation_requests', 1);
        $this->assertDatabaseCount('customers', 0);
    }
}
