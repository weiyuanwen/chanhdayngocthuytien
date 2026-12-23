<?php

namespace App\Filament\Resources\Customers;

use App\Models\Customer;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCustomer extends EditRecord
{
    protected static string $resource = CustomerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->label('Ẩn khách hàng')
                ->visible(fn (Customer $record) => CustomerResource::canDelete($record))
                ->modalDescription('Hồ sơ sẽ được ẩn khỏi danh sách.')
                ->modalSubmitActionLabel('Ẩn khỏi danh sách')
                ->successNotificationTitle('Đã ẩn khách hàng')
                ->action(function (Customer $record, DeleteAction $action): void {
                    abort_unless(CustomerResource::canDelete($record), 403);
                    if (! $record->delete()) {
                        $action->failure();
                        return;
                    }
                    $action->success();
                })
                ->successRedirectUrl(CustomerResource::getUrl('index')),
        ];
    }

    protected function getFooterWidgets(): array
    {
        return [CustomerOrders::class, CustomerMessengerContacts::class];
    }

    public function getFooterWidgetsColumns(): int
    {
        return 1;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        unset($data['phone']);
        if ($this->record->acquisition_channel === 'website') {
            unset($data['acquisition_channel']);
        }

        return $data;
    }
}
