<?php

namespace App\Filament\Pages;

use App\Models\NotificationBridgeSetting;
use App\Models\WebsiteNotification;
use App\Support\AdminPermission;
use App\Support\NotificationPusher;
use App\Support\PusherFailure;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ZaloNotifications extends Page
{
    protected static ?string $slug = 'thong-bao-zalo';

    protected static ?string $navigationLabel = 'Thông báo Zalo';

    protected static ?string $title = 'Thông báo Zalo';

    protected static string|\UnitEnum|null $navigationGroup = 'Cài đặt chung';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.zalo-notifications';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return AdminPermission::allows(auth()->user(), 'website-settings');
    }

    public function mount(): void
    {
        $setting = NotificationBridgeSetting::current();
        $this->form->fill($setting->only(['enabled', 'app_id', 'app_key', 'cluster']));
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Toggle::make('enabled')->label('Bật thông báo từ website')
                ->helperText('Báo đơn hàng, yêu cầu tư vấn và đăng ký nhận tin mới qua Pusher.'),
            TextInput::make('app_id')->label('Pusher App ID')->maxLength(100),
            TextInput::make('app_key')->label('Pusher App Key')->maxLength(100),
            TextInput::make('cluster')->label('Pusher Cluster')->placeholder('ap1')
                ->regex('/^[a-z0-9-]+$/D')->maxLength(32),
            TextInput::make('pusher_secret')->label('Pusher App Secret')->password()->autocomplete('new-password')
                ->maxLength(255)->helperText(fn () => $this->secretStatus('pusher_secret')),
            TextInput::make('mac_token')->label('Khóa kết nối máy Mac')->password()->autocomplete('new-password')
                ->minLength(32)->maxLength(255)->helperText(fn () => $this->secretStatus('mac_token').' Sao chép khóa mới trước khi lưu.')
                ->revealable(),
            TextInput::make('zalo_bot_token')->label('Bot Token Zalo')->password()->autocomplete('new-password')
                ->maxLength(255)->revealable()->helperText(fn () => $this->secretStatus('zalo_bot_token')),
            TextInput::make('zalo_chat_id')->label('Chat ID nhóm Zalo')->maxLength(255)
                ->helperText(fn () => $this->secretStatus('zalo_chat_id').' Lấy bằng getUpdates sau khi có người nhắc @bot trong nhóm.'),
            Actions::make([
                Action::make('generateMacToken')->label('Tạo khóa cho Mac')->action(function (): void {
                    $this->data['mac_token'] = Str::random(48);
                    Notification::make()->title('Đã tạo khóa. Lưu và giữ một bản an toàn để cấu hình Mac.')->success()->send();
                }),
                Action::make('testPusher')->label('Gửi thử qua Pusher đã lưu')->action(fn () => $this->testPusher()),
                Action::make('testZaloBot')->label('Gửi thử qua Bot Zalo')->action(fn () => $this->testZaloBot()),
            ]),
        ]);
    }

    private function secretStatus(string $key): string
    {
        return filled(NotificationBridgeSetting::current()->secrets[$key] ?? null)
            ? 'Đã lưu. Để trống để giữ khóa hiện tại.'
            : 'Chưa lưu khóa.';
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $setting = NotificationBridgeSetting::current();
        $secrets = $setting->secrets ?? [];
        $zaloChanged = filled($data['zalo_bot_token'] ?? null) || filled($data['zalo_chat_id'] ?? null);
        foreach (['pusher_secret', 'mac_token', 'zalo_bot_token', 'zalo_chat_id'] as $key) {
            if (filled($data[$key] ?? null)) {
                $secrets[$key] = $data[$key];
            }
            unset($data[$key]);
        }
        if (! empty($data['enabled']) && (blank($secrets['zalo_bot_token'] ?? null) || blank($secrets['zalo_chat_id'] ?? null))) {
            throw ValidationException::withMessages([
                'data.enabled' => 'Cần Bot Token và Chat ID nhóm Zalo để bật thông báo.',
            ]);
        }
        if ($zaloChanged) {
            $setting->secrets = $secrets;
            try {
                $sent = app(\App\Support\ZaloBotClient::class)
                    ->send('Đã lưu cấu hình Bot Zalo mới.', $setting);
            } catch (\Throwable $error) {
                throw ValidationException::withMessages([
                    'data.zalo_bot_token' => 'Không kiểm tra được Bot Token/Chat ID vừa nhập, chưa lưu: '.$error->getMessage(),
                ]);
            }
            if (! $sent) {
                throw ValidationException::withMessages([
                    'data.zalo_bot_token' => 'Bot Zalo từ chối Bot Token/Chat ID vừa nhập, chưa lưu. Kiểm tra lại.',
                ]);
            }
        }
        foreach (['app_id', 'app_key', 'cluster'] as $key) {
            if (isset($data[$key])) {
                $data[$key] = trim($data[$key]);
            }
        }
        $secrets['pusher_secret'] = isset($secrets['pusher_secret']) ? trim($secrets['pusher_secret']) : null;
        $setting->fill($data);
        $setting->secrets = $secrets;
        $setting->save();
        $this->form->fill($setting->only(['enabled', 'app_id', 'app_key', 'cluster']));
        Notification::make()->title('Đã lưu cấu hình thông báo')->success()->send();
    }

    public function testPusher(): void
    {
        try {
            app(NotificationPusher::class)->client()->trigger(NotificationPusher::CHANNEL, 'bridge-test', [
                'message' => 'Kiểm tra kết nối từ backend', 'time' => now()->toIso8601String(),
            ]);
        } catch (\Throwable $error) {
            Log::warning('Pusher connection test failed', PusherFailure::safeContext($error));
            Notification::make()->title('Không gửi được sự kiện thử')
                ->body(PusherFailure::description($error))->danger()->send();

            return;
        }
        Notification::make()->title('Pusher đã nhận sự kiện thử')
            ->body('Kiểm tra Debug Console của Pusher. Kết quả này chưa xác nhận Mac hoặc Zalo đã nhận.')->success()->send();
    }

    public function testZaloBot(): void
    {
        try {
            $sent = app(\App\Support\ZaloBotClient::class)->send('Tin thử kết nối từ website');
        } catch (\Throwable $error) {
            Notification::make()->title('Không gửi được tin thử')->body($error->getMessage())->danger()->send();

            return;
        }
        if (! $sent) {
            Notification::make()->title('Bot Zalo từ chối gửi tin thử')->danger()->send();

            return;
        }
        Notification::make()->title('Đã gửi tin thử vào nhóm Zalo')->success()->send();
    }

    public function getPendingCountProperty(): int
    {
        return WebsiteNotification::whereNull('delivered_at')->whereNull('cancelled_at')->count();
    }
    public function getNewsletterStatusProperty(): array
    {
        $query = WebsiteNotification::where('event', 'website.newsletter.created');
        $latest = (clone $query)->latest('id')->first();

        return [
            'total' => (clone $query)->count(),
            'pending' => (clone $query)->whereNull('delivered_at')->whereNull('cancelled_at')->count(),
            'latest' => $latest ? [
                'id' => $latest->id,
                'created_at' => $latest->created_at?->format('d/m/Y H:i'),
                'status' => $latest->cancelled_at ? 'Đã hủy' : ($latest->delivered_at ? 'Bot đã gửi' : 'Chờ gửi'),
            ] : null,
        ];
    }

}
