<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\Actions\ImportOrdersCsvAction;
use App\Filament\Resources\Orders\Actions\QuickOrderAction;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Pages\Concerns\HasOrderImportFeedback;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListOrders extends ListRecords
{
    use HasOrderImportFeedback;

    protected static string $resource = OrderResource::class;

    protected static ?string $title = 'Đơn hàng';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Tạo đơn hàng'),
            QuickOrderAction::make(),
            ImportOrdersCsvAction::make(),
        ];
    }
}
