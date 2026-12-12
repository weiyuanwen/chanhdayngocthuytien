<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Models\Product;
use App\Support\AdminImageUpload;
use App\Support\ProductGallery;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Thông tin bán hàng')->columnSpanFull()->columns(2)->schema([
                TextInput::make('name')->label('Tên giống hoặc sản phẩm')->required()->maxLength(160)->live(onBlur: true)
                    ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                        if (! $get('slug') && filled($state)) {
                            $set('slug', Str::slug($state));
                        }
                    }),
                Select::make('category')->label('Danh mục')->options([
                    'seedlings' => 'Cây giống',
                    'fertilizer' => 'Phân bón',
                    'supplies' => 'Vật tư',
                ])->required()->default('seedlings'),
                TextInput::make('price')->label('Giá dùng khi khách đặt hàng')->required()->integer()->minValue(0)->suffix('₫'),
                TextInput::make('plants_per_box')->label('Số cây mỗi thùng')->integer()->minValue(1)->maxValue(65535),
                Textarea::make('description')->label('Mô tả ngắn trên danh sách')->rows(2)->maxLength(500)->columnSpanFull(),
                Toggle::make('is_active')->label('Hiển thị trên website')->default(true),
            ]),
            Section::make('Mã sản phẩm và thương hiệu')->columnSpanFull()->columns(2)->schema([
                TextInput::make('sku')->label('Mã sản phẩm')->placeholder('Ví dụ: NT-03')
                    ->maxLength(64)->unique(ignoreRecord: true),
                TextInput::make('brand_name')->label('Thương hiệu')->maxLength(120),
                TextInput::make('category_url')->label('Đường dẫn danh mục sản phẩm')->url()->regex('#^https?://#i')->maxLength(500),
                TextInput::make('brand_url')->label('Đường dẫn thương hiệu')->url()->regex('#^https?://#i')->maxLength(500),
            ]),
            Section::make('Chi tiết và hướng dẫn')->columnSpanFull()->schema([
                Textarea::make('editorial_intro')->label('Đoạn giới thiệu trên trang chi tiết')
                    ->rows(5)->maxLength(4000)->columnSpanFull()
                    ->visible(fn (?Product $record): bool => $record?->slug === 'chanh-day-ntt-one'),
                RichEditor::make('details_html')->label('Thông tin chi tiết')->columnSpanFull()
                    ->formatStateUsing(fn (?string $state, ?Product $record) => $state ?: (
                        filled($record?->details) ? '<p>'.nl2br(e($record->details)).'</p>' : null
                    ))
                    ->toolbarButtons([
                        ['undo', 'redo', 'paragraph', 'h2', 'h3', 'h4'],
                        ['bold', 'italic', 'underline', 'strike', 'subscript', 'superscript'],
                        ['textColor', 'highlight', 'alignStart', 'alignCenter', 'alignEnd', 'alignJustify'],
                        ['blockquote', 'bulletList', 'orderedList', 'horizontalRule'],
                        ['link', 'attachFiles', 'table'],
                    ])
                    ->fileAttachmentsDisk('public')->fileAttachmentsDirectory('products/details')
                    ->fileAttachmentsVisibility('public')->fileAttachmentsMaxSize(2048)
                    ->fileAttachmentsAcceptedFileTypes(['image/jpeg', 'image/png', 'image/webp']),
                Textarea::make('growing_notes')->label('Lưu ý cho nhà vườn')->rows(3),
            ]),
            Section::make('Hình ảnh')->columnSpanFull()->columns(2)->schema([
                self::image('cover_path', 'Ảnh sản phẩm', 1024, 1024, '1:1')
                    ->helperText('Ảnh vuông 1.024 × 1.024 điểm ảnh. Đặt cây hoặc quả ở giữa vì thẻ sản phẩm cắt bớt phần trên và dưới.'),
                self::image('social_image_path', 'Ảnh khi chia sẻ đường dẫn', 1200, 630, '1200:630')
                    ->helperText('Ảnh ngang 1.200 × 630 điểm ảnh. Có thể để trống nếu chưa có ảnh riêng.'),
                TextInput::make('image_alt')->label('Mô tả ảnh cho người không nhìn thấy')->maxLength(255)->columnSpanFull(),
            ]),
            Section::make('Bộ ảnh chi tiết')->columnSpanFull()->schema([
                Repeater::make('gallery_images')->label('Ảnh hiển thị theo thứ tự')
                    ->helperText('Có thể đổi ảnh gốc sang ảnh mới hoặc xóa từng dòng ảnh. Thứ tự từ trên xuống là thứ tự hiển thị trên website.')
                    ->grid(['default' => 1, 'lg' => 3])
                    ->defaultItems(0)->maxItems(12)->addActionLabel('Thêm ảnh')
                    ->formatStateUsing(fn (?array $state, ?Product $record) => $state ?? array_map(
                        fn (array $image) => ['source' => 'existing', 'existing' => $image['url'], 'alt' => $image['alt']],
                        ProductGallery::defaults($record),
                    ))
                    ->schema([
                        Select::make('source')->label('Nguồn ảnh')->options(fn (?Product $record) => [
                            'upload' => 'Tải ảnh mới',
                            ...((ProductGallery::defaults($record) !== []) ? ['existing' => 'Ảnh gốc đã phát hành'] : []),
                        ])->required()->default('upload')->live()
                            ->afterStateUpdated(function (Set $set): void {
                                $set('existing', null);
                                $set('path', null);
                            }),
                        Select::make('existing')->label('Ảnh gốc')->options(fn (?Product $record) => collect(ProductGallery::defaults($record))
                            ->mapWithKeys(fn (array $image, int $index) => [$image['url'] => 'Ảnh '.($index + 1).' · '.$image['alt']])->all())
                            ->distinct()->live()->visible(fn (Get $get) => $get('source') === 'existing')->required()
                            ->hintAction(Action::make('previewOriginal')->label('Xem ảnh')
                                ->visible(fn (Get $get, ?Product $record) => in_array($get('existing'), array_column(ProductGallery::defaults($record), 'url'), true))
                                ->url(fn (Get $get) => 'https://chanhdayngocthuytien.vn'.$get('existing'))
                                ->openUrlInNewTab()),
                        AdminImageUpload::configure(
                            FileUpload::make('path')->label('Tải ảnh chi tiết')->disk('public')->directory('products/gallery')
                                ->visibility('public')->preventFilePathTampering()
                                ->getUploadedFileUsing(function (FileUpload $component, string $file, ?Product $record): ?array {
                                    if (! $record || ProductGallery::uploadedPath($record, basename($file)) !== $file) {
                                        return null;
                                    }
                                    $info = $component->getUploadedFile($file, null);
                                    if ($info) {
                                        $info['url'] = route('admin.products.image', [$record, 'gallery', basename($file)], absolute: false);
                                    }

                                    return $info;
                                })
                                ->visible(fn (Get $get) => $get('source') === 'upload')->required(),
                            1600,
                            1600,
                        ),
                        TextInput::make('alt')->label('Mô tả ảnh')->required()->maxLength(255),
                    ]),
            ]),
            Section::make('Nguồn và lựa chọn bổ sung')->columnSpanFull()->columns(2)->collapsible()->collapsed()->schema([
                TextInput::make('slug')->label('Tên trên đường dẫn')->required()->maxLength(160)
                    ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D')->unique(ignoreRecord: true)
                    ->helperText('Ví dụ: chanh-day-ntt-one. Giữ nguyên với sản phẩm đã đăng.'),
                TextInput::make('tag')->label('Nhãn trên thẻ sản phẩm')->maxLength(255),
                TextInput::make('source_url')->label('Đường dẫn bài giới thiệu gốc')->url()->maxLength(255),
                TextInput::make('image_url')->label('Đường dẫn ảnh gốc')->url()->maxLength(255),
                TextInput::make('reference_price')->label('Giá tham khảo ghi trên trang nguồn')->integer()->minValue(0)->suffix('₫'),
                TextInput::make('compare_price')->label('Giá niêm yết')->integer()->minValue(0)->suffix('₫'),
                TextInput::make('sort_order')->label('Thứ tự hiển thị')->required()->integer()->minValue(0)->default(0),
            ]),
        ]);
    }

    private static function image(string $field, string $label, int $width, int $height, string $ratio): FileUpload
    {
        return AdminImageUpload::configure(
            FileUpload::make($field)->label($label)->disk('public')->directory('products/'.$field)
                ->visibility('public')->preventFilePathTampering()
                ->getUploadedFileUsing(function (FileUpload $component, string $file, ?Product $record) use ($field): ?array {
                    if ($record?->{$field} !== $file) {
                        return null;
                    }
                    $info = $component->getUploadedFile($file, null);
                    if ($info) {
                        $info['url'] = route('admin.products.image', [$record, $field, basename($file)], absolute: false);
                    }

                    return $info;
                }),
            $width,
            $height,
            $ratio,
            jpeg: $field === 'social_image_path',
        );
    }
}
