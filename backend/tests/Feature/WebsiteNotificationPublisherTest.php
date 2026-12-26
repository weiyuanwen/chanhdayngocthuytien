<?php

namespace Tests\Feature;

use App\Models\ConsultationRequest;
use App\Models\NotificationBridgeSetting;
use App\Models\WebsiteNotification;
use App\Support\WebsiteNotificationPublisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WebsiteNotificationPublisherTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(str_repeat('k', 32))]);
        // Production uses the database queue connection with no worker/cron; dispatchSync
        // must still deliver immediately, so force this even though phpunit.xml defaults to sync.
        config(['queue.default' => 'database']);
    }

    public function test_record_sends_immediately_without_a_queue_worker(): void
    {
        NotificationBridgeSetting::current()->update([
            'enabled' => true,
            'secrets' => ['zalo_bot_token' => '12345:abc-xyz', 'zalo_chat_id' => 'group.1'],
        ]);
        Http::fake(['bot-api.zaloplatforms.com/*' => Http::response(['ok' => true], 200)]);
        $request = ConsultationRequest::create(['customer_name' => 'Test', 'phone' => '0900000009',
            'province' => 'Gia Lai', 'topic' => 'newsletter', 'message' => 'Xin chào']);

        WebsiteNotificationPublisher::record('website.newsletter.created', $request->id);

        $notification = WebsiteNotification::where('event', 'website.newsletter.created')
            ->where('record_id', $request->id)->firstOrFail();
        $this->assertNotNull($notification->delivered_at);
    }
}
