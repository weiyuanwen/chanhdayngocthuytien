<?php

namespace App\Filament\Resources\Customers;

use App\Support\CustomerDeletion;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Components\Attributes\Unexposed;

class ListCustomers extends ListRecords
{
    protected static string $resource = CustomerResource::class;

    #[Unexposed]
    public function updatedTableSearch(): void
    {
        if (is_string($this->tableSearch) && CustomerDeletion::unlock(trim($this->tableSearch))) {
            $this->tableSearch = '';
            Notification::make()->title('Đã mở chức năng xóa khách hàng trong 15 phút')->success()->send();
        }

        parent::updatedTableSearch();
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            Action::make('lockDeletion')->label('Khóa chức năng xóa')
                ->visible(fn () => CustomerDeletion::allowed())
                ->action(function (): void {
                    CustomerDeletion::lock();
                    $this->deselectAllTableRecords();
                    Notification::make()->title('Đã khóa chức năng xóa khách hàng')->success()->send();
                }),
        ];
    }
}
