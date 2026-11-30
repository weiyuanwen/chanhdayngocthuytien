<?php

namespace App\Filament\Resources\Products\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Sản phẩm')
                    ->searchable(),
                TextColumn::make('slug')
                    ->label('Đường dẫn')
                    ->searchable(),
                TextColumn::make('category')->label('Danh mục')->formatStateUsing(fn (string $state): string => match ($state) {
                    'seedlings' => 'Cây giống', 'fertilizer' => 'Phân bón', 'supplies' => 'Vật tư', default => $state,
                }),
                TextColumn::make('price')
                    ->label('Giá nhận đơn')->numeric(decimalPlaces: 0)->suffix(' ₫')
                    ->sortable(),
                TextColumn::make('compare_price')
                    ->label('Giá niêm yết')->numeric(decimalPlaces: 0)->suffix(' ₫')
                    ->sortable(),
                ImageColumn::make('cover')->label('Ảnh')->square()
                    ->state(fn ($record) => $record->cover_path ? asset('storage/'.$record->cover_path) : $record->image_url),
                TextColumn::make('tag')
                    ->label('Nhãn')
                    ->searchable(),
                IconColumn::make('is_active')
                    ->label('Đang bán')
                    ->boolean(),
                TextColumn::make('sort_order')
                    ->label('Thứ tự')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Ngày tạo')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Lần cập nhật cuối')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
