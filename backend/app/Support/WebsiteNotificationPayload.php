<?php

namespace App\Support;

use App\Models\ConsultationRequest;
use App\Models\Order;
use App\Models\WebsiteNotification;
use App\Services\OrderAddresses;

class WebsiteNotificationPayload
{
    public static function for(WebsiteNotification $notification): ?array
    {
        $record = match ($notification->event) {
            'website.order.created' => Order::with('items')->find($notification->record_id),
            'website.consultation.created', 'website.newsletter.created' => ConsultationRequest::find($notification->record_id),
            default => null,
        };
        if (! $record) {
            return null;
        }
        $fields = $record instanceof Order
            ? $record->only(['id', 'customer_name', 'phone', 'address', 'subtotal', 'status'])
            : $record->only(['id', 'customer_name', 'phone', 'province', 'topic', 'message']);
        if ($record instanceof Order) {
            $label = OrderStatuses::label((string) $record->status);
            $fields['status_label'] = $label === $record->status && str_contains($label, '_') ? 'Chưa xác định' : $label;
            $fields['province'] = $record->province_code
                ? (OrderAddresses::options('province')[$record->province_code] ?? null)
                : null;
            $fields['items'] = $record->items->map->only(['product_name', 'quantity', 'unit_price'])->all();
        }

        return $fields;
    }
}
