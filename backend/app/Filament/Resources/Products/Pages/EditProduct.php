<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Support\ProductEditorial;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('editEditorial')
                ->label('Biên tập trang sản phẩm')
                ->icon('heroicon-o-document-text')
                ->url(fn () => route('filament.admin.resources.storefront-entries.edit', ['record' => ProductEditorial::ensure($this->record)->id])),
            Action::make('releaseInstructions')
                ->label('Cách đưa sản phẩm lên website')
                ->icon('heroicon-o-information-circle')
                ->modalHeading('Quy trình xuất bản có kiểm duyệt')
                ->modalDescription('1. Lưu sản phẩm và biên tập trang chi tiết. 2. Bật xuất bản. 3. Xuất bản nháp bằng lệnh release, kiểm tra nội dung, media và URL. 4. Chỉ áp dụng snapshot đã được duyệt và build Next.js. Thao tác lưu trong Admin không tự deploy website.')
                ->modalSubmitAction(false),
        ];
    }
}
