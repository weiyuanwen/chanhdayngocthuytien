<?php

namespace App\Support;

use App\Models\NotificationBridgeSetting;
use Pusher\Pusher;
use RuntimeException;

class NotificationPusher
{
    public const CHANNEL = 'private-website-notifications';

    public function client(?NotificationBridgeSetting $setting = null): Pusher
    {
        $setting ??= NotificationBridgeSetting::current();
        $secret = $setting->secrets['pusher_secret'] ?? null;
        if (blank($setting->app_id) || blank($setting->app_key) || blank($setting->cluster) || blank($secret)) {
            throw new RuntimeException('Chưa lưu đủ thông tin Pusher.');
        }

        return new Pusher($setting->app_key, $secret, $setting->app_id, [
            'cluster' => $setting->cluster,
            'useTLS' => true,
            'timeout' => 10,
        ]);
    }
}
