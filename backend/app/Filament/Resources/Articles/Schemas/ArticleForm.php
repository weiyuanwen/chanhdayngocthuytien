<?php

namespace App\Filament\Resources\Articles\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ArticleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('Tiêu đề')
                    ->required(),
                TextInput::make('slug')
                    ->label('Đường dẫn')
                    ->required(),
                TextInput::make('category')->label('Chuyên mục'),
                TextInput::make('excerpt')->label('Tóm tắt'),
                Textarea::make('body')
                    ->label('Nội dung')
                    ->columnSpanFull(),
                TextInput::make('image_url')->label('Ảnh nội bộ')->helperText('Đường dẫn /images/... của storefront.')->maxLength(255),
                TextInput::make('source_url')->label('URL nguồn')
                    ->url(),
                Toggle::make('is_published')
                    ->label('Đã xuất bản')
                    ->required(),
                DateTimePicker::make('published_at')->label('Thời điểm xuất bản'),
            ]);
    }
}
