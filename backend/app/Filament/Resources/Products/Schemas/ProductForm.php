<?php

namespace App\Filament\Resources\Products\Schemas;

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
                    ->required(),
                TextInput::make('slug')
                    ->label('Đường dẫn')
                    ->required(),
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
                    ->numeric(),
                TextInput::make('compare_price')
                    ->label('Giá niêm yết (₫)')
                    ->numeric(),
                TextInput::make('image_url')->label('Ảnh sản phẩm')->helperText('Ưu tiên đường dẫn nội bộ /images/...')->maxLength(255),
                TextInput::make('tag')->label('Nhãn sản phẩm'),
                Toggle::make('is_active')
                    ->label('Đang hiển thị')
                    ->required(),
                TextInput::make('sort_order')
                    ->label('Thứ tự hiển thị')
                    ->required()
                    ->numeric()
                    ->default(0),
            ]);
    }
}
