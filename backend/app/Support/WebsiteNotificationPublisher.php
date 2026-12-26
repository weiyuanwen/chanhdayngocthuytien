<?php

namespace App\Support;

use App\Jobs\PublishWebsiteNotification;
use App\Models\NotificationBridgeSetting;
use App\Models\WebsiteNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class WebsiteNotificationPublisher
{
    // Call inside the transaction that creates the website record.
    public static function record(string $event, int $recordId): void
    {
        if (! NotificationBridgeSetting::current()->enabled) {
            return;
        }

        $notification = WebsiteNotification::firstOrCreate(['event' => $event, 'record_id' => $recordId]);
        if (! $notification->wasRecentlyCreated) {
            return;
        }

        DB::afterCommit(function () use ($notification): void {
            try {
                PublishWebsiteNotification::dispatchSync($notification->id);
            } catch (Throwable $error) {
                Log::warning('Website notification queue unavailable', ['notification_id' => $notification->id]);
            }
        });
    }
}
