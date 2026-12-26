<?php

namespace App\Support;

use App\Models\NotificationBridgeSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class ZaloBotClient
{
    public function send(string $text, ?NotificationBridgeSetting $setting = null): bool
    {
        $setting ??= NotificationBridgeSetting::current();
        $token = trim($setting->secrets['zalo_bot_token'] ?? '');
        $chatId = trim($setting->secrets['zalo_chat_id'] ?? '');
        if ($token === '' || $chatId === '') {
            throw new RuntimeException('Chưa lưu đủ Bot Token và Chat ID Zalo.');
        }

        try {
            $response = Http::timeout(10)->asJson()
                ->post("https://bot-api.zaloplatforms.com/bot{$token}/sendMessage", [
                    'chat_id' => $chatId, 'text' => $text,
                ]);
        } catch (\Throwable $error) {
            Log::warning('Zalo bot send failed', ['error' => $error->getMessage()]);

            return false;
        }
        if (! $response->successful() || $response->json('ok') !== true) {
            Log::warning('Zalo bot send rejected', ['status' => $response->status()]);

            return false;
        }

        return true;
    }
}
