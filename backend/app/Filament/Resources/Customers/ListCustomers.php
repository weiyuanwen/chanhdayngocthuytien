<?php

namespace App\Filament\Resources\Customers;

use Filament\Resources\Pages\ListRecords;

class ListCustomers extends ListRecords
{
    protected function getHeaderActions(): array
    {
        return [\Filament\Actions\CreateAction::make()];
    }

    protected static string $resource = CustomerResource::class;
}
