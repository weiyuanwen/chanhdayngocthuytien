<?php

namespace App\Filament\Resources\Products\Schemas;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Tên sản phẩm')
                    ->required()->maxLength(255),
                TextInput::make('slug')
                    ->label('Đường dẫn')
                    ->required()->maxLength(160)
                    ->regex('/^[a-z0-9-]+$/D')
                    ->unique(ignoreRecord: true)
                    ->helperText('Dùng chữ thường, số, dấu gạch ngang. Giữ nguyên sau khi công khai URL.'),
                Select::make('category')->label('Danh mục')->options([
                    'seedlings' => 'Cây giống',
                    'fertilizer' => 'Phân bón',
                    'supplies' => 'Vật tư',
                ])->required()->default('seedlings'),
                Textarea::make('description')
                    ->label('Mô tả')
                    ->columnSpanFull(),
                TextInput::make('price')
                    ->label('Giá tham khảo (₫)')
                    ->required()
                    ->integer()->minValue(0),
                TextInput::make('compare_price')
                    ->label('Giá niêm yết (₫)')
                    ->integer()->minValue(0)
                    ->gte('price'),
                TextInput::make('image_url')->label('Ảnh sản phẩm')
                    ->helperText('Chọn ảnh trong Thư viện ảnh rồi sao chép URL; nhận /storage/editorial/... hoặc /images/...')
                    ->maxLength(255)
                    ->regex('~^/(?:images/[a-zA-Z0-9/_-]+\.[a-zA-Z0-9]+|storage/editorial/[a-f0-9]{2}/[a-f0-9]{64}\.(?:jpg|png|webp|avif))$~D')
                    ->suffixAction(Action::make('openMedia')->label('Thư viện ảnh')
                        ->icon('heroicon-o-photo')->url(route('filament.admin.resources.media-assets.index'))->openUrlInNewTab()),
                TextInput::make('tag')->label('Nhãn sản phẩm'),
                Toggle::make('is_active')
                    ->label('Đang hiển thị')
                    ->required(),
                TextInput::make('sort_order')
                    ->label('Thứ tự hiển thị')
                    ->required()
                    ->integer()->minValue(0)
                    ->default(0),
            ]);
    }
}
