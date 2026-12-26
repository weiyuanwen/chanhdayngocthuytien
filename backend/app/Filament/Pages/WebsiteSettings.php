<?php

namespace App\Filament\Pages;

use App\Models\WebsiteSetting;
use App\Support\AdminPermission;
use App\Support\R2Media;
use Filament\Actions\Action;
use Filament\Schemas\Components\Actions;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Validation\ValidationException;

class WebsiteSettings extends Page
{
    protected static ?string $slug = 'cai-dat-website';

    public static function canAccess(): bool
    {
        return AdminPermission::allows(auth()->user(), 'website-settings');
    }

    protected static ?string $navigationLabel = 'Cài đặt';

    protected static string|\BackedEnum|null $navigationIcon = \Filament\Support\Icons\Heroicon::OutlinedCog6Tooth;

    protected static string|\UnitEnum|null $navigationGroup = 'Cài đặt chung';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Cài đặt trang web';

    protected string $view = 'filament.pages.website-settings';

    public ?array $data = [];

    public function mount(): void
    {
        $setting = WebsiteSetting::current();
        $this->form->fill(array_replace($setting->publicOptions(), $setting->options ?? []));
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Tabs::make('Cài đặt')->tabs([
                Tab::make('Thông tin chung')->schema([
                    Toggle::make('maintenance')->label('Bật chế độ bảo trì'),
                    Textarea::make('maintenance_message')->label('Thông báo bảo trì')->maxLength(500),
                    Toggle::make('sitemap_enabled')->label('Bật sơ đồ trang web')->default(true)
                        ->helperText('Sơ đồ trang web lấy danh sách bài đã xuất bản và cho phép lập chỉ mục mỗi khi được truy cập.'),
                ]),
                Tab::make('Đơn hàng')->schema([
                    View::make('filament.pages.partials.order-status-manager')->columnSpanFull(),
                ]),
                Tab::make('Google')->schema([
                    TextInput::make('gtm_id')->label('Mã Google Tag Manager')->regex('/^GTM-[A-Z0-9]+$/D')->maxLength(30),
                    TextInput::make('google_tag_id')->label('Mã thẻ Google')->regex('/^(G|GT|AW)-[A-Z0-9]+$/D')->maxLength(30)
                        ->helperText('Khi có ID Tag Manager, website dùng container đó.'),
                    TextInput::make('google_verification')->label('Mã xác minh Google Search Console')->regex('/^[A-Za-z0-9_-]+$/D')->maxLength(255),
                    TextInput::make('ga4_property')->label('Mã tài sản Google Analytics (GA4)')->autocomplete('off')
                        ->extraInputAttributes(['data-1p-ignore' => 'true', 'data-lpignore' => 'true'])
                        ->regex('/^\d+$/D')->maxLength(30),
                    Textarea::make('ga4_json')->label('Nội dung tệp kết nối Google Analytics (JSON)')->maxLength(20000)
                        ->helperText('Để trống để giữ thông tin hiện tại.'),
                    TextInput::make('pagespeed_key')->label('Khóa đo tốc độ trang (PageSpeed)')->password()->autocomplete('new-password')
                        ->extraInputAttributes(['data-1p-ignore' => 'true', 'data-lpignore' => 'true'])->maxLength(255)
                        ->helperText(fn (): string => $this->pageSpeedKeyStatus()),
                    TextInput::make('pagespeed_url')->label('Địa chỉ trang cần đo tốc độ')->url()->maxLength(2048),
                    Toggle::make('clear_google_credentials')->label('Xóa JSON GA4 và khóa PageSpeed đã lưu'),
                ]),
                Tab::make('Cloudflare')->schema([
                    Toggle::make('r2_enabled')->label('Lưu ảnh thư viện lên Cloudflare R2'),
                    TextInput::make('r2_account_id')->label('Mã tài khoản Cloudflare')->regex('/^[a-f0-9]{32}$/D'),
                    TextInput::make('r2_bucket')->label('Tên kho ảnh (bucket)')
                        ->regex('/^[a-z0-9][a-z0-9-]{1,61}[a-z0-9]$/D'),
                    TextInput::make('r2_public_host')->label('Tên miền phân phối ảnh')
                        ->placeholder('media.chanhdayngocthuytien.vn')
                        ->mutateStateForValidationUsing(fn (?string $state): ?string => self::normalizeR2Host($state))
                        ->dehydrateStateUsing(fn (?string $state): ?string => self::normalizeR2Host($state))
                        ->regex('/^(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,63}$/D')->maxLength(253)
                        ->helperText('Nhập tên miền đã kết nối với kho ảnh, không kèm https://.'),
                    TextInput::make('r2_key')->label('Mã khóa truy cập')->password()->autocomplete('new-password')->maxLength(255),
                    TextInput::make('r2_secret')->label('Khóa bí mật')->password()->autocomplete('new-password')->maxLength(255)
                        ->helperText('Nhập cả hai khóa khi cấu hình hoặc đổi khóa. Để trống để giữ khóa đã lưu.'),
                    Actions::make([
                        Action::make('checkR2')->label('Kiểm tra kết nối đã lưu')->action(fn () => $this->checkR2()),
                    ]),
                ]),
                Tab::make('Facebook')->schema([
                    TextInput::make('facebook_pixel_id')->label('Mã theo dõi Facebook (Meta Pixel)')->regex('/^\d+$/D')->maxLength(30),
                    TextInput::make('facebook_verification')->label('Mã xác minh tên miền Facebook')->regex('/^[A-Za-z0-9_-]+$/D')->maxLength(255),
                ]),
            ]),
        ]);
    }

    private function pageSpeedKeyStatus(): string
    {
        try {
            $credentials = WebsiteSetting::current()->credentials ?? [];
        } catch (DecryptException) {
            return 'Không đọc được khóa đã lưu.';
        }

        if (filled($credentials['pagespeed_key'] ?? null)) {
            return 'Đã lưu khóa. Để trống để giữ khóa hiện tại.';
        }

        return filled(config('google_reporting.pagespeed_key'))
            ? 'Đang dùng khóa từ cấu hình máy chủ.'
            : 'Chưa lưu khóa API PageSpeed.';
    }

    private static function normalizeR2Host(?string $host): ?string
    {
        return $host === null ? null : strtolower(\Illuminate\Support\Str::trim($host));
    }

    private function checkR2(): void
    {
        if (! R2Media::canConnect(WebsiteSetting::current())) {
            Notification::make()->title('Không kết nối được Cloudflare R2')
                ->body('Kiểm tra mã tài khoản, tên kho và quyền của cặp khóa đã lưu.')->danger()->send();

            return;
        }

        Notification::make()->title('Đã kết nối được kho ảnh Cloudflare R2')->success()->send();
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $setting = WebsiteSetting::current();
        $key = $data['r2_key'] ?? null;
        $secret = $data['r2_secret'] ?? null;
        unset($data['r2_key'], $data['r2_secret']);

        if (filled($key) !== filled($secret)) {
            throw ValidationException::withMessages(['data.r2_secret' => 'Vui lòng nhập cả hai khóa R2.']);
        }

        if (filled($key)) {
            $candidate = new WebsiteSetting(['options' => [
                'r2_account_id' => $data['r2_account_id'] ?? $setting->options['r2_account_id'] ?? null,
                'r2_bucket' => $data['r2_bucket'] ?? $setting->options['r2_bucket'] ?? null,
            ]]);
            $candidate->r2_credentials = ['key' => $key, 'secret' => $secret];
            if (! R2Media::canConnect($candidate)) {
                throw ValidationException::withMessages([
                    'data.r2_secret' => 'Không kết nối được Cloudflare R2 với khóa vừa nhập, chưa lưu. Kiểm tra lại mã tài khoản, tên kho và cặp khóa.',
                ]);
            }
            $setting->r2_credentials = ['key' => $key, 'secret' => $secret];
        }

        if (! empty($data['r2_enabled']) && (
            blank($data['r2_account_id'] ?? null) || blank($data['r2_bucket'] ?? null)
            || blank($setting->getAttributes()['r2_credentials'] ?? null)
        )) {
            throw ValidationException::withMessages(['data.r2_enabled' => 'Cần nhập mã tài khoản, tên kho và cặp khóa để bật R2.']);
        }

        $clearCredentials = ! empty($data['clear_google_credentials']);
        $updateCredentials = $clearCredentials
            || filled($data['ga4_json'] ?? null)
            || filled($data['pagespeed_key'] ?? null);

        $credentials = [];
        if ($updateCredentials && ! $clearCredentials) {
            try {
                $credentials = $setting->credentials ?? [];
            } catch (DecryptException) {
                Notification::make()
                    ->title('Không đọc được thông tin Google đã lưu')
                    ->body('Khôi phục khóa mã hóa cũ hoặc chọn xóa thông tin Google đã lưu trước khi nhập lại.')
                    ->danger()->send();

                return;
            }
        }

        if (filled($data['ga4_json'] ?? null)) {
            $account = json_decode($data['ga4_json'], true);
            if (! is_array($account) || ($account['type'] ?? null) !== 'service_account'
                || ! filter_var($account['client_email'] ?? null, FILTER_VALIDATE_EMAIL)
                || ! is_string($account['private_key'] ?? null)
                || ! openssl_pkey_get_private($account['private_key'])) {
                throw ValidationException::withMessages(['data.ga4_json' => 'JSON tài khoản dịch vụ không hợp lệ.']);
            }

            $credentials['ga4_account'] = [
                'client_email' => $account['client_email'],
                'private_key' => $account['private_key'],
            ];
        }

        if (filled($data['pagespeed_key'] ?? null)) {
            $credentials['pagespeed_key'] = $data['pagespeed_key'];
        }

        unset($data['ga4_json'], $data['pagespeed_key'], $data['clear_google_credentials']);

        $setting->id = 1;
        $setting->options = $data + array_intersect_key($setting->options ?? [], ['order_status_visibility' => true]);
        if ($clearCredentials && $setting->exists) {
            // Clear the old ciphertext without trying to decrypt it during change detection.
            $setting->credentials = $credentials === [] ? null : $credentials;
            \Illuminate\Support\Facades\DB::transaction(function () use ($setting): void {
                WebsiteSetting::query()->whereKey($setting->getKey())->toBase()->update([
                    'credentials' => $setting->getAttributes()['credentials'],
                    'options' => $setting->getAttributes()['options'],
                    'updated_at' => now(),
                    'r2_credentials' => $setting->getAttributes()['r2_credentials'] ?? null,
                ]);
                $actor = auth()->user();
                if ($actor instanceof \App\Models\User) {
                    \App\Support\AdminAudit::write(
                        $actor,
                        'updated',
                        $setting,
                        ['options' => $setting->getRawOriginal('options')],
                        ['options' => $setting->options, 'credentials' => '[Đã thay đổi]'],
                    );
                }
            });
        } else {
            if ($updateCredentials) {
                $setting->credentials = $credentials;
            }
            $setting->save();
        }
        $this->form->fill($data);
        Notification::make()->title('Đã lưu cài đặt')->success()->send();
    }
}
