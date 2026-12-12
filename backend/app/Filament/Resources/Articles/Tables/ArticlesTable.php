<?php

namespace App\Filament\Resources\Articles\Tables;

use App\Models\Article;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ArticlesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('created_at')->orderByDesc('id'))
            ->columns([
                TextColumn::make('title')
                    ->label('Bài viết')
                    ->limit(65)->wrap()
                    ->tooltip(fn (Article $record): string => $record->title)
                    ->searchable(),
                TextColumn::make('slug')
                    ->label('Đường dẫn')
                    ->limit(38)->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(),
                TextColumn::make('category_display')
                    ->label('Chuyên mục')
                    ->state(fn (Article $record): string => $record->categories->pluck('name')->join(', ') ?: (string) $record->category)
                    ->searchable(query: fn ($query, string $search) => $query->whereHas('categories', fn ($categories) => $categories->where('name', 'like', '%'.$search.'%'))
                        ->orWhere('category', 'like', '%'.$search.'%'))
                    ->wrap(),
                ImageColumn::make('preview_image')->label('Ảnh')
                    ->state(fn (Article $record): ?string => self::previewUrl($record))
                    ->square()->size(48)
                    ->action(Action::make('previewArticleImage')
                        ->label('Xem ảnh lớn')
                        ->modalHeading('Xem trước ảnh bài viết')
                        ->modalContent(fn (Article $record) => view('filament.articles.image-preview', [
                            'url' => self::previewUrl($record),
                            'alt' => $record->title,
                        ]))
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel('Đóng')),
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

    private static function previewUrl(Article $record): ?string
    {
        $url = trim((string) $record->image_url);
        if (preg_match('~^https?://~i', $url) && filter_var($url, FILTER_VALIDATE_URL)) {
            return $url;
        }

        if (str_starts_with($url, '/storage/')) {
            return asset(ltrim($url, '/'));
        }

        if (str_starts_with($url, '/images/')) {
            return 'https://chanhdayngocthuytien.vn'.$url;
        }

        return $record->social_image_path ? asset('storage/'.$record->social_image_path) : null;
    }
}
