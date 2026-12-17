<?php

namespace App\Console\Commands;

use App\Jobs\PublishWebsiteNotification;
use App\Models\NotificationBridgeSetting;
use App\Models\WebsiteNotification;
use Illuminate\Console\Command;

class RetryWebsiteNotifications extends Command
{
    protected $signature = 'notifications:retry-website';

    protected $description = 'Gửi lại tín hiệu cho thông báo website chưa được Mac xác nhận';

    public function handle(): int
    {
        if (! NotificationBridgeSetting::current()->enabled) {
            return self::SUCCESS;
        }

        WebsiteNotification::whereNull('delivered_at')->whereNull('cancelled_at')
            ->where(fn ($query) => $query->whereNull('published_at')->orWhere('published_at', '<', now()->subMinutes(5)))
            ->orderBy('id')->limit(100)->pluck('id')
            ->each(fn ($id) => PublishWebsiteNotification::dispatch($id));

        return self::SUCCESS;
    }
}
