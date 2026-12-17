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
        $secret = trim($setting->secrets['pusher_secret'] ?? '');
        if (blank($setting->app_id) || blank($setting->app_key) || blank($setting->cluster) || blank($secret)) {
            throw new RuntimeException('Chưa lưu đủ thông tin Pusher.');
        }

        return new Pusher(trim($setting->app_key), $secret, trim($setting->app_id), [
            'cluster' => trim($setting->cluster),
            'useTLS' => true,
            'timeout' => 10,
        ]);
    }
}
