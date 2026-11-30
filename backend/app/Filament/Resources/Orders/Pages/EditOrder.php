<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use Filament\Resources\Pages\EditRecord;
use App\Services\OrderCustomer;
use Filament\Actions\DeleteAction;

class EditOrder extends EditRecord
{
    protected ?bool $hasDatabaseTransactions = true;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $samePhone = \App\Models\Customer::normalizePhone($data['phone']) ===
            \App\Models\Customer::normalizePhone($this->record->phone);

        $link = OrderCustomer::link($data, $samePhone ? $this->record->customer_type : null);
        if ($samePhone && $link['customer_id'] === null) {
            $link['customer_id'] = $this->record->customer_id;
        }

        return array_replace($data, $link);
    }

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected static string $resource = OrderResource::class;
}
