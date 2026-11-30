<?php

namespace App\Filament\Resources\Articles\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ArticlesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Bài viết')
                    ->searchable(),
                TextColumn::make('slug')
                    ->label('Đường dẫn')
                    ->searchable(),
                TextColumn::make('category')
                    ->label('Chuyên mục')
                    ->searchable(),
                TextColumn::make('excerpt')
                    ->label('Tóm tắt')
                    ->searchable(),
                TextColumn::make('image_url')->label('Ảnh'),
                TextColumn::make('source_url')
                    ->label('Nguồn')
                    ->searchable(),
                IconColumn::make('is_published')
                    ->label('Đã xuất bản')
                    ->boolean(),
                TextColumn::make('published_at')
                    ->label('Ngày đăng')
                    ->dateTime()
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
