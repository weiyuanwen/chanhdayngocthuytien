<?php

namespace App\Filament\Resources\Articles\Schemas;

use Filament\Actions\Action;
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
                    ->unique(ignoreRecord: true)
                    ->helperText('URL cố định: đổi slug sau xuất bản cần thiết lập redirect.'),
                TextInput::make('category')->label('Chuyên mục'),
                TextInput::make('excerpt')->label('Tóm tắt')->maxLength(500),
                RichEditor::make('body')
                    ->label('Nội dung bài viết')
                    ->helperText('Soạn thảo trực quan. Hình ảnh chọn trong Thư viện ảnh; hệ thống chỉ xuất bản ảnh đã kiểm tra.')
                    ->toolbarButtons(['bold', 'italic', 'underline', 'strike', 'link', 'h2', 'h3', 'bulletList', 'orderedList', 'blockquote', 'undo', 'redo'])
                    ->columnSpanFull(),
                TextInput::make('image_url')->label('Ảnh đại diện')
                    ->helperText('Sao chép URL /storage/editorial/... từ Thư viện ảnh hoặc dùng ảnh /images/... có sẵn.')
                    ->maxLength(255)
                    ->suffixAction(Action::make('openMedia')->label('Thư viện ảnh')
                        ->icon('heroicon-o-photo')->url(route('filament.admin.resources.media-assets.index'))->openUrlInNewTab()),
                TextInput::make('source_url')->label('URL nguồn')
                    ->url(),
                Toggle::make('is_published')
                    ->label('Đã xuất bản')
                    ->required(),
                DateTimePicker::make('published_at')->label('Thời điểm xuất bản'),
            ]);
    }
}
