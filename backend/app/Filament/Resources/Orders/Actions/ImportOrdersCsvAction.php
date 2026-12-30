<?php

namespace App\Filament\Resources\Orders\Actions;

use App\Filament\Resources\Orders\OrderResource;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

final class ImportOrdersCsvAction
{
    public static function make(): Action
    {
        return Action::make('importOrdersCsv')
            ->label('Nhập đơn từ CSV hoặc Excel')
            ->icon('heroicon-o-arrow-up-tray')
            ->extraAttributes(['class' => 'ntt-hide-on-mobile'])
            ->visible(fn (): bool => OrderResource::canCreate())
            ->modalHeading('Nhập bảng theo dõi đơn hàng')
            ->modalDescription('Data mới: CSV UTF-8 hoặc Excel (.xlsx) theo mẫu 17 cột A–Q, từ Ghi chú đến Nguồn. Data cũ: tệp tổng hợp khách hàng lịch sử (8 cột: STT, Ngày, Tên khách, Địa chỉ, SĐT, Số lượng, Loại giống, Nhà xe), không cần giá/trạng thái. Dòng hợp lệ được lưu, đơn trùng được bỏ qua.')
            ->modalSubmitActionLabel('Nhập đơn hàng')
            ->mountUsing(function (Schema $schema, $livewire): void {
                $livewire->orderImportError = null;
                $livewire->orderImportResult = null;
                $livewire->orderImportRunning = false;
                $livewire->orderImportPath = null;
                $schema->fill();
            })
            ->modalContent(fn ($livewire, Action $action) => view('filament.orders.import-feedback', [
                'error' => $livewire->orderImportError,
                'result' => $livewire->orderImportResult,
                'running' => $livewire->orderImportRunning,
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
                Radio::make('format')
                    ->label('Định dạng tệp')
                    ->options(['new' => 'Data mới (mẫu 17 cột)', 'old' => 'Data cũ (tổng hợp khách hàng lịch sử)'])
                    ->default('new')
                    ->inline()
                    ->required(),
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

                $extension = $file->getClientOriginalExtension() ?: 'tmp';
                $storedPath = $file->storeAs('order-imports', Str::uuid().'.'.$extension, 'local');

                $livewire->orderImportPath = Storage::disk('local')->path($storedPath);
                $livewire->orderImportFormat = ($data['format'] ?? 'new') === 'old' ? 'old' : 'new';
                $livewire->orderImportOffset = 0;
                $livewire->orderImportRunning = true;
                $livewire->dispatch('order-import-started');

                $action->halt();
            });
    }
}
