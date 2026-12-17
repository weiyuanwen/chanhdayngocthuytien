<?php

namespace App\Filament\Resources\Consultations\Pages;

use App\Filament\Resources\Consultations\ConsultationResource;
use App\Support\ConsultationDeletion;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Components\Attributes\Unexposed;

class ListConsultations extends ListRecords
{
    protected static string $resource = ConsultationResource::class;

    #[Unexposed]
    public function updatedTableSearch(): void
    {
        if (is_string($this->tableSearch) && ConsultationDeletion::unlock(trim($this->tableSearch))) {
            $this->tableSearch = '';
            Notification::make()->title('Đã mở chức năng xóa trong 15 phút')->success()->send();
        }

        parent::updatedTableSearch();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('lockDeletion')->label('Khóa chức năng xóa')
                ->visible(fn () => ConsultationDeletion::allowed())
                ->action(function (): void {
                    ConsultationDeletion::lock();
                    $this->deselectAllTableRecords();
                    Notification::make()->title('Đã khóa chức năng xóa')->success()->send();
                }),
        ];
    }
}
