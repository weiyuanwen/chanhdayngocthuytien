<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;

class OrderCustomer
{
    private const SPECIAL_TYPES = ['dealer', 'partner'];

    public static function link(array $order, ?string $recordedType = null, bool $forceWebsiteSource = false): array
    {
        $phones = preg_split('/[\r\n\/;,]+/', $order['phone'] ?? '', flags: PREG_SPLIT_NO_EMPTY);
        $phones = array_values(array_unique(array_filter(
            array_map(Customer::normalizePhone(...), $phones),
            fn ($phone) => preg_match('/^\d{9,15}$/D', $phone),
        )));
        if ($phones === [] || $recordedType === Order::WALK_IN) {
            return ['customer_id' => null, 'customer_type' => Order::WALK_IN];
        }

        $requestedType = $order['customer_type'] ?? null;
        $specialType = in_array($requestedType, self::SPECIAL_TYPES, true) ? $requestedType : null;

        $existing = Customer::withTrashed()->whereIn('phone', $phones)->limit(2)->get();
        if ($existing->count() > 1) {
            return ['customer_id' => null, 'customer_type' => $specialType ?? $recordedType];
        }

        $customer = $existing->first() ?? Customer::withTrashed()->firstOrCreate(['phone' => $phones[0]], [
            'name' => $order['customer_name'],
        ]);
        $profileSpecial = in_array($customer->customer_type, self::SPECIAL_TYPES, true) ? $customer->customer_type : null;
        $type = $specialType ?? $profileSpecial ?? $recordedType ?? ($customer->wasRecentlyCreated ? 'new' : 'returning');

        if (! $customer->trashed()) {
            foreach (['address', 'email', 'province_code', 'district_code', 'ward_code', 'acquisition_channel'] as $field) {
                $value = $order[$field === 'acquisition_channel' ? 'channel' : $field] ?? null;
                if (blank($customer->{$field}) && filled($value)
                    && ($field !== 'district_code' || $customer->province_code === ($order['province_code'] ?? null))
                    && ($field !== 'ward_code' || $customer->district_code === ($order['district_code'] ?? null))) {
                    $customer->{$field} = $value;
                }
            }
            if ($forceWebsiteSource) {
                $customer->acquisition_channel = 'website';
            }
            if (blank($customer->customer_type) || $specialType || ($type === 'returning' && $customer->customer_type === 'new')) {
                $customer->customer_type = $type;
            }
            $customer->save();
        }

        return ['customer_id' => $customer->id, 'customer_type' => $type];
    }
}
