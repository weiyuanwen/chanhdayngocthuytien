<?php

namespace App\Filament\Resources\Customers;

use Filament\Resources\Pages\EditRecord;
use Filament\Actions\DeleteAction;

class EditCustomer extends EditRecord
{
    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function getFooterWidgets(): array
    {
        return [CustomerOrders::class];
    }

    public function getFooterWidgetsColumns(): int
    {
        return 1;
    }

    protected static string $resource = CustomerResource::class;
}
