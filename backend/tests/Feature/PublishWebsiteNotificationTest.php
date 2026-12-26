<?php

namespace Tests\Feature;

use App\Jobs\PublishWebsiteNotification;
use App\Models\ConsultationRequest;
use App\Models\NotificationBridgeSetting;
use App\Models\WebsiteNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PublishWebsiteNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(str_repeat('k', 32))]);
    }

    private function enableWithBotConfig(): void
    {
        NotificationBridgeSetting::current()->update([
            'enabled' => true,
            'secrets' => ['zalo_bot_token' => '12345:abc-xyz', 'zalo_chat_id' => 'group.1'],
        ]);
    }

    public function test_marks_delivered_when_zalo_confirms(): void
    {
        $this->enableWithBotConfig();
        Http::fake(['bot-api.zaloplatforms.com/*' => Http::response(['ok' => true], 200)]);
        $request = ConsultationRequest::create(['customer_name' => 'Test', 'phone' => '0900000003',
            'province' => 'Gia Lai', 'topic' => 'technical', 'message' => 'Xin chào']);
        $notification = WebsiteNotification::create(['event' => 'website.consultation.created', 'record_id' => $request->id]);

        (new PublishWebsiteNotification($notification->id))->handle(app(\App\Support\ZaloBotClient::class));

        $this->assertNotNull($notification->fresh()->delivered_at);
        Http::assertSent(fn ($req) => str_contains($req->url(), '12345:abc-xyz')
            && $req['chat_id'] === 'group.1' && str_contains($req['text'], 'Xin chào'));
    }

    public function test_leaves_pending_when_bot_token_is_not_configured(): void
    {
        NotificationBridgeSetting::current()->update(['enabled' => true, 'secrets' => []]);
        $request = ConsultationRequest::create(['customer_name' => 'Test', 'phone' => '0900000004',
            'province' => 'Gia Lai', 'topic' => 'technical', 'message' => 'Xin chào']);
        $notification = WebsiteNotification::create(['event' => 'website.consultation.created', 'record_id' => $request->id]);

        (new PublishWebsiteNotification($notification->id))->handle(app(\App\Support\ZaloBotClient::class));

        $this->assertNull($notification->fresh()->delivered_at);
        $this->assertSame(1, $notification->fresh()->attempts);
    }

    public function test_leaves_pending_when_zalo_rejects(): void
    {
        $this->enableWithBotConfig();
        Http::fake(['bot-api.zaloplatforms.com/*' => Http::response(['ok' => false], 200)]);
        $request = ConsultationRequest::create(['customer_name' => 'Test', 'phone' => '0900000005',
            'province' => 'Gia Lai', 'topic' => 'technical', 'message' => 'Xin chào']);
        $notification = WebsiteNotification::create(['event' => 'website.consultation.created', 'record_id' => $request->id]);

        (new PublishWebsiteNotification($notification->id))->handle(app(\App\Support\ZaloBotClient::class));

        $this->assertNull($notification->fresh()->delivered_at);
    }

    public function test_records_an_attempt_timestamp_so_retries_are_spaced_out(): void
    {
        $this->enableWithBotConfig();
        Http::fake(['bot-api.zaloplatforms.com/*' => Http::response(['ok' => false], 200)]);
        $request = ConsultationRequest::create(['customer_name' => 'Test', 'phone' => '0900000006',
            'province' => 'Gia Lai', 'topic' => 'technical', 'message' => 'Xin chào']);
        $notification = WebsiteNotification::create(['event' => 'website.consultation.created', 'record_id' => $request->id]);

        (new PublishWebsiteNotification($notification->id))->handle(app(\App\Support\ZaloBotClient::class));

        $this->assertNotNull($notification->fresh()->published_at);
    }
}
