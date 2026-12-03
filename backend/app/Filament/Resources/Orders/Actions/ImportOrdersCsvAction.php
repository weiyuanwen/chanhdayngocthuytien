<?php

namespace App\Filament\Resources\Orders\Actions;

use App\Filament\Resources\Orders\OrderResource;
use App\Services\OrderCsvImport;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Schemas\Schema;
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
            ->mountUsing(function (Schema $schema, $livewire): void {
                $livewire->orderImportError = null;
                $livewire->orderImportResult = null;
                $schema->fill();
            })
            ->modalContent(fn ($livewire, Action $action) => view('filament.orders.import-feedback', [
                'error' => $livewire->orderImportError,
                'result' => $livewire->orderImportResult,
                'download' => $action->getModalAction('downloadOrderTemplate'),
            ]))
            ->registerModalActions([
                Action::make('downloadOrderTemplate')
                    ->label('Tải tệp mẫu Excel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('gray')
                    ->action(function () {
                        abort_unless(OrderResource::canCreate(), 403);

                        return response()->download(
                            resource_path('templates/mau-theo-doi-don-hang.xlsx'),
                            'mau-theo-doi-don-hang.xlsx',
                            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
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
            ->action(function (array $data, Action $action, $livewire): void {
                abort_unless(OrderResource::canCreate(), 403);
                $livewire->orderImportError = null;
                $livewire->orderImportResult = null;

                $file = $data['file'] ?? null;
                abort_unless($file instanceof TemporaryUploadedFile, 422);

                try {
                    $livewire->orderImportResult = app(OrderCsvImport::class)->run($file);
                } catch (QueryException $exception) {
                    report($exception);
                    $livewire->orderImportError = 'Không lưu được dữ liệu. Lần nhập đã được hủy.';
                } catch (RuntimeException $exception) {
                    $livewire->orderImportError = $exception->getMessage();
                }

                $action->halt();
            });
    }
}
