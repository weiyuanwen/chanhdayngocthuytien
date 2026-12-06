<?php

namespace App\Filament\Resources\Articles\Schemas;

use App\Support\ArticleSeo;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class ArticleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label('Tiêu đề')
                    ->live(debounce: 500)
                    ->required()->maxLength(255),
                TextInput::make('slug')
                    ->label('Đường dẫn')
                    ->live(debounce: 500)
                    ->required()->maxLength(160)->regex('/^[a-z0-9-]+$/D')
                    ->unique(ignoreRecord: true)
                    ->helperText('URL cố định: đổi slug sau xuất bản cần thiết lập redirect.'),
                TextInput::make('category')->label('Chuyên mục'),
                TextInput::make('excerpt')->label('Tóm tắt')->maxLength(500)
                    ->helperText('Dùng làm mô tả tìm kiếm. Nên viết trong 155 ký tự.')
                    ->live(debounce: 500),
                Grid::make(['default' => 1, 'xl' => 3])
                    ->schema([
                        RichEditor::make('body')
                            ->label('Nội dung bài viết')
                            ->helperText('Soạn thảo trực quan. Hình ảnh chọn trong Thư viện ảnh; hệ thống chỉ xuất bản ảnh đã kiểm tra.')
                            ->toolbarButtons(['bold', 'italic', 'underline', 'strike', 'link', 'h2', 'h3', 'bulletList', 'orderedList', 'blockquote', 'undo', 'redo'])
                            ->live(debounce: 800)
                            ->columnSpan(['default' => 1, 'xl' => 2]),
                        Section::make('Kiểm tra SEO')
                            ->description('Điểm tham khảo để rà soát bài trước khi đăng.')
                            ->schema([
                                TextInput::make('focus_keyphrase')
                                    ->label('Cụm từ khóa chính')
                                    ->placeholder('Ví dụ: cách chăm sóc chanh dây')
                                    ->maxLength(160)
                                    ->live(debounce: 500),
                                View::make('filament.articles.seo-preview')
                                    ->viewData(fn (Get $get): array => [
                                        'analysis' => ArticleSeo::analyze(
                                            title: $get->string('title'),
                                            slug: $get->string('slug'),
                                            excerpt: $get->string('excerpt'),
                                            body: $get->string('body'),
                                            keyphrase: $get->string('focus_keyphrase'),
                                            imageUrl: $get->string('image_url'),
                                        ),
                                    ]),
                            ]),
                    ])
                    ->columnSpanFull(),
                TextInput::make('image_url')->label('Ảnh đại diện')
                    ->helperText('Sao chép URL /storage/editorial/... từ Thư viện ảnh hoặc dùng ảnh /images/... có sẵn.')
                    ->maxLength(255)
                    ->live(debounce: 500)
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
