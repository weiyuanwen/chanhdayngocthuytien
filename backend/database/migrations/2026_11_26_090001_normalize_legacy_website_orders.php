<?php

use App\Services\OrderAddresses;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $addresses = app(OrderAddresses::class);
        DB::table('orders')->where('channel', 'website')->whereNull('deleted_at')->chunkById(200, function ($orders) use ($addresses): void {
            foreach ($orders as $order) {
                $updates = [];
                if (! $order->province_code && ! $order->district_code && ! $order->ward_code) {
                    $address = $addresses->splitStructuredAddress($order->address);
                    if ($address) {
                        $updates = $address;
                        if ($order->customer_id) {
                            DB::table('customers')->where('id', $order->customer_id)->whereNull('deleted_at')
                                ->whereNull('province_code')->where('address', $order->address)->update($address);
                        }
                    }
                }

                if (! $order->customer_type && $order->customer_id) {
                    $customer = DB::table('customers')->find($order->customer_id);
                    if ($customer && in_array($customer->customer_type, ['dealer', 'partner'], true)) {
                        $updates['customer_type'] = $customer->customer_type;
                    } elseif ($customer) {
                        $priorOrder = DB::table('orders')->where('customer_id', $order->customer_id)
                            ->where('id', '<', $order->id)->exists();
                        $updates['customer_type'] = $priorOrder || $customer->created_at < $order->created_at ? 'returning' : 'new';
                        DB::table('customers')->where('id', $customer->id)->whereNull('deleted_at')
                            ->whereNull('customer_type')->update(['customer_type' => $updates['customer_type']]);
                    }
                }

                if ($updates) {
                    DB::table('orders')->where('id', $order->id)->update($updates);
                }
            }
        });
    }

    public function down(): void
    {
        // Keep normalized addresses and customer groups, which staff may have edited.
    }
};
