<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\Actions\ImportOrdersCsvAction;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Pages\Concerns\HasOrderImportFeedback;
use App\Services\OrderAddresses;
use App\Services\OrderCustomer;
use App\Support\OrderWorkflow;
use Filament\Resources\Pages\CreateRecord;

class CreateOrder extends CreateRecord
{
    use HasOrderImportFeedback;

    protected static string $resource = OrderResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    protected function getHeaderActions(): array
    {
        return [ImportOrdersCsvAction::make()];
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['status'] = OrderWorkflow::fromDeliverySelection('pending_confirmation', $data['delivery_status'] ?? 'pending_confirmation');
        unset($data['delivery_status']);
        $data = app(OrderAddresses::class)->normalizeForSave($data);
        $data = array_replace($data, OrderCustomer::link($data));
        $data['payment_method'] ??= 'cash';

        return $data;
    }
}
