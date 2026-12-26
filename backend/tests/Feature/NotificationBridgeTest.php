<?php

namespace Tests\Feature;

use App\Filament\Pages\ZaloNotifications;
use App\Models\NotificationBridgeSetting;
use App\Models\Product;
use App\Models\User;
use App\Models\WebsiteNotification;
use App\Support\NotificationPusher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Pusher\Pusher;
use Tests\TestCase;

class NotificationBridgeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(str_repeat('k', 32))]);
    }

    private function configureBridge(): void
    {
        NotificationBridgeSetting::current()->update([
            'enabled' => true, 'app_id' => '12345', 'app_key' => 'testkey', 'cluster' => 'ap1',
            'secrets' => ['pusher_secret' => 'secret-test', 'mac_token' => str_repeat('a', 48)],
        ]);
    }

    public function test_website_submissions_create_one_notification_each_and_replays_do_not_duplicate(): void
    {
        Queue::fake();
        $this->configureBridge();
        Product::create(['name' => 'NTT One', 'slug' => 'ntt-one', 'price' => 1000, 'is_active' => true]);
        $order = ['request_id' => 'b6be2d50-b5f3-4bb0-a6e8-8b25050a2e80', 'customer_name' => 'Test',
            'phone' => '0900000000', 'address' => 'Gia Lai',
            'items' => [['product_slug' => 'ntt-one', 'quantity' => 1]]];
        $this->postJson('/api/don-hang', $order)->assertCreated();
        $this->postJson('/api/don-hang', $order)->assertOk();
        $this->postJson('/api/yeu-cau-tu-van', ['customer_name' => 'Test', 'phone' => '0900000000',
            'topic' => 'technical', 'message' => 'Test'])->assertCreated();
        $this->assertDatabaseCount('website_notifications', 2);
        $this->assertDatabaseHas('website_notifications', ['event' => 'website.order.created']);
        $this->assertDatabaseHas('website_notifications', ['event' => 'website.consultation.created']);
    }

    public function test_bridge_requires_token_and_acknowledgement_is_idempotent(): void
    {
        $this->configureBridge();
        $notification = WebsiteNotification::create(['event' => 'website.order.created', 'record_id' => 123]);
        $this->getJson('/api/thong-bao-zalo/cho-gui')->assertUnauthorized();
        $this->withToken('wrong')->getJson('/api/thong-bao-zalo/cho-gui')->assertUnauthorized();
        $this->withToken(str_repeat('a', 48))->getJson('/api/thong-bao-zalo/cho-gui')
            ->assertOk()->assertJsonPath('notifications.0.id', $notification->id);
        $this->postJson("/api/thong-bao-zalo/{$notification->id}/da-gui")->assertOk();
        $this->postJson("/api/thong-bao-zalo/{$notification->id}/da-gui")->assertOk();
        $this->getJson('/api/thong-bao-zalo/cho-gui')->assertOk()->assertJsonCount(0, 'notifications');
    }

    public function test_admin_can_save_secrets_without_exposing_them_on_reload(): void
    {
        $user = User::factory()->create(['email' => 'admin@chanhdayngocthuytien.vn']);
        $user->forceFill(['is_admin' => true])->save();
        $this->actingAs($user);
        Http::fake(['bot-api.zaloplatforms.com/*' => Http::response(['ok' => true])]);
        Livewire::test(ZaloNotifications::class)->fillForm([
            'enabled' => true, 'app_id' => '12345', 'app_key' => 'testkey', 'cluster' => 'ap1',
            'pusher_secret' => 'secret-test', 'mac_token' => str_repeat('a', 48),
            'zalo_bot_token' => '12345:abc-xyz', 'zalo_chat_id' => 'group.1',
        ])->call('save')->assertHasNoFormErrors();
        $setting = NotificationBridgeSetting::current();
        $this->assertSame('secret-test', $setting->secrets['pusher_secret']);
        $this->assertSame('group.1', $setting->secrets['zalo_chat_id']);
        $this->assertStringNotContainsString('secret-test', $setting->getRawOriginal('secrets'));
        Livewire::test(ZaloNotifications::class)->assertSet('data.pusher_secret', null)
            ->assertSet('data.mac_token', null)->assertSet('data.zalo_bot_token', null)
            ->assertSet('data.zalo_chat_id', null);
    }

    public function test_enabling_without_bot_token_is_rejected(): void
    {
        $user = User::factory()->create(['email' => 'admin@chanhdayngocthuytien.vn']);
        $user->forceFill(['is_admin' => true])->save();
        $this->actingAs($user);
        Livewire::test(ZaloNotifications::class)->fillForm(['enabled' => true])
            ->call('save')->assertHasFormErrors(['enabled']);
    }

    public function test_saving_a_bad_bot_token_is_rejected_and_not_persisted(): void
    {
        $user = User::factory()->create(['email' => 'admin@chanhdayngocthuytien.vn']);
        $user->forceFill(['is_admin' => true])->save();
        $this->actingAs($user);
        NotificationBridgeSetting::current()->update([
            'secrets' => ['zalo_bot_token' => 'old-token', 'zalo_chat_id' => 'old-chat'],
        ]);
        Http::fake(['bot-api.zaloplatforms.com/*' => Http::response(['ok' => false, 'error_code' => 401])]);

        Livewire::test(ZaloNotifications::class)->fillForm([
            'zalo_bot_token' => 'typo-token', 'zalo_chat_id' => 'typo-chat',
        ])->call('save')->assertHasFormErrors(['zalo_bot_token']);

        $this->assertSame('old-token', NotificationBridgeSetting::current()->secrets['zalo_bot_token']);
    }

    public function test_mac_can_authorize_only_the_notification_channel(): void
    {
        $this->configureBridge();
        $payload = ['channel_name' => 'private-website-notifications', 'socket_id' => '123.456'];
        $this->postJson('/api/thong-bao-zalo/xac-thuc-kenh', $payload)->assertUnauthorized();
        $this->withToken(str_repeat('a', 48))
            ->postJson('/api/thong-bao-zalo/xac-thuc-kenh', $payload)->assertOk()->assertJsonStructure(['auth']);
        $this->postJson('/api/thong-bao-zalo/xac-thuc-kenh', [...$payload, 'channel_name' => 'private-other'])
            ->assertUnprocessable();
    }

    public function test_disabled_bridge_does_not_create_notifications(): void
    {
        Queue::fake();
        $this->postJson('/api/yeu-cau-tu-van', ['customer_name' => 'Test', 'phone' => '0900000000',
            'topic' => 'technical', 'message' => 'Test'])->assertCreated();
        $this->assertDatabaseCount('website_notifications', 0);
        Queue::assertNothingPushed();
    }

    public function test_admin_can_trigger_a_saved_pusher_connection_test(): void
    {
        $this->configureBridge();
        $user = User::factory()->create(['email' => 'admin@chanhdayngocthuytien.vn']);
        $user->forceFill(['is_admin' => true])->save();
        $this->actingAs($user);
        $client = \Mockery::mock(Pusher::class);
        $client->shouldReceive('trigger')->once()->with(
            NotificationPusher::CHANNEL, 'bridge-test', \Mockery::type('array')
        )->andReturn((object) []);
        $this->mock(NotificationPusher::class, function ($mock) use ($client) {
            $mock->shouldReceive('client')->once()->andReturn($client);
        });
        Livewire::test(ZaloNotifications::class)->call('testPusher')
            ->assertNotified('Pusher đã nhận sự kiện thử');
    }
    public function test_newsletter_creates_one_notification_for_a_new_phone_and_exposes_it_to_mac(): void
    {
        Queue::fake();
        $this->configureBridge();
        $this->postJson('/api/dang-ky-nhan-tin', ['phone' => '+84 900 000 001'])->assertOk();
        $this->postJson('/api/dang-ky-nhan-tin', ['phone' => '0900 000 001'])->assertOk();
        $this->postJson('/api/dang-ky-nhan-tin', ['phone' => '123'])->assertUnprocessable();
        $this->assertDatabaseCount('website_notifications', 1);
        $notification = WebsiteNotification::where('event', 'website.newsletter.created')->firstOrFail();
        $this->withToken(str_repeat('a', 48))->getJson("/api/thong-bao-zalo/{$notification->id}")
            ->assertOk()->assertJsonPath('event', 'website.newsletter.created')
            ->assertJsonPath('record.phone', '0900000001')->assertJsonPath('record.topic', 'newsletter');
    }

    public function test_existing_newsletter_without_notification_can_be_sent_once_after_enabling_bridge(): void
    {
        Queue::fake();
        $this->postJson('/api/dang-ky-nhan-tin', ['phone' => '0900000002'])->assertOk();
        $this->assertDatabaseCount('website_notifications', 0);
        $this->configureBridge();
        $this->postJson('/api/dang-ky-nhan-tin', ['phone' => '+84 900 000 002'])->assertOk();
        $this->postJson('/api/dang-ky-nhan-tin', ['phone' => '0900000002'])->assertOk();
        $this->assertDatabaseCount('website_notifications', 1);
        $this->assertDatabaseHas('website_notifications', ['event' => 'website.newsletter.created']);
    }

    public function test_mac_receives_a_vietnamese_order_status_label(): void
    {
        $this->configureBridge();
        $order = \App\Models\Order::create(['customer_name' => 'Test', 'phone' => '0900000001',
            'address' => 'Gia Lai', 'subtotal' => 1000, 'status' => 'pending_confirmation']);
        $notification = WebsiteNotification::create(['event' => 'website.order.created', 'record_id' => $order->id]);
        $this->withToken(str_repeat('a', 48))->getJson("/api/thong-bao-zalo/{$notification->id}")
            ->assertOk()->assertJsonPath('record.status_label', 'Chờ xác nhận');
    }

}
