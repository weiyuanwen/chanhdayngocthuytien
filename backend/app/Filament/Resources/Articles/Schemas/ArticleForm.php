<?php

namespace App\Filament\Resources\Articles\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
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
                    ->required()->maxLength(255),
                TextInput::make('slug')
                    ->label('Đường dẫn')
                    ->required()->maxLength(160)->regex('/^[a-z0-9-]+$/D')
                    ->unique(ignoreRecord:true)
                    ->helperText('URL cố định: đổi slug sau xuất bản cần thiết lập redirect.'),
                TextInput::make('category')->label('Chuyên mục'),
                TextInput::make('excerpt')->label('Tóm tắt')->maxLength(500),
                RichEditor::make('body')
                    ->label('Nội dung bài viết')
                    ->helperText('Soạn thảo trực quan. Khi xuất bản hệ thống kiểm tra và làm sạch HTML.')
                    ->columnSpanFull(),
                TextInput::make('image_url')->label('Ảnh đại diện')->helperText('Đường dẫn ảnh public /images/...; kiểm tra trong bước phát hành.')->maxLength(255),
                TextInput::make('source_url')->label('URL nguồn')
                    ->url(),
                Toggle::make('is_published')
                    ->label('Đã xuất bản')
                    ->required(),
                DateTimePicker::make('published_at')->label('Thời điểm xuất bản'),
            ]);
    }
}
