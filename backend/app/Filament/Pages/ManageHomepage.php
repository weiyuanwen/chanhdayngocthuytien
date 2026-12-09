<?php

namespace App\Filament\Pages;

use App\Models\HomepageContent;
use App\Support\AdminPermission;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ManageHomepage extends Page
{
    protected static ?string $slug = 'quan-ly-trang-chu';

    public static function canAccess(): bool
    {
        return AdminPermission::allows(auth()->user(), 'homepage');
    }

    protected static ?string $navigationLabel = 'Nội dung website';

    protected static string|\BackedEnum|null $navigationIcon = \Filament\Support\Icons\Heroicon::OutlinedRectangleGroup;

    protected static string|\UnitEnum|null $navigationGroup = 'Cài đặt chung';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'Nội dung trang chủ';

    protected string $view = 'filament.pages.manage-homepage';

    public ?array $data = [];

    public function mount(): void
    {
        $content = array_replace(HomepageContent::DEFAULTS, config('navigation'), HomepageContent::find(1)?->draft ?? []);
        $content['video_groups'] = HomepageContent::videoGroups($content);
        $content['static_pages'] ??= config('static_pages.initial');
        $this->form->fill($content);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Tabs::make('Nội dung')->persistTabInQueryString()->tabs([
                Tab::make('Ảnh đầu trang')->columns(2)->schema([
                    TextInput::make('hero_title')->label('Tiêu đề dòng 1')->required()->maxLength(70),
                    TextInput::make('hero_subtitle')->label('Tiêu đề dòng 2')->required()->maxLength(70),
                    Textarea::make('hero_description')->label('Mô tả')->required()->maxLength(350)->columnSpanFull(),
                    TextInput::make('hero_button')->label('Chữ trên nút khám phá')->required()->maxLength(60),
                    FileUpload::make('hero_image')->label('Ảnh banner')->disk('local')->directory('homepage-drafts')
                        ->visibility('private')->preventFilePathTampering()->image()
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(2048)
                        ->imageEditor()->imageEditorAspectRatios(['4:3'])->imageCropAspectRatio('4:3')
                        ->helperText('Ưu tiên ảnh ngang 1.600 × 1.200 px.'),
                ]),
                Tab::make('Vườn ươm')->schema([
                    TextInput::make('journey_title')->label('Tiêu đề')->required()->maxLength(80),
                    Textarea::make('journey_description')->label('Giới thiệu')->required()->maxLength(350),
                ]),
                Tab::make('Video kỹ thuật')->schema([
                    Repeater::make('video_groups')->label('Danh mục video')->defaultItems(0)->maxItems(20)
                        ->collapsed()->deletable(false)->addActionLabel('Thêm danh mục')
                        ->itemLabel(fn (array $state) => $state['title'] ?? null)->schema([
                            Hidden::make('key')->default(fn () => (string) Str::uuid())->required(),
                            TextInput::make('title')->label('Tên danh mục')->required()->maxLength(100)->live(onBlur: true),
                            Toggle::make('visible')->label('Hiển thị danh mục')->default(true),
                            Repeater::make('videos')->label('Video trong danh mục')->defaultItems(0)->maxItems(50)->deletable(false)
                                ->collapsed()->itemLabel(fn (array $state) => $state['title'] ?? null)
                                ->addActionLabel('Thêm video')->columns(2)->schema([
                                    TextInput::make('title')->label('Tiêu đề')->required()->maxLength(220),
                                    TextInput::make('id')->label('Đường dẫn YouTube')
                                        ->placeholder('https://www.youtube.com/watch?v=iKYG2vasDdE')
                                        ->helperText('Dán đường dẫn YouTube để tự điền tiêu đề video.')
                                        ->live(debounce: 500)
                                        ->afterStateUpdated(function (TextInput $component, ?string $state, ?string $old, Get $get, Set $set): void {
                                            $id = self::youtubeId($state);
                                            if ($id === null) {
                                                return;
                                            }

                                            $component->state($id);
                                            if ($id !== self::youtubeId($old) || blank($get('title'))) {
                                                $set('title', self::youtubeTitle($id));
                                            }
                                        })
                                        ->rule(fn () => function (string $attribute, mixed $value, \Closure $fail): void {
                                            if (! self::youtubeId(is_string($value) ? $value : null)) {
                                                $fail('Vui lòng dán đường dẫn YouTube hoặc nhập mã video hợp lệ.');
                                            }
                                        })
                                        ->dehydrateStateUsing(fn (?string $state) => self::youtubeId($state))
                                        ->required(),
                                    Toggle::make('visible')->label('Hiển thị')->default(true),
                                ]),
                        ]),
                ]),
                Tab::make('Trang tĩnh')->schema([
                    Repeater::make('static_pages')->label('Danh sách trang tĩnh')->defaultItems(0)->maxItems(30)
                        ->addActionLabel('Thêm trang tĩnh')->deletable(false)->collapsed()
                        ->itemLabel(fn (array $state) => $state['title'] ?? null)
                        ->extraItemActions([
                            Action::make('previewStaticPage')->label('Xem trước trang này')->icon('heroicon-o-eye')
                                ->tooltip('Xem đúng nội dung đang nhập của trang này')
                                ->modalHeading(fn (array $arguments, Repeater $component): string => 'Xem trước: '.($component->getItemStateSnapshot($arguments['item'])['title'] ?? 'Trang tĩnh'))
                                ->modalContent(fn (array $arguments, Repeater $component) => view('filament.pages.static-page-preview', [
                                    'page' => $component->getItemStateSnapshot($arguments['item']),
                                ]))
                                ->modalSubmitAction(false)->modalCancelActionLabel('Đóng'),
                        ])->columns(2)->schema([
                            TextInput::make('title')->label('Tiêu đề trang')->maxLength(120)->required()->live(onBlur: true)
                                ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                                    if (filled($state) && blank($get('slug'))) {
                                        $set('slug', Str::slug($state));
                                    }
                                }),
                            TextInput::make('slug')->label('Tên trên đường dẫn')->required()->distinct()->maxLength(100)
                                ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D')
                                ->helperText('Giữ nguyên tên đường dẫn của trang đã xuất bản.'),
                            Textarea::make('summary')->label('Mô tả ngắn')->maxLength(320)->columnSpanFull(),
                            RichEditor::make('body')->label('Nội dung trang')->required()->columnSpanFull()
                                ->toolbarButtons([
                                    ['undo', 'redo'],
                                    ['paragraph', 'h2', 'h3', 'h4', 'bold', 'italic', 'underline', 'strike', 'subscript', 'superscript'],
                                    ['textColor', 'highlight', 'alignStart', 'alignCenter', 'alignEnd', 'alignJustify'],
                                    ['blockquote', 'bulletList', 'orderedList', 'code', 'codeBlock', 'horizontalRule'],
                                    ['link', 'attachFiles', 'table'],
                                ])
                                ->fileAttachmentsDisk('public')->fileAttachmentsDirectory('static-pages')
                                ->fileAttachmentsVisibility('public')->fileAttachmentsMaxSize(2048)
                                ->fileAttachmentsAcceptedFileTypes(['image/jpeg', 'image/png', 'image/webp']),
                            TextInput::make('source_url')->label('Đường dẫn nguồn')->url()->regex('#^https?://#i')->maxLength(500),
                            Toggle::make('visible')->label('Hiển thị sau khi xuất bản')->default(true),
                        ]),
                ]),
                Tab::make('Chăm sóc và giao nhận')->columns(2)->schema([
                    TextInput::make('support_title')->label('Tiêu đề mục hỗ trợ')->required()->maxLength(100)->columnSpanFull(),
                    Textarea::make('support_description')->label('Hỗ trợ kỹ thuật')->required()->maxLength(400),
                    Textarea::make('shipping_description')->label('Chính sách giao nhận')->required()->maxLength(400),
                    self::websiteUrl('policy_url', 'Đường dẫn chính sách'),
                    TextInput::make('row_spacing')->label('Khoảng cách hàng mặc định')->numeric()->minValue(0.1)->maxValue(100)->suffix('m')->required(),
                    TextInput::make('plant_spacing')->label('Khoảng cách cây mặc định')->numeric()->minValue(0.1)->maxValue(100)->suffix('m')->required(),
                ]),
                Tab::make('Menu Header và Footer')->schema([
                    self::menuGroups('header_groups', 'Nhóm menu đầu trang', true),
                    self::menuLinks('header_links', 'Liên kết trực tiếp đầu trang'),
                    self::menuGroups('footer_groups', 'Cột liên kết chân trang'),
                    self::menuLinks('footer_links', 'Liên kết chính sách ở chân trang'),
                ]),
                Tab::make('Liên hệ')->columns(2)->schema([
                    TextInput::make('contact_title')->label('Tiêu đề dòng 1')->required()->maxLength(80),
                    TextInput::make('contact_subtitle')->label('Tiêu đề dòng 2')->required()->maxLength(80),
                    TextInput::make('contact_phone')->label('Số điện thoại tư vấn')->tel()->regex('/^\+?\d{9,15}$/D')->required(),
                    TextInput::make('technical_phone')->label('Số điện thoại kỹ thuật')->tel()->regex('/^\+?\d{9,15}$/D')->required(),
                    TextInput::make('contact_address')->label('Địa chỉ')->required()->maxLength(255),
                    TextInput::make('contact_email')->label('Thư điện tử')->email()->required()->maxLength(255),
                    self::websiteUrl('zalo_url', 'Đường dẫn Zalo'),
                    self::websiteUrl('messenger_url', 'Đường dẫn Messenger'),
                    self::websiteUrl('tiktok_url', 'Đường dẫn TikTok'),
                    self::websiteUrl('facebook_url', 'Đường dẫn Facebook'),
                ]),
            ])->columnSpanFull(),
        ]);
    }

    private static function menuLinks(string $key, string $label): Repeater
    {
        return Repeater::make($key)->label($label)->defaultItems(0)->maxItems(24)
            ->deletable(false)->collapsible()->collapsed()->itemLabel(fn (array $state) => $state['label'] ?? null)
            ->addActionLabel('Thêm liên kết')->columns(2)->schema([
                TextInput::make('label')->label('Tên hiển thị')->required()->maxLength(80)->live(onBlur: true),
                TextInput::make('href')->label('Đường dẫn')->required()->maxLength(500)
                    ->helperText('Ví dụ /bai-viet, #products hoặc https://...')
                    ->regex('~^(?!.*[\s\x00-\x1f\x5c])(?:/(?!/).*|#[a-z0-9].*|https?://[^/]+.*|tel:\+?[0-9]+|mailto:[^@]+@[^@]+)$~iD'),
                Toggle::make('visible')->label('Hiển thị')->default(true),
            ]);
    }

    private static function menuGroups(string $key, string $label, bool $header = false): Repeater
    {
        $fields = [
            TextInput::make('label')->label('Tên nhóm')->required()->maxLength(80)->live(onBlur: true),
            Toggle::make('visible')->label('Hiển thị nhóm')->default(true),
            self::menuLinks('links', 'Liên kết chính'),
        ];
        if ($header) {
            $fields[] = self::menuLinks('extra', 'Thông tin hữu ích');
        }

        return Repeater::make($key)->label($label)->defaultItems(0)->maxItems(10)
            ->deletable(false)->collapsible()->collapsed()->itemLabel(fn (array $state) => $state['label'] ?? null)
            ->addActionLabel('Thêm nhóm')->schema($fields);
    }

    private static function youtubeId(?string $value): ?string
    {
        $value = trim($value ?? '');
        if (preg_match('/^[A-Za-z0-9_-]{11}$/D', $value)) {
            return $value;
        }

        $url = parse_url($value);
        if (! is_array($url) || ! in_array(strtolower($url['scheme'] ?? ''), ['http', 'https'], true)) {
            return null;
        }

        $host = strtolower($url['host'] ?? '');
        $path = $url['path'] ?? '';
        $id = null;
        if ($host === 'youtu.be') {
            $id = trim($path, '/');
        } elseif (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com'], true)) {
            if ($path === '/watch') {
                parse_str($url['query'] ?? '', $query);
                $id = $query['v'] ?? null;
            } elseif (preg_match('#^/(?:shorts|embed|live)/([^/]+)/?$#D', $path, $matches)) {
                $id = $matches[1];
            }
        }

        return is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/D', $id) ? $id : null;
    }

    private static function youtubeTitle(string $id): ?string
    {
        return Cache::remember('homepage:youtube-title:'.$id, now()->addHours(12), function () use ($id): ?string {
            try {
                $response = Http::acceptJson()->connectTimeout(2)->timeout(4)
                    ->get('https://www.youtube.com/oembed', [
                        'url' => 'https://www.youtube.com/watch?v='.$id,
                        'format' => 'json',
                    ]);
            } catch (ConnectionException) {
                return null;
            }

            $title = $response->successful() ? $response->json('title') : null;

            return is_string($title) && trim($title) !== '' ? Str::limit(trim($title), 220, '') : null;
        });
    }

    private static function websiteUrl(string $key, string $label): TextInput
    {
        return TextInput::make($key)->label($label)->url()->regex('#^https?://#i')->required()->maxLength(500);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')->label('Xem trước trang chủ')->color('gray')
                ->modalHeading('Xem trước nội dung trang chủ')
                ->modalContent(fn () => view('filament.pages.homepage-preview', ['preview' => $this->data]))
                ->modalSubmitAction(false)->modalCancelActionLabel('Đóng'),
            Action::make('publish')->label('Xuất bản')->requiresConfirmation()
                ->modalDescription('Các thay đổi đang mở sẽ hiển thị trên website.')
                ->action(fn () => $this->save(true)),
        ];
    }

    public function save(bool $publish = false): void
    {
        $data = $this->form->getState();
        $record = HomepageContent::find(1) ?? new HomepageContent;
        $record->id = 1;
        $record->draft = $data;
        if ($publish) {
            $published = $data;
            if (filled($data['hero_image'] ?? null) && $data['hero_image'] === ($record->getOriginal('draft')['hero_image'] ?? null)
                && filled($record->published['hero_image'] ?? null)
                && ($record->published['hero_media_source'] ?? null) === $data['hero_image']) {
                $published['hero_image'] = $record->published['hero_image'];
                $published['hero_media_source'] = $data['hero_image'];
            } elseif (filled($data['hero_image'] ?? null)) {
                $extension = pathinfo($data['hero_image'], PATHINFO_EXTENSION);
                $destination = 'homepage/'.Str::uuid().'.'.$extension;
                $stream = Storage::disk('local')->readStream($data['hero_image']);
                try {
                    if (! is_resource($stream) || ! Storage::disk('public')->put($destination, $stream)) {
                        Notification::make()->title('Không xuất bản được ảnh banner')->danger()->send();

                        return;
                    }
                } finally {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }
                $published['hero_image'] = $destination;
                $published['hero_media_source'] = $data['hero_image'];
            }
            $record->published = $published;
            $record->published_at = now();
        }

        $record->save();
        Notification::make()->title($publish ? 'Đã xuất bản trang chủ' : 'Đã lưu bản nháp')->success()->send();
    }
}
