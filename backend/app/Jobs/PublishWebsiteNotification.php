<?php

namespace App\Jobs;

use App\Models\NotificationBridgeSetting;
use App\Models\WebsiteNotification;
use App\Support\NotificationPusher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class PublishWebsiteNotification implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $notificationId) {}

    public function handle(NotificationPusher $pusher): void
    {
        $notification = WebsiteNotification::find($this->notificationId);
        $setting = NotificationBridgeSetting::current();
        if (! $notification || $notification->delivered_at || $notification->cancelled_at || ! $setting->enabled) {
            return;
        }

        $notification->increment('attempts');
        try {
            $pusher->client($setting)->trigger(NotificationPusher::CHANNEL, $notification->event, [
                'notification_id' => $notification->id,
            ]);
            $notification->update(['published_at' => now()]);
        } catch (Throwable $error) {
            Log::warning('Website notification publish failed', ['notification_id' => $notification->id]);
        }
    }
}
