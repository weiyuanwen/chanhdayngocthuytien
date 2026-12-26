<?php

namespace Tests\Unit;

use App\Models\NotificationBridgeSetting;
use App\Support\ZaloBotClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ZaloBotClientTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(str_repeat('k', 32))]);
    }

    private function settingWithBotConfig(): NotificationBridgeSetting
    {
        $setting = NotificationBridgeSetting::current();
        $setting->secrets = ['zalo_bot_token' => '12345:abc-xyz', 'zalo_chat_id' => 'group.1'];
        $setting->save();

        return $setting;
    }

    public function test_throws_when_bot_token_or_chat_id_missing(): void
    {
        $this->expectException(\RuntimeException::class);
        (new ZaloBotClient())->send('hi', NotificationBridgeSetting::current());
    }

    public function test_returns_true_when_zalo_confirms_ok(): void
    {
        Http::fake(['bot-api.zaloplatforms.com/*' => Http::response(['ok' => true, 'result' => ['message_id' => 'x']], 200)]);
        $this->assertTrue((new ZaloBotClient())->send('hi', $this->settingWithBotConfig()));
    }

    public function test_returns_false_when_zalo_responds_ok_false(): void
    {
        Http::fake(['bot-api.zaloplatforms.com/*' => Http::response(['ok' => false, 'description' => 'bad chat_id'], 200)]);
        $this->assertFalse((new ZaloBotClient())->send('hi', $this->settingWithBotConfig()));
    }

    public function test_returns_false_on_http_error_status(): void
    {
        Http::fake(['bot-api.zaloplatforms.com/*' => Http::response(['ok' => false], 500)]);
        $this->assertFalse((new ZaloBotClient())->send('hi', $this->settingWithBotConfig()));
    }
}
