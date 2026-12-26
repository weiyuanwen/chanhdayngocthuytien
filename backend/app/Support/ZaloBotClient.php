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
        if (mb_strlen($text) > 2000) {
            $text = mb_substr($text, 0, 1999).'…';
        }

        try {
            $response = Http::timeout(10)->asJson()
                ->post("https://bot-api.zaloplatforms.com/bot{$token}/sendMessage", [
                    'chat_id' => $chatId, 'text' => $text,
                ]);
        } catch (\Throwable $error) {
            Log::warning('Zalo bot send failed', ['error_class' => $error::class]);

            return false;
        }
        if (! $response->successful() || $response->json('ok') !== true) {
            Log::warning('Zalo bot send rejected', ['status' => $response->status()]);

            return false;
        }

        return true;
    }
}
