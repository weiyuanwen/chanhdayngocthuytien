<?php

namespace App\Filament\Pages;

use App\Models\WebsiteSetting;
use App\Support\AdminPermission;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class GoogleReports extends Page
{
    protected static ?string $slug = 'bao-cao-google';

    public static function canAccess(): bool
    {
        return AdminPermission::allows(auth()->user(), 'google-reports');
    }

    protected static ?string $navigationLabel = 'Báo cáo trang web';

    protected static string|\BackedEnum|null $navigationIcon = \Filament\Support\Icons\Heroicon::OutlinedChartBar;

    protected static ?string $title = 'Báo cáo trang web';

    protected string $view = 'filament.pages.google-reports';

    public array $analytics = [];

    public function loadAnalytics(): void
    {
        $setting = WebsiteSetting::current();
        $property = ($setting->options['ga4_property'] ?? null) ?: config('google_reporting.property');
        $credentials = $this->readCredentials($setting);
        if ($credentials === null) {
            return;
        }

        $account = $credentials['ga4_account'] ?? null;
        $file = config('google_reporting.credentials');

        if (! ctype_digit((string) $property) || (! $account && (! $file || ! is_readable($file)))) {
            $this->notify('Cần cấu hình mã thuộc tính GA4 và tệp tài khoản dịch vụ.');
            return;
        }

        try {
            $account ??= json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
            $encode = fn (string $value) => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
            $now = time();
            $endpoint = 'https://oauth2.googleapis.com/token';
            $jwt = $encode('{"alg":"RS256","typ":"JWT"}').'.'.$encode(json_encode([
                'iss' => $account['client_email'],
                'scope' => 'https://www.googleapis.com/auth/analytics.readonly',
                'aud' => $endpoint,
                'iat' => $now,
                'exp' => $now + 3600,
            ], JSON_THROW_ON_ERROR));

            if (! openssl_sign($jwt, $signature, $account['private_key'], OPENSSL_ALGO_SHA256)) {
                throw new RuntimeException('Cannot sign service account assertion.');
            }

            $token = Http::asForm()->timeout(10)->post($endpoint, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt.'.'.$encode($signature),
            ])->throw()->json('access_token');

            $metrics = ['activeUsers' => 'Người dùng hoạt động', 'sessions' => 'Phiên', 'screenPageViews' => 'Lượt xem trang'];
            $values = Http::withToken($token)->timeout(15)
                ->post("https://analyticsdata.googleapis.com/v1beta/properties/{$property}:runReport", [
                    'dateRanges' => [['startDate' => '28daysAgo', 'endDate' => 'yesterday']],
                    'metrics' => array_map(fn ($name) => ['name' => $name], array_keys($metrics)),
                    'keepEmptyRows' => true,
                ])->throw()->json('rows.0.metricValues') ?? [];

            $this->analytics = [];
            foreach (array_values($metrics) as $index => $label) {
                $this->analytics[$label] = (int) ($values[$index]['value'] ?? 0);
            }
        } catch (Throwable) {
            $this->notify('Không lấy được báo cáo GA4. Kiểm tra cấu hình và quyền đọc thuộc tính.');
        }
    }

    public function measure(string $device): void
    {
        abort_unless(in_array($device, ['mobile', 'desktop'], true), 422);
        $setting = WebsiteSetting::current();
        $credentials = $this->readCredentials($setting);
        if ($credentials === null) {
            return;
        }

        $key = ($credentials['pagespeed_key'] ?? null) ?: config('google_reporting.pagespeed_key');
        $url = ($setting->options['pagespeed_url'] ?? null) ?: config('google_reporting.pagespeed_url');

        if (blank($key)) {
            $this->notify('Chưa có khóa API PageSpeed. Hãy lưu khóa trong Cài đặt → Google.');

            return;
        }

        if (! filter_var($url, FILTER_VALIDATE_URL) || ! in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)) {
            $this->notify('Chưa có URL PageSpeed hợp lệ. Hãy lưu địa chỉ website bắt đầu bằng https:// trong Cài đặt → Google.');

            return;
        }

        try {
            $score = Http::withHeaders(['X-Goog-Api-Key' => $key])->timeout(55)
                ->get('https://pagespeedonline.googleapis.com/pagespeedonline/v5/runPagespeed', [
                    'url' => $url,
                    'strategy' => $device,
                    'category' => 'performance',
                ])->throw()->json('lighthouseResult.categories.performance.score');

            if (! is_numeric($score) || $score < 0 || $score > 1) {
                throw new RuntimeException('Missing PageSpeed score.');
            }

            DB::table('pagespeed_measurements')->insert([
                'url' => $url,
                'device' => $device,
                'score' => (int) round($score * 100),
                'measured_at' => now(),
            ]);
        } catch (Throwable) {
            $this->notify('Không đo được PageSpeed. Kiểm tra cấu hình hoặc thử lại.');
        }
    }

    protected function getViewData(): array
    {
        return ['measurements' => DB::table('pagespeed_measurements')->latest('id')->limit(30)->get()];
    }

    private function readCredentials(WebsiteSetting $setting): ?array
    {
        try {
            return $setting->credentials ?? [];
        } catch (DecryptException) {
            $this->notify('Không đọc được thông tin Google đã lưu. Hãy khôi phục khóa mã hóa cũ hoặc vào Cài đặt → Google để xóa và nhập lại thông tin.');

            return null;
        }
    }

    private function notify(string $message): void
    {
        Notification::make()->title($message)->warning()->send();
    }
}
