<?php

namespace App\Jobs;

use App\Models\NotificationBridgeSetting;
use App\Models\WebsiteNotification;
use App\Support\WebsiteNotificationPayload;
use App\Support\ZaloBotClient;
use App\Support\ZaloMessageFormatter;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class PublishWebsiteNotification implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $notificationId) {}

    public function handle(ZaloBotClient $bot): void
    {
        $notification = WebsiteNotification::find($this->notificationId);
        $setting = NotificationBridgeSetting::current();
        if (! $notification || $notification->delivered_at || $notification->cancelled_at || ! $setting->enabled) {
            return;
        }

        $notification->increment('attempts', 1, ['published_at' => now()]);
        $record = WebsiteNotificationPayload::for($notification);
        if (! $record) {
            Log::warning('Website notification record missing', ['notification_id' => $notification->id]);

            return;
        }

        try {
            $text = ZaloMessageFormatter::format($notification->event, $record);
            if ($bot->send($text, $setting)) {
                $notification->update(['delivered_at' => now()]);
            }
        } catch (Throwable $error) {
            Log::warning('Website notification publish failed', ['notification_id' => $notification->id]);
        }
    }
}
