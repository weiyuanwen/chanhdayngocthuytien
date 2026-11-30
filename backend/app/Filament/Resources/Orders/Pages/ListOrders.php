<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Pages\OrderReports;
use App\Filament\Resources\Orders\OrderResource;
use App\Services\OrderCsvImport;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('reports')->label('Xem báo cáo')->url(fn () => OrderReports::getUrl())->color('gray'),
            Action::make('importOrders')->label('Nhập CSV')->color('gray')
                ->modalHeading('Nhập bảng theo dõi đơn hàng')
                ->modalDescription('Chọn tệp UTF-8 có đúng 17 cột theo mẫu. Các dòng đã nhập sẽ được bỏ qua.')
                ->modalSubmitActionLabel('Nhập đơn hàng')
                ->schema([
                    FileUpload::make('file')->label('Tệp CSV')->required()->storeFiles(false)->maxSize(2048)
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel']),
                ])
                ->action(function (array $data): void {
                    try {
                        $file = $data['file'];
                        if (! $file instanceof TemporaryUploadedFile) {
                            throw new RuntimeException('Vui lòng chọn lại tệp CSV.');
                        }
                        $counts = app(OrderCsvImport::class)->run($file->getRealPath());
                    } catch (QueryException) {
                        Notification::make()->title('Không lưu được tệp CSV')
                            ->body('Các dòng trong lần nhập này chưa được lưu. Vui lòng thử lại.')->danger()->send();

                        return;
                    } catch (RuntimeException $error) {
                        throw ValidationException::withMessages([
                            $this->getMountedActionSchema()?->getStatePath().'.file' => $error->getMessage(),
                        ]);
                    }

                    Notification::make()->title("Đã nhập {$counts['created']} đơn")
                        ->body("Bỏ qua {$counts['skipped']} đơn đã nhập.")->success()->send();
                }),
            CreateAction::make()->label('Tạo đơn'),
        ];
    }
}
