<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Services\OrderAddresses;
use App\Services\OrderCustomer;
use App\Support\OrderWorkflow;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['delivery_status'] = OrderWorkflow::deliverySelection($data['status']);

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        unset($data['confirmed_at'], $data['status']);

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data): Model {
            /** @var Order $fresh */
            $fresh = Order::query()->lockForUpdate()->findOrFail($record->getKey());
            $from = $fresh->status;
            $to = OrderWorkflow::fromDeliverySelection($from, $data['delivery_status'] ?? OrderWorkflow::deliverySelection($from));
            unset($data['delivery_status']);
            $data['status'] = $to;
            if ($fresh->submitted_via_order_api) {
                $data['channel'] = 'website';
            }

            $data = app(OrderAddresses::class)->normalizeForSave($data);
            $data = array_replace($data, OrderCustomer::link($data, $fresh->customer_type === Order::WALK_IN ? Order::WALK_IN : null));
            if ($from !== $to && $to === 'completed' && ! $fresh->confirmed_at) {
                $data['confirmed_at'] = now();
            }
            $fresh->update($data);
            if ($from !== $to) {
                $fresh->statusEvents()->create([
                    'previous_status' => $from,
                    'next_status' => $to,
                    'user_id' => auth()->id(),
                ]);
            }

            return $fresh;
        }, 3);
    }
}
