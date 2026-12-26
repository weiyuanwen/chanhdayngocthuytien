<?php

namespace Tests\Unit;

use App\Support\ZaloMessageFormatter;
use Tests\TestCase;

class ZaloMessageFormatterTest extends TestCase
{
    public function test_formats_an_order_with_items(): void
    {
        $text = ZaloMessageFormatter::format('website.order.created', [
            'id' => 5, 'customer_name' => 'Test', 'phone' => '0900000000', 'province' => 'Gia Lai',
            'status_label' => 'Chờ xác nhận', 'subtotal' => 1500.5,
            'items' => [['product_name' => 'NTT One', 'quantity' => 2, 'unit_price' => 1234.567]],
        ]);

        $this->assertStringContainsString('ĐƠN HÀNG MỚI #5', $text);
        $this->assertStringContainsString('📍 Tỉnh: Gia Lai', $text);
        $this->assertStringContainsString('NTT One × 2 — 1.234,57 ₫/thùng', $text);
        $this->assertStringContainsString('Tạm tính: 1.500,5 ₫', $text);
        $this->assertStringContainsString('Trạng thái: Chờ xác nhận', $text);
    }

    public function test_order_without_items_falls_back(): void
    {
        $text = ZaloMessageFormatter::format('website.order.created', [
            'id' => 6, 'customer_name' => 'Test', 'phone' => '0900000000', 'province' => null,
            'status_label' => 'Chưa xác định', 'subtotal' => 0, 'items' => [],
        ]);

        $this->assertStringContainsString('Chưa có chi tiết', $text);
        $this->assertStringNotContainsString('📍 Tỉnh:', $text);
    }

    public function test_formats_a_newsletter_signup(): void
    {
        $text = ZaloMessageFormatter::format('website.newsletter.created', ['id' => 7, 'phone' => '0900000001']);
        $this->assertSame("📩 ĐĂNG KÝ NHẬN TIN MỚI #7\n📞 SĐT: 0900000001\n🌐 Nguồn: Website", $text);
    }

    public function test_consultation_with_blank_message_falls_back(): void
    {
        $text = ZaloMessageFormatter::format('website.consultation.created', [
            'id' => 8, 'customer_name' => 'Test', 'phone' => '0900000002', 'province' => null, 'message' => '   ',
        ]);

        $this->assertStringContainsString('Chưa cung cấp nội dung', $text);
        $this->assertStringContainsString('Khu vực: Chưa cung cấp', $text);
    }
}
