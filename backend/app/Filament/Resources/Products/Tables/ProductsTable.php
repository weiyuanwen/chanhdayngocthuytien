<?php

namespace App\Filament\Resources\Products\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Sản phẩm')->wrap()->limit(72)->searchable(),
                TextColumn::make('slug')
                    ->label('Đường dẫn')->limit(36)->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('category')->label('Danh mục')->formatStateUsing(fn (string $state): string => match ($state) {
                    'seedlings' => 'Cây giống', 'fertilizer' => 'Phân bón', 'supplies' => 'Vật tư', default => $state,
                }),
                TextColumn::make('price')
                    ->label('Giá tham khảo')->numeric(decimalPlaces: 0)->suffix(' ₫')
                    ->sortable(),
                TextColumn::make('compare_price')
                    ->label('Giá niêm yết')->numeric(decimalPlaces: 0)->suffix(' ₫')
                    ->sortable()->toggleable(isToggledHiddenByDefault: true),
                ImageColumn::make('image_url')->label('Ảnh')->square(),
                TextColumn::make('tag')
                    ->label('Nhãn')->searchable()->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_active')
                    ->label('Đang bán')
                    ->boolean(),
                TextColumn::make('sort_order')
                    ->label('Thứ tự')->numeric()->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filtersTriggerAction(fn (\Filament\Actions\Action $action) => $action->button()->label('Lọc'))
            ->filters([
                SelectFilter::make('category')->label('Danh mục')->options([
                    'seedlings' => 'Cây giống', 'fertilizer' => 'Phân bón', 'supplies' => 'Vật tư',
                ]),
                TernaryFilter::make('is_active')->label('Đang bán'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([]);
    }
}
