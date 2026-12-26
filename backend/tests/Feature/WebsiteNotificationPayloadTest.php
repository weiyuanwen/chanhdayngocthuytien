<?php

namespace Tests\Feature;

use App\Models\ConsultationRequest;
use App\Models\Order;
use App\Models\Product;
use App\Models\WebsiteNotification;
use App\Support\WebsiteNotificationPayload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebsiteNotificationPayloadTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_null_when_record_is_missing(): void
    {
        $notification = WebsiteNotification::create(['event' => 'website.order.created', 'record_id' => 999999]);
        $this->assertNull(WebsiteNotificationPayload::for($notification));
    }

    public function test_builds_order_fields_with_status_label_and_items(): void
    {
        Product::create(['name' => 'NTT One', 'slug' => 'ntt-one', 'price' => 1000, 'is_active' => true]);
        $order = Order::create(['customer_name' => 'Test', 'phone' => '0900000001',
            'address' => 'Gia Lai', 'subtotal' => 1000, 'status' => 'pending_confirmation']);
        $order->items()->create(['product_name' => 'NTT One', 'quantity' => 1, 'unit_price' => 1000]);
        $notification = WebsiteNotification::create(['event' => 'website.order.created', 'record_id' => $order->id]);

        $fields = WebsiteNotificationPayload::for($notification);

        $this->assertSame('Chờ xác nhận', $fields['status_label']);
        $this->assertSame('NTT One', $fields['items'][0]['product_name']);
    }

    public function test_builds_consultation_fields(): void
    {
        $request = ConsultationRequest::create(['customer_name' => 'Test', 'phone' => '0900000002',
            'province' => 'Gia Lai', 'topic' => 'technical', 'message' => 'Xin chào']);
        $notification = WebsiteNotification::create(['event' => 'website.consultation.created', 'record_id' => $request->id]);

        $fields = WebsiteNotificationPayload::for($notification);

        $this->assertSame('Xin chào', $fields['message']);
        $this->assertSame('Gia Lai', $fields['province']);
    }
}
