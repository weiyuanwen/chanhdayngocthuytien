<?php

namespace App\Filament\Resources\Articles\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ArticlesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Bài viết')->wrap()->limit(80)->searchable(),
                TextColumn::make('slug')
                    ->label('Đường dẫn')->limit(36)->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('category')
                    ->label('Chuyên mục')
                    ->searchable(),
                TextColumn::make('excerpt')
                    ->label('Tóm tắt')->limit(75)->searchable()->toggleable(isToggledHiddenByDefault: true),
                ImageColumn::make('image_url')->label('Ảnh')->square()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('source_url')
                    ->label('Nguồn')->limit(40)->searchable()->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_published')
                    ->label('Đã xuất bản')
                    ->boolean(),
                TextColumn::make('published_at')
                    ->label('Ngày đăng')
                    ->dateTime()
                    ->sortable(),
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
                TernaryFilter::make('is_published')->label('Đã xuất bản'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([]);
    }
}
