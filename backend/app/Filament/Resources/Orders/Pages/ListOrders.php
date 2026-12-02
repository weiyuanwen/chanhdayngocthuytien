<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\Actions\ImportOrdersCsvAction;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Pages\Concerns\HasOrderImportFeedback;
use Filament\Resources\Pages\ListRecords;

class ListOrders extends ListRecords
{
    use HasOrderImportFeedback;

    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [ImportOrdersCsvAction::make()];
    }
}
