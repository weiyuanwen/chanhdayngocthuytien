<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NotificationBridgeSetting;
use App\Models\WebsiteNotification;
use App\Support\NotificationPusher;
use App\Support\WebsiteNotificationPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationBridgeController extends Controller
{
    private function authorizeMac(Request $request): void
    {
        $token = NotificationBridgeSetting::current()->secrets['mac_token'] ?? null;
        abort_unless(is_string($token) && $token !== '' && hash_equals($token, $request->bearerToken() ?? ''), 401);
    }

    public function authorizeChannel(Request $request, NotificationPusher $pusher): JsonResponse
    {
        $this->authorizeMac($request);
        $data = $request->validate([
            'channel_name' => ['required', 'in:'.NotificationPusher::CHANNEL],
            'socket_id' => ['required', 'regex:/^[0-9]+\.[0-9]+$/D'],
        ]);

        return response()->json(json_decode($pusher->client()->authorizeChannel($data['channel_name'], $data['socket_id']), true))
            ->header('Cache-Control', 'no-store');
    }

    public function pending(Request $request): JsonResponse
    {
        $this->authorizeMac($request);

        if (! NotificationBridgeSetting::current()->enabled) {
            return response()->json(['notifications' => []])->header('Cache-Control', 'no-store');
        }

        return response()->json(['notifications' => WebsiteNotification::whereNull('delivered_at')->whereNull('cancelled_at')
            ->orderBy('id')->limit(100)->get(['id', 'event', 'record_id', 'created_at'])])
            ->header('Cache-Control', 'no-store');
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $this->authorizeMac($request);
        $notification = WebsiteNotification::findOrFail($id);
        abort_if($notification->cancelled_at !== null, 410);
        $fields = WebsiteNotificationPayload::for($notification);
        abort_if(! $fields, 404);

        return response()->json(['id' => $notification->id, 'event' => $notification->event, 'record' => $fields])
            ->header('Cache-Control', 'no-store');
    }

    public function acknowledge(Request $request, int $id): JsonResponse
    {
        $this->authorizeMac($request);
        $notification = WebsiteNotification::findOrFail($id);
        WebsiteNotification::whereKey($notification->id)->whereNull('delivered_at')->update(['delivered_at' => now()]);

        return response()->json(['ok' => true])->header('Cache-Control', 'no-store');
    }
}
