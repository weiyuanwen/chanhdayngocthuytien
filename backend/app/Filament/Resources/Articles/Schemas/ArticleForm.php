<?php

namespace App\Filament\Resources\Articles\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Components\Utilities\Get;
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
                    ->label('Tiêu đề')->live(onBlur: true)
                    ->required(),
                TextInput::make('slug')
                    ->label('Đường dẫn')->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D')->unique(ignoreRecord: true)
                    ->required(),
                TextInput::make('category')->label('Chuyên mục'),
                TextInput::make('excerpt')->label('Tóm tắt')->maxLength(500)->live(onBlur: true),
                Textarea::make('body')
                    ->label('Nội dung')
                    ->columnSpanFull(),
                Builder::make('content_blocks')->label('Nội dung bài viết')->columnSpanFull()->blocks([
                    Block::make('text')->label('Văn bản')->schema([
                        MarkdownEditor::make('text')->label('Nội dung')->disableToolbarButtons(['attachFiles'])->required(),
                    ]),
                    Block::make('rich_text')->label('Văn bản có định dạng')->schema([
                        RichEditor::make('html')->label('Nội dung')
                            ->disableToolbarButtons(['attachFiles'])->required(),
                    ]),
                    Block::make('video_link')->label('Liên kết video MP4 hoặc WebM')->schema([
                        TextInput::make('url')->label('Đường dẫn video')->url()->regex('#^https?://#i')->required(),
                    ]),
                    Block::make('image')->label('Ảnh')->schema([
                        FileUpload::make('path')->label('Tải ảnh')->disk('public')->directory('articles/images')
                            ->visibility('public')->preventFilePathTampering()->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif'])->maxSize(5120)->required(),
                        TextInput::make('alt')->label('Mô tả ảnh')->required(),
                    ]),
                    Block::make('video')->label('Video')->schema([
                        FileUpload::make('path')->label('Tải video')->disk('public')->directory('articles/videos')
                            ->visibility('public')->preventFilePathTampering()->acceptedFileTypes(['video/mp4', 'video/webm'])->maxSize(51200)->required(),
                    ]),
                    Block::make('youtube')->label('YouTube')->schema([
                        TextInput::make('url')->label('Liên kết YouTube')->url()->regex('#^https?://(?:(?:www\.|m\.)?youtube\.com|youtu\.be)/#i')->required(),
                    ]),
                    Block::make('social')->label('Mạng xã hội')->schema([
                        TextInput::make('label')->label('Tên liên kết')->required(),
                        TextInput::make('url')->label('Liên kết')->url()->required(),
                    ]),
                ]),
                TextInput::make('image_url')->label('Đường dẫn ảnh bìa')->maxLength(255)
                    ->regex('#^(?:https?://[^\s]+|/images/[a-zA-Z0-9/_-]+\.(?:webp|png|jpe?g))$#i'),
                TextInput::make('source_url')->label('Đường dẫn nguồn')
                    ->url(),
                Toggle::make('is_published')
                    ->label('Đã xuất bản')
                    ->required(),
                DateTimePicker::make('published_at')->label('Thời điểm xuất bản'),
                Section::make('Hiển thị trên tìm kiếm và mạng xã hội')->columnSpanFull()->columns(2)->schema([
                    TextInput::make('seo_title')->label('Tiêu đề kết quả tìm kiếm')->maxLength(120)->live(onBlur: true),
                    Textarea::make('seo_description')->label('Mô tả kết quả tìm kiếm')->maxLength(320)->live(onBlur: true),
                    TextInput::make('social_title')->label('Tiêu đề chia sẻ')->maxLength(120)->live(onBlur: true),
                    Textarea::make('social_description')->label('Mô tả chia sẻ')->maxLength(320)->live(onBlur: true),
                    FileUpload::make('social_image_path')->label('Ảnh chia sẻ')->disk('public')
                        ->directory('articles/social')->visibility('public')->preventFilePathTampering()
                        ->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(5120),
                    TextInput::make('social_image_alt')->label('Mô tả ảnh chia sẻ')->maxLength(255),
                    Toggle::make('allow_indexing')->label('Cho phép lập chỉ mục')->default(true),
                    View::make('filament.articles.metadata-preview')->columnSpanFull()
                        ->viewData(fn (Get $get) => [
                            'searchTitle' => $get('seo_title') ?: $get('title'),
                            'searchDescription' => $get('seo_description') ?: $get('excerpt'),
                            'socialTitle' => $get('social_title') ?: ($get('seo_title') ?: $get('title')),
                            'socialDescription' => $get('social_description') ?: ($get('seo_description') ?: $get('excerpt')),
                        ]),
                ]),
            ]);
    }
}
