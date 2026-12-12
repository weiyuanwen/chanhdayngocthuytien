<?php

namespace App\Filament\Resources\Articles\Schemas;

use App\Filament\Resources\ArticleCategories\ArticleCategoryResource;
use App\Filament\Resources\MediaAssets\MediaAssetResource;
use App\Models\Article;
use App\Models\MediaAsset;
use App\Models\WebsiteSetting;
use App\Support\AdminImageUpload;
use App\Support\ArticleImages;
use App\Support\ArticleSeo;
use App\Support\MediaLibrary;
use App\Support\R2Media;
use Filament\Actions\Action;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder as Query;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ArticleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Tabs::make('Soạn bài')->tabs([
                self::writingTab(),
                self::coverTab(),
                self::reviewTab(),
                self::publishingTab(),
            ]),
        ]);
    }

    private static function writingTab(): Tab
    {
        return Tab::make('Viết bài')
            ->columns(['md' => 2])
            ->schema([
                TextInput::make('title')
                    ->label('Tiêu đề')
                    ->placeholder('Ví dụ: Cách chăm sóc chanh dây sau khi trồng')
                    ->columnSpanFull()
                    ->required()
                    ->live(debounce: 500)
                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state, ?string $old, string $operation): void {
                        $slug = $get->string('slug');
                        if ($operation === 'create' && ($slug === '' || $slug === Str::slug((string) $old))) {
                            $set('slug', Str::slug((string) $state));
                        }
                    }),
                Textarea::make('excerpt')
                    ->label('Tóm tắt')
                    ->helperText('Viết 1–2 câu ngắn cho người đọc biết bài nói về điều gì.')
                    ->rows(2)->maxLength(500)->live(debounce: 500)
                    ->columnSpanFull(),
                Select::make('categories')
                    ->label('Chuyên mục')
                    ->multiple()
                    ->relationship(
                        titleAttribute: 'name',
                        modifyQueryUsing: fn (Query $query) => $query->where('is_active', true)->orderBy('sort_order')->orderBy('name'),
                    )
                    ->searchable()
                    ->preload()
                    ->hintAction(Action::make('manageCategories')
                        ->label('Quản lý chuyên mục')
                        ->url(fn (): string => ArticleCategoryResource::getUrl('index'))
                        ->openUrlInNewTab())
                    ->helperText('Có thể chọn nhiều chuyên mục. Thêm hoặc sửa danh sách tại Bài viết → Chuyên mục.'),
                Builder::make('content_blocks')
                    ->label('Nội dung bài viết')
                    ->addActionLabel('Thêm đoạn văn, ảnh hoặc video')
                    ->helperText('Toàn bộ nội dung bài cũ được đưa vào khối “Văn bản có ảnh”. Mở khối để xem và sửa; bài mới cũng viết nội dung tại đây.')
                    ->columnSpanFull()
                    ->blocks([
                        Block::make('text')->label('Đoạn văn')->schema([
                            MarkdownEditor::make('text')->label('Nội dung')->disableToolbarButtons(['attachFiles'])->live(debounce: 800)->required(),
                        ]),
                        Block::make('rich_text')->label('Văn bản có ảnh')->schema([
                            RichEditor::make('html')->label('Nội dung')
                                ->helperText('Dán ảnh từ bộ nhớ tạm hoặc dùng nút chèn ảnh. Hỗ trợ JPG, PNG, WebP và AVIF, tối đa 8 MB mỗi ảnh.')
                                ->fileAttachments(true)
                                ->fileAttachmentsDisk('public')
                                ->fileAttachmentsAcceptedFileTypes(array_keys(MediaLibrary::MIMES))
                                ->fileAttachmentsMaxSize(8192)
                                ->saveUploadedFileAttachmentUsing(
                                    fn (TemporaryUploadedFile $file): string => MediaLibrary::register($file, auth()->id())->path,
                                )
                                ->getFileAttachmentUrlUsing(
                                    fn ($file): ?string => is_string($file)
                                        && preg_match('~^'.MediaLibrary::EDITORIAL_PATH.'$~D', $file)
                                        ? ArticleImages::PREFIX.$file : null,
                                )
                                ->preventFileAttachmentPathTampering(
                                    allowFilePathUsing: fn (string $file): bool => preg_match('~^'.MediaLibrary::EDITORIAL_PATH.'$~D', $file) === 1
                                        && MediaLibrary::findByPublishedPath($file) !== null,
                                )
                                ->live(debounce: 800)->required(),
                        ]),
                        Block::make('image')->label('Ảnh')->schema([
                            AdminImageUpload::configure(
                                FileUpload::make('path')->label('Tải ảnh')->disk('public')->directory('articles/images')
                                    ->visibility('public')->preventFilePathTampering(),
                                1600,
                                1600,
                            )->required()->helperText('Có thể cắt ảnh trước khi lưu. Ảnh sẽ được thu nhỏ và nén tự động.'),
                            TextInput::make('alt')->label('Mô tả ảnh')->required(),
                        ]),
                        Block::make('video')->label('Tải video')->schema([
                            FileUpload::make('path')->label('Tải video')->disk('public')->directory('articles/videos')
                                ->visibility('public')->preventFilePathTampering()->acceptedFileTypes(['video/mp4', 'video/webm'])->maxSize(51200)->required(),
                        ]),
                        Block::make('youtube')->label('Video YouTube')->schema([
                            TextInput::make('url')->label('Đường dẫn YouTube')->url()->regex('#^https?://(?:(?:www\.|m\.)?youtube\.com|youtu\.be)/#i')->required(),
                        ]),
                        Block::make('video_link')->label('Đường dẫn video MP4 hoặc WebM')->schema([
                            TextInput::make('url')->label('Đường dẫn video')->url()->regex('#^https?://#i')->required(),
                        ]),
                        Block::make('social')->label('Liên kết mạng xã hội')->schema([
                            TextInput::make('label')->label('Tên liên kết')->required(),
                            TextInput::make('url')->label('Đường dẫn')->url()->required(),
                        ]),
                    ]),
            ]);
    }

    private static function coverTab(): Tab
    {
        return Tab::make('Ảnh bìa')->schema([
            Select::make('image_url')
                ->label('Ảnh bìa')
                ->placeholder('Tìm hoặc chọn ảnh trong thư viện')
                ->allowHtml()
                ->searchable()
                ->options(fn (): array => self::coverOptions())
                ->getSearchResultsUsing(fn (string $search): array => self::coverOptions($search))
                ->getOptionLabelUsing(function (string $value, ?Article $record): ?string {
                    $asset = self::coverAssetForValue($value);

                    if ($asset && self::coverUrl($asset) === $value) {
                        return self::coverOptionLabel($asset);
                    }

                    return $record?->image_url === $value ? e('Ảnh bìa hiện tại') : null;
                })
                ->createOptionForm(fn (): ?array => MediaAssetResource::canCreate() ? [
                    FileUpload::make('upload')
                        ->label('Tệp ảnh')
                        ->helperText('Dán ảnh từ bộ nhớ tạm hoặc tải ảnh lên. Ảnh sẽ chuyển sang WebP và lưu lên Cloudflare R2.')
                        ->pasteable()
                        ->image()
                        ->panelLayout('compact')
                        ->imagePreviewHeight('120')
                        ->acceptedFileTypes(array_keys(MediaLibrary::MIMES))
                        ->maxSize(8192)
                        ->storeFiles(false)
                        ->required(),
                ] : null)
                ->createOptionModalHeading('Tải ảnh bìa mới')
                ->createOptionAction(fn (Action $action): Action => $action
                    ->button()
                    ->color('primary')
                    ->label('Tải ảnh mới')
                    ->modalWidth('sm')
                    ->modalSubmitActionLabel('Tải lên và chọn'))
                ->createOptionUsing(function (array $data): string {
                    abort_unless(MediaAssetResource::canCreate(), 403);

                    $asset = MediaLibrary::registerWebp($data['upload'], auth()->id(), destination: 'r2');

                    return self::coverUrl($asset) ?? throw ValidationException::withMessages([
                        'data.upload' => 'Ảnh chưa có đường dẫn công khai. Hãy kiểm tra cấu hình kho ảnh.',
                    ]);
                })
                ->noSearchResultsMessage('Không tìm thấy ảnh. Bạn có thể tải ảnh mới ngay tại đây.')
                ->live(),
            View::make('filament.articles.cover-preview')
                ->viewData(fn (Get $get): array => ['path' => $get->string('image_url')]),
        ]);
    }

    private static function availableCoverImages(): Query
    {
        return MediaAsset::query()
            ->whereIn('disk', ['public', 'r2'])
            ->whereIn('mime_type', array_keys(MediaLibrary::MIMES))
            ->whereNull('archived_at');
    }

    private static function coverOptions(string $search = ''): array
    {
        return self::availableCoverImages()
            ->when($search !== '', fn (Query $query) => $query->where(
                fn (Query $matches) => $matches
                    ->where('filename', 'like', '%'.$search.'%')
                    ->orWhere('alt_text', 'like', '%'.$search.'%'),
            ))
            ->latest('id')
            ->limit(100)
            ->get()
            ->mapWithKeys(function (MediaAsset $asset): array {
                $url = self::coverUrl($asset);

                return $url ? [$url => self::coverOptionLabel($asset)] : [];
            })
            ->all();
    }

    private static function coverAssetForValue(string $value): ?MediaAsset
    {
        $path = parse_url($value, PHP_URL_PATH);
        if (! is_string($path)) {
            return null;
        }
        $path = Str::startsWith($path, '/storage/') ? Str::after($path, '/storage/') : ltrim($path, '/');

        return self::availableCoverImages()->where('path', $path)->first();
    }

    private static function coverUrl(MediaAsset $asset): ?string
    {
        if ($asset->disk === 'public') {
            return Storage::disk('public')->exists($asset->path) ? $asset->public_url : null;
        }

        $url = R2Media::publicUrl(WebsiteSetting::current(), $asset->path);

        return $url && filter_var($url, FILTER_VALIDATE_URL) ? $url : null;
    }

    private static function coverOptionLabel(MediaAsset $asset): string
    {
        $preview = route('admin.media.preview', [$asset, 'small']);
        $label = $asset->alt_text ?: $asset->filename;

        return '<span class="flex items-center gap-2"><img src="'.e($preview).'" alt="" class="h-10 w-10 rounded object-cover"><span class="truncate">'.e($label).'</span></span>';
    }

    private static function reviewTab(): Tab
    {
        return Tab::make('Kiểm tra hiển thị trên Google')->schema([
            Section::make('Kiểm tra hiển thị trên Google')
                ->description('Rà soát để người đọc dễ tìm thấy bài trên Google.')
                ->schema([
                    TextInput::make('focus_keyphrase')
                        ->label('Cụm từ khóa chính')
                        ->helperText('Nhập cụm từ mà người đọc có thể gõ khi tìm bài này.')
                        ->placeholder('Ví dụ: cách chăm sóc chanh dây')
                        ->maxLength(160)
                        ->live(debounce: 500),
                    View::make('filament.articles.seo-checks')
                        ->viewData(fn (Get $get, ?Article $record): array => [
                            'analysis' => ArticleSeo::analyze(
                                title: $get->string('seo_title') ?: $get->string('title'),
                                slug: $get->string('slug'),
                                description: $get->string('seo_description') ?: $get->string('excerpt'),
                                body: (string) $record?->body,
                                blocks: $get->array('content_blocks'),
                                keyphrase: $get->string('focus_keyphrase'),
                                imageUrl: $get->string('image_url'),
                            ),
                        ]),
                ]),
            Section::make('Hiển thị khi tìm kiếm')
                ->description('Hệ thống dùng tiêu đề và tóm tắt của bài nếu bạn để trống hai ô này.')
                ->schema([
                    TextInput::make('seo_title')->label('Tiêu đề kết quả tìm kiếm')->maxLength(120)->live(debounce: 500),
                    Textarea::make('seo_description')->label('Mô tả kết quả tìm kiếm')->maxLength(320)->live(debounce: 500),
                    View::make('filament.articles.metadata-preview')
                        ->viewData(fn (Get $get): array => [
                            'heading' => 'Xem trước kết quả tìm kiếm',
                            'title' => $get('seo_title') ?: $get('title'),
                            'description' => $get('seo_description') ?: $get('excerpt'),
                        ]),
                ]),
            Section::make('Tùy chỉnh khi chia sẻ')
                ->description('Chỉ mở khi cần đổi tiêu đề, mô tả hoặc ảnh dùng trên mạng xã hội.')
                ->collapsible()
                ->collapsed()
                ->columns(['md' => 2])
                ->schema([
                    TextInput::make('social_title')->label('Tiêu đề chia sẻ')->maxLength(120)->live(onBlur: true),
                    Textarea::make('social_description')->label('Mô tả chia sẻ')->maxLength(320)->live(onBlur: true),
                    AdminImageUpload::configure(
                        FileUpload::make('social_image_path')->label('Ảnh chia sẻ')->disk('public')
                            ->directory('articles/social')->visibility('public')->preventFilePathTampering()
                            ->getUploadedFileUsing(function (FileUpload $component, string $file, ?Article $record): ?array {
                                if ($record?->social_image_path !== $file
                                    || ! preg_match('~^articles/social/[a-f0-9-]{36}\\.(?:jpg|png|webp)$~D', $file)
                                    || ! $component->getDisk()->exists($file)) {
                                    return null;
                                }

                                $info = $component->getUploadedFile($file, null);
                                if ($info) {
                                    $info['url'] = route('admin.articles.image', [$record, basename($file)], absolute: false);
                                }

                                return $info;
                            }),
                        1200,
                        630,
                        '40:21',
                        jpeg: true,
                    )->helperText('Ảnh ngang 1.200 × 630. Bấm nút sửa ảnh để chọn phần hiển thị khi chia sẻ.'),
                    View::make('filament.articles.social-image-preview')
                        ->viewData(fn (Get $get, ?Article $record): array => [
                            'url' => self::socialImagePreviewUrl($get, $record),
                            'alt' => $get->string('social_image_alt'),
                        ]),
                    TextInput::make('social_image_alt')->label('Mô tả ảnh chia sẻ')->maxLength(255),
                    View::make('filament.articles.metadata-preview')
                        ->columnSpanFull()
                        ->viewData(fn (Get $get): array => [
                            'heading' => 'Xem trước nội dung thẻ chia sẻ',
                            'title' => $get('social_title') ?: ($get('seo_title') ?: $get('title')),
                            'description' => $get('social_description') ?: ($get('seo_description') ?: $get('excerpt')),
                        ]),
                ]),
        ]);
    }

    private static function socialImagePreviewUrl(Get $get, ?Article $record): ?string
    {
        if (! $record) {
            return null;
        }

        $state = $get('social_image_path');
        $paths = is_array($state) ? array_values($state) : [$state];
        $path = collect($paths)->first(fn ($value): bool => is_string($value)
            && preg_match('~^articles/social/[a-f0-9-]{36}\\.(?:jpg|png|webp)$~D', $value) === 1);

        if (! is_string($path) || $record->social_image_path !== $path || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        return route('admin.articles.image', [$record, basename($path)], absolute: false);
    }

    private static function publishingTab(): Tab
    {
        return Tab::make('Đăng bài')->schema([
            Toggle::make('is_published')
                ->label('Đánh dấu đã xuất bản')
                ->helperText('Để lưu bài mới dưới dạng nháp, giữ công tắc này ở trạng thái tắt rồi lưu bài.')
                ->required(),
            DateTimePicker::make('published_at')
                ->label('Ngày giờ đăng')
                ->default(fn (): \Illuminate\Support\Carbon => now())
                ->helperText('Mặc định là ngày giờ hiện tại. Có thể đổi ngày giờ nếu cần hẹn lịch đăng.'),
            TextInput::make('slug')
                ->label('Đường dẫn bài viết')
                ->helperText('Bài mới tự tạo đường dẫn từ tiêu đề. Nếu báo trùng, hãy sửa cho khác rồi lưu.')
                ->live(debounce: 500)->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D')->unique(ignoreRecord: true)
                ->required(),
            TextInput::make('source_url')
                ->label('Đường dẫn nguồn tham khảo')
                ->helperText('Dán đường dẫn nguồn nếu bài có sử dụng tài liệu tham khảo.')
                ->url(),
            Toggle::make('allow_indexing')
                ->label('Cho phép Google tìm thấy bài')
                ->helperText('Giữ bật nếu muốn bài có thể xuất hiện trong kết quả tìm kiếm.')
                ->default(true),
        ]);
    }

}
