<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use Filament\Resources\Pages\EditRecord;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (in_array($data['status'] ?? '', ['confirmed','preparing','shipping','completed'], true) && !$this->record->confirmed_at && empty($data['confirmed_at'])) {
            $data['confirmed_at'] = now();
        }
        return $data;
    }
}
