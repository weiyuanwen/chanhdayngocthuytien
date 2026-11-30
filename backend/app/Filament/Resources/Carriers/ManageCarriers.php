<?php

namespace App\Filament\Resources\Carriers;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageCarriers extends ManageRecords
{
    protected static string $resource = CarrierResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Thêm nhà xe')];
    }
}
