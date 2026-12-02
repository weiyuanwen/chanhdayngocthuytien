<?php

namespace App\Filament\Resources\Orders\Actions;

use App\Filament\Resources\Orders\OrderResource;
use App\Services\OrderCsvImport;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Illuminate\Database\QueryException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;

final class ImportOrdersCsvAction
{
    public static function make(): Action
    {
        return Action::make('importOrdersCsv')
            ->label('Nhập đơn từ CSV hoặc Excel')
            ->icon('heroicon-o-arrow-up-tray')
            ->visible(fn (): bool => OrderResource::canCreate())
            ->modalHeading('Nhập bảng theo dõi đơn hàng')
            ->modalDescription('Chọn CSV UTF-8 hoặc Excel (.xlsx) theo mẫu 17 cột A–Q, từ Ghi chú đến Nguồn. Cột L là Tiền cọc, cột M là Nhà xe. Dòng hợp lệ được lưu, đơn trùng được bỏ qua.')
            ->modalSubmitActionLabel('Nhập đơn hàng')
            ->extraModalFooterActions([
                Action::make('downloadOrderTemplate')
                    ->label('Tải tệp mẫu CSV')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('gray')
                    ->action(function () {
                        abort_unless(OrderResource::canCreate(), 403);

                        return response()->download(
                            resource_path('templates/mau-theo-doi-don-hang.csv'),
                            'mau-theo-doi-don-hang.csv',
                            ['Content-Type' => 'text/csv; charset=UTF-8'],
                        );
                    }),
            ])
            ->schema([
                FileUpload::make('file')
                    ->label('Tệp CSV hoặc Excel')
                    ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
                    ->rules(['extensions:csv,xlsx'])
                    ->maxSize(5120)
                    ->storeFiles(false)
                    ->required(),
            ])
            ->action(function (array $data, Action $action): void {
                abort_unless(OrderResource::canCreate(), 403);

                $file = $data['file'] ?? null;
                abort_unless($file instanceof TemporaryUploadedFile, 422);

                try {
                    $counts = app(OrderCsvImport::class)->run($file);
                } catch (QueryException $exception) {
                    report($exception);
                    Notification::make()->danger()->title('Không nhập được đơn hàng')
                        ->body('Không lưu được dữ liệu. Lần nhập đã được hủy.')->send();
                    $action->halt();

                    return;
                } catch (RuntimeException $exception) {
                    Notification::make()->danger()->title('Không nhập được đơn hàng')
                        ->body($exception->getMessage())->send();
                    $action->halt();

                    return;
                }

                $notification = Notification::make()
                    ->title('Kết quả nhập đơn hàng')
                    ->body(new \Illuminate\Support\HtmlString(view('filament.orders.import-result', $counts)->render()))
                    ->persistent();

                ($counts['failed'] > 0 ? $notification->warning() : $notification->success())->send();
            });
    }
}
