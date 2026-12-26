# Gửi thông báo website qua Zalo Bot Platform — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Replace the live Zalo-notification send path (Pusher → Mac → `zalo-agent-cli` personal account) with a direct server-side call to the official Zalo Bot Platform API, while leaving Pusher/Mac-bridge code in the repo unused.

**Architecture:** `PublishWebsiteNotification` (already dispatched on order/consultation/newsletter creation) builds the record payload and Vietnamese message text in PHP, then calls a thin `ZaloBotClient` that POSTs to `sendMessage`. A shared `WebsiteNotificationPayload::for()` helper replaces the duplicated record-field logic that currently lives only in `NotificationBridgeController::show()`.

**Tech Stack:** Laravel (PHP), `Illuminate\Support\Facades\Http` (no new package), Pest/PHPUnit (`RefreshDatabase`, `Http::fake()`), Livewire test helpers for the Filament page.

**Spec:** `docs/superpowers/specs/2026-12-26-zalo-bot-notifications-design.md`

## Global Constraints

- Bot API: `POST https://bot-api.zaloplatforms.com/bot<TOKEN>/sendMessage`, JSON body `{"chat_id": ..., "text": ...}`; success means HTTP 2xx **and** `ok === true` in the JSON body.
- Store `zalo_bot_token` and `zalo_chat_id` inside the existing `NotificationBridgeSetting.secrets` encrypted JSON column — no new migration.
- When `enabled = true`, the Filament save validation requires `zalo_bot_token` and `zalo_chat_id`; the Pusher fields (`app_id`, `app_key`, `cluster`, `pusher_secret`, `mac_token`) become optional.
- Do not delete or change behavior of `tools/zalo-bridge/*`, `NotificationPusher`, `PusherFailure`, the `/api/thong-bao-zalo/*` routes in `NotificationBridgeController`, or the retry semantics of `notifications:retry-website` (still keyed on `delivered_at IS NULL`).
- On a successful Bot API send, the job sets `delivered_at` directly — there is no more `published_at` intermediate state for this path.

## Review Focus

- Bot API responds HTTP 200 with `{"ok": false, ...}` (e.g. bad `chat_id`, quota hit) — must be treated as a failed send, not success, so the notification stays undelivered and the retry command can catch it. Covered in Task 3.
- `zalo_bot_token` or `zalo_chat_id` blank when the job runs (enabled toggled via direct DB write bypassing Filament validation, as the existing `configureBridge()` test helper does) — must not throw out of the job/crash the queue worker; must log and leave the notification pending. Covered in Task 4.
- Order message formatting when `items` is empty — must render `Chưa có chi tiết` like the current JS, not an empty line or a crash. Covered in Task 2.
- A money/quantity value with more than 2 decimals (e.g. `1234.567`) — must round to 2 decimals with Vietnamese separators (`.` thousands, `,` decimal), matching `toLocaleString('vi-VN', {maximumFractionDigits:2})`. Covered in Task 2.
- Consultation `message` is `null` or whitespace-only — must render `Chưa cung cấp nội dung`, not `null` or an empty string. Covered in Task 2.

---

## Task 1: Shared record payload extraction

**Files:**
- Create: `backend/app/Support/WebsiteNotificationPayload.php`
- Modify: `backend/app/Http/Controllers/Api/NotificationBridgeController.php` (the `show()` method, lines ~49-74)
- Test: `backend/tests/Feature/WebsiteNotificationPayloadTest.php`

**Interfaces:**
- Produces: `App\Support\WebsiteNotificationPayload::for(WebsiteNotification $notification): ?array` — returns the same associative array `NotificationBridgeController::show()` currently builds as `$fields` (keys: `id`, `customer_name`, `phone`, plus for orders `address`, `subtotal`, `status`, `status_label`, `province`, `items` (list of `['product_name','quantity','unit_price']`); for consultation/newsletter: `province`, `topic`, `message`). Returns `null` when the underlying `Order`/`ConsultationRequest` record no longer exists.

- [ ] **Step 1: Write the failing test**

```php
// backend/tests/Feature/WebsiteNotificationPayloadTest.php
namespace Tests\Feature;

use App\Models\ConsultationRequest;
use App\Models\Order;
use App\Models\Product;
use App\Models\WebsiteNotification;
use App\Support\WebsiteNotificationPayload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebsiteNotificationPayloadTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_null_when_record_is_missing(): void
    {
        $notification = WebsiteNotification::create(['event' => 'website.order.created', 'record_id' => 999999]);
        $this->assertNull(WebsiteNotificationPayload::for($notification));
    }

    public function test_builds_order_fields_with_status_label_and_items(): void
    {
        Product::create(['name' => 'NTT One', 'slug' => 'ntt-one', 'price' => 1000, 'is_active' => true]);
        $order = Order::create(['customer_name' => 'Test', 'phone' => '0900000001',
            'address' => 'Gia Lai', 'subtotal' => 1000, 'status' => 'pending_confirmation']);
        $order->items()->create(['product_name' => 'NTT One', 'quantity' => 1, 'unit_price' => 1000]);
        $notification = WebsiteNotification::create(['event' => 'website.order.created', 'record_id' => $order->id]);

        $fields = WebsiteNotificationPayload::for($notification);

        $this->assertSame('Chờ xác nhận', $fields['status_label']);
        $this->assertSame('NTT One', $fields['items'][0]['product_name']);
    }

    public function test_builds_consultation_fields(): void
    {
        $request = ConsultationRequest::create(['customer_name' => 'Test', 'phone' => '0900000002',
            'province' => 'Gia Lai', 'topic' => 'technical', 'message' => 'Xin chào']);
        $notification = WebsiteNotification::create(['event' => 'website.consultation.created', 'record_id' => $request->id]);

        $fields = WebsiteNotificationPayload::for($notification);

        $this->assertSame('Xin chào', $fields['message']);
        $this->assertSame('Gia Lai', $fields['province']);
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/WebsiteNotificationPayloadTest.php`
Expected: FAIL with "Class App\Support\WebsiteNotificationPayload not found"

- [ ] **Step 3: Implement `WebsiteNotificationPayload::for()` in `backend/app/Support/WebsiteNotificationPayload.php`**

Move the body of `NotificationBridgeController::show()` (the `match` on `$notification->event`, the `$fields` building, the `status_label`/`province`/`items` enrichment for `Order`) into this static method unchanged. Same imports as the controller currently has (`App\Models\ConsultationRequest`, `App\Models\Order`, `App\Support\OrderStatuses`, `App\Services\OrderAddresses`).

- [ ] **Step 4: Refactor `NotificationBridgeController::show()` to call it**

```php
public function show(Request $request, int $id): JsonResponse
{
    $this->authorizeMac($request);
    $notification = WebsiteNotification::findOrFail($id);
    abort_if($notification->cancelled_at !== null, 410);
    $fields = WebsiteNotificationPayload::for($notification);
    abort_if(! $fields, 404);

    return response()->json(['id' => $notification->id, 'event' => $notification->event, 'record' => $fields])
        ->header('Cache-Control', 'no-store');
}
```

Remove the now-unused `OrderStatuses`/`OrderAddresses`/`Order` imports from the controller if nothing else in the file uses them.

- [ ] **Step 5: Run the new test and the full existing bridge suite**

Run: `php artisan test tests/Feature/WebsiteNotificationPayloadTest.php tests/Feature/NotificationBridgeTest.php`
Expected: PASS — the controller refactor must not change any existing `NotificationBridgeTest` assertion (`test_newsletter_creates_one_notification_for_a_new_phone_and_exposes_it_to_mac`, `test_mac_receives_a_vietnamese_order_status_label`).

- [ ] **Step 6: Commit**

```bash
git add backend/app/Support/WebsiteNotificationPayload.php backend/app/Http/Controllers/Api/NotificationBridgeController.php backend/tests/Feature/WebsiteNotificationPayloadTest.php
git commit -m "refactor: extract website notification payload building into a shared helper"
```

---

## Task 2: Vietnamese message formatter (PHP port)

**Files:**
- Create: `backend/app/Support/ZaloMessageFormatter.php`
- Test: `backend/tests/Unit/ZaloMessageFormatterTest.php`

**Interfaces:**
- Consumes: the array shape produced by `WebsiteNotificationPayload::for()` (Task 1).
- Produces: `App\Support\ZaloMessageFormatter::format(string $event, array $record): string`, used by Task 4's job.

- [ ] **Step 1: Write the failing tests**

```php
// backend/tests/Unit/ZaloMessageFormatterTest.php
namespace Tests\Unit;

use App\Support\ZaloMessageFormatter;
use Tests\TestCase;

class ZaloMessageFormatterTest extends TestCase
{
    public function test_formats_an_order_with_items(): void
    {
        $text = ZaloMessageFormatter::format('website.order.created', [
            'id' => 5, 'customer_name' => 'Test', 'phone' => '0900000000', 'province' => 'Gia Lai',
            'status_label' => 'Chờ xác nhận', 'subtotal' => 1500.5,
            'items' => [['product_name' => 'NTT One', 'quantity' => 2, 'unit_price' => 1234.567]],
        ]);

        $this->assertStringContainsString('ĐƠN HÀNG MỚI #5', $text);
        $this->assertStringContainsString('📍 Tỉnh: Gia Lai', $text);
        $this->assertStringContainsString('NTT One × 2 — 1.234,57 ₫/thùng', $text);
        $this->assertStringContainsString('Tạm tính: 1.500,5 ₫', $text);
        $this->assertStringContainsString('Trạng thái: Chờ xác nhận', $text);
    }

    public function test_order_without_items_falls_back(): void
    {
        $text = ZaloMessageFormatter::format('website.order.created', [
            'id' => 6, 'customer_name' => 'Test', 'phone' => '0900000000', 'province' => null,
            'status_label' => 'Chưa xác định', 'subtotal' => 0, 'items' => [],
        ]);

        $this->assertStringContainsString('Chưa có chi tiết', $text);
        $this->assertStringNotContainsString('📍 Tỉnh:', $text);
    }

    public function test_formats_a_newsletter_signup(): void
    {
        $text = ZaloMessageFormatter::format('website.newsletter.created', ['id' => 7, 'phone' => '0900000001']);
        $this->assertSame("📩 ĐĂNG KÝ NHẬN TIN MỚI #7\n📞 SĐT: 0900000001\n🌐 Nguồn: Website", $text);
    }

    public function test_consultation_with_blank_message_falls_back(): void
    {
        $text = ZaloMessageFormatter::format('website.consultation.created', [
            'id' => 8, 'customer_name' => 'Test', 'phone' => '0900000002', 'province' => null, 'message' => '   ',
        ]);

        $this->assertStringContainsString('Chưa cung cấp nội dung', $text);
        $this->assertStringContainsString('Khu vực: Chưa cung cấp', $text);
    }
}
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test tests/Unit/ZaloMessageFormatterTest.php`
Expected: FAIL with "Class App\Support\ZaloMessageFormatter not found"

- [ ] **Step 3: Implement `ZaloMessageFormatter` in `backend/app/Support/ZaloMessageFormatter.php`**

Port `tools/zalo-bridge/message-format.mjs` exactly:

```php
<?php

namespace App\Support;

final class ZaloMessageFormatter
{
    public static function format(string $event, array $record): string
    {
        if ($event === 'website.order.created') {
            $items = collect($record['items'] ?? [])->map(fn ($i) => sprintf(
                '• %s × %s — %s/thùng', $i['product_name'], self::number($i['quantity']), self::money($i['unit_price'])
            ))->implode("\n");
            $status = $record['status_label'] ?? 'Chưa xác định';
            $location = filled($record['province'] ?? null) ? "📍 Tỉnh: {$record['province']}\n" : '';

            return "🛒 ĐƠN HÀNG MỚI #{$record['id']}\n👤 {$record['customer_name']} • {$record['phone']}\n"
                ."{$location}🌱 Giống:\n".($items !== '' ? $items : 'Chưa có chi tiết')
                ."\n💰 Tạm tính: ".self::money($record['subtotal'] ?? 0)."\n📌 Trạng thái: {$status}";
        }
        if ($event === 'website.newsletter.created') {
            return "📩 ĐĂNG KÝ NHẬN TIN MỚI #{$record['id']}\n📞 SĐT: {$record['phone']}\n🌐 Nguồn: Website";
        }
        $message = trim((string) ($record['message'] ?? '')) ?: 'Chưa cung cấp nội dung';
        $province = ($record['province'] ?? null) ?: 'Chưa cung cấp';

        return "💬 YÊU CẦU TƯ VẤN MỚI #{$record['id']}\n👤 {$record['customer_name']} • {$record['phone']}\n"
            ."📍 Khu vực: {$province}\n📝 Nội dung: {$message}";
    }

    private static function number($value): string
    {
        $formatted = number_format((float) ($value ?? 0), 2, ',', '.');
        return rtrim(rtrim($formatted, '0'), ',');
    }

    private static function money($value): string
    {
        return self::number($value).' ₫';
    }
}
```

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test tests/Unit/ZaloMessageFormatterTest.php`
Expected: PASS

- [ ] **Step 5: Commit**

```bash
git add backend/app/Support/ZaloMessageFormatter.php backend/tests/Unit/ZaloMessageFormatterTest.php
git commit -m "feat: port Zalo notification message formatting to PHP"
```

---

## Task 3: Zalo Bot API client

**Files:**
- Create: `backend/app/Support/ZaloBotClient.php`
- Test: `backend/tests/Unit/ZaloBotClientTest.php`

**Interfaces:**
- Consumes: `App\Models\NotificationBridgeSetting::current()->secrets['zalo_bot_token']` / `['zalo_chat_id']`.
- Produces: `App\Support\ZaloBotClient::send(string $text, ?NotificationBridgeSetting $setting = null): bool`, used by Task 4's job and Task 5's "test" button. Throws `RuntimeException` when `zalo_bot_token`/`zalo_chat_id` are blank (mirrors `NotificationPusher::client()`'s existing behavior for missing Pusher config).

- [ ] **Step 1: Write the failing tests**

```php
// backend/tests/Unit/ZaloBotClientTest.php
namespace Tests\Unit;

use App\Models\NotificationBridgeSetting;
use App\Support\ZaloBotClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ZaloBotClientTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(str_repeat('k', 32))]);
    }

    private function settingWithBotConfig(): NotificationBridgeSetting
    {
        $setting = NotificationBridgeSetting::current();
        $setting->secrets = ['zalo_bot_token' => '12345:abc-xyz', 'zalo_chat_id' => 'group.1'];
        $setting->save();
        return $setting;
    }

    public function test_throws_when_bot_token_or_chat_id_missing(): void
    {
        $this->expectException(\RuntimeException::class);
        (new ZaloBotClient())->send('hi', NotificationBridgeSetting::current());
    }

    public function test_returns_true_when_zalo_confirms_ok(): void
    {
        Http::fake(['bot-api.zaloplatforms.com/*' => Http::response(['ok' => true, 'result' => ['message_id' => 'x']], 200)]);
        $this->assertTrue((new ZaloBotClient())->send('hi', $this->settingWithBotConfig()));
    }

    public function test_returns_false_when_zalo_responds_ok_false(): void
    {
        Http::fake(['bot-api.zaloplatforms.com/*' => Http::response(['ok' => false, 'description' => 'bad chat_id'], 200)]);
        $this->assertFalse((new ZaloBotClient())->send('hi', $this->settingWithBotConfig()));
    }

    public function test_returns_false_on_http_error_status(): void
    {
        Http::fake(['bot-api.zaloplatforms.com/*' => Http::response(['ok' => false], 500)]);
        $this->assertFalse((new ZaloBotClient())->send('hi', $this->settingWithBotConfig()));
    }
}
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test tests/Unit/ZaloBotClientTest.php`
Expected: FAIL with "Class App\Support\ZaloBotClient not found"

- [ ] **Step 3: Implement `ZaloBotClient` in `backend/app/Support/ZaloBotClient.php`**

```php
<?php

namespace App\Support;

use App\Models\NotificationBridgeSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class ZaloBotClient
{
    public function send(string $text, ?NotificationBridgeSetting $setting = null): bool
    {
        $setting ??= NotificationBridgeSetting::current();
        $token = trim($setting->secrets['zalo_bot_token'] ?? '');
        $chatId = trim($setting->secrets['zalo_chat_id'] ?? '');
        if ($token === '' || $chatId === '') {
            throw new RuntimeException('Chưa lưu đủ Bot Token và Chat ID Zalo.');
        }

        try {
            $response = Http::timeout(10)->asJson()
                ->post("https://bot-api.zaloplatforms.com/bot{$token}/sendMessage", [
                    'chat_id' => $chatId, 'text' => $text,
                ]);
        } catch (\Throwable $error) {
            Log::warning('Zalo bot send failed', ['error' => $error->getMessage()]);
            return false;
        }
        if (! $response->successful() || $response->json('ok') !== true) {
            Log::warning('Zalo bot send rejected', ['status' => $response->status()]);
            return false;
        }

        return true;
    }
}
```

- [ ] **Step 4: Run tests to verify they pass**

Run: `php artisan test tests/Unit/ZaloBotClientTest.php`
Expected: PASS

- [ ] **Step 5: Commit**

```bash
git add backend/app/Support/ZaloBotClient.php backend/tests/Unit/ZaloBotClientTest.php
git commit -m "feat: add Zalo Bot Platform sendMessage client"
```

---

## Task 4: Switch the publish job to the Bot API

**Files:**
- Modify: `backend/app/Jobs/PublishWebsiteNotification.php`
- Modify: `backend/app/Console/Commands/RetryWebsiteNotifications.php:14` (description string only)
- Test: `backend/tests/Feature/PublishWebsiteNotificationTest.php`

**Interfaces:**
- Consumes: `WebsiteNotificationPayload::for()` (Task 1), `ZaloMessageFormatter::format()` (Task 2), `ZaloBotClient::send()` (Task 3).
- Produces: on success, `WebsiteNotification::delivered_at` is set; on failure, it stays `null` and `attempts` is incremented, so `notifications:retry-website` re-dispatches it later — no change to that command's query.

- [ ] **Step 1: Write the failing tests**

```php
// backend/tests/Feature/PublishWebsiteNotificationTest.php
namespace Tests\Feature;

use App\Jobs\PublishWebsiteNotification;
use App\Models\ConsultationRequest;
use App\Models\NotificationBridgeSetting;
use App\Models\WebsiteNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PublishWebsiteNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(str_repeat('k', 32))]);
    }

    private function enableWithBotConfig(): void
    {
        NotificationBridgeSetting::current()->update([
            'enabled' => true,
            'secrets' => ['zalo_bot_token' => '12345:abc-xyz', 'zalo_chat_id' => 'group.1'],
        ]);
    }

    public function test_marks_delivered_when_zalo_confirms(): void
    {
        $this->enableWithBotConfig();
        Http::fake(['bot-api.zaloplatforms.com/*' => Http::response(['ok' => true], 200)]);
        $request = ConsultationRequest::create(['customer_name' => 'Test', 'phone' => '0900000003',
            'province' => 'Gia Lai', 'topic' => 'technical', 'message' => 'Xin chào']);
        $notification = WebsiteNotification::create(['event' => 'website.consultation.created', 'record_id' => $request->id]);

        (new PublishWebsiteNotification($notification->id))->handle(app(\App\Support\ZaloBotClient::class));

        $this->assertNotNull($notification->fresh()->delivered_at);
        Http::assertSent(fn ($req) => str_contains($req->url(), '12345:abc-xyz')
            && $req['chat_id'] === 'group.1' && str_contains($req['text'], 'Xin chào'));
    }

    public function test_leaves_pending_when_bot_token_is_not_configured(): void
    {
        NotificationBridgeSetting::current()->update(['enabled' => true, 'secrets' => []]);
        $request = ConsultationRequest::create(['customer_name' => 'Test', 'phone' => '0900000004',
            'province' => 'Gia Lai', 'topic' => 'technical', 'message' => 'Xin chào']);
        $notification = WebsiteNotification::create(['event' => 'website.consultation.created', 'record_id' => $request->id]);

        (new PublishWebsiteNotification($notification->id))->handle(app(\App\Support\ZaloBotClient::class));

        $this->assertNull($notification->fresh()->delivered_at);
        $this->assertSame(1, $notification->fresh()->attempts);
    }

    public function test_leaves_pending_when_zalo_rejects(): void
    {
        $this->enableWithBotConfig();
        Http::fake(['bot-api.zaloplatforms.com/*' => Http::response(['ok' => false], 200)]);
        $request = ConsultationRequest::create(['customer_name' => 'Test', 'phone' => '0900000005',
            'province' => 'Gia Lai', 'topic' => 'technical', 'message' => 'Xin chào']);
        $notification = WebsiteNotification::create(['event' => 'website.consultation.created', 'record_id' => $request->id]);

        (new PublishWebsiteNotification($notification->id))->handle(app(\App\Support\ZaloBotClient::class));

        $this->assertNull($notification->fresh()->delivered_at);
    }
}
```

- [ ] **Step 2: Run tests to verify they fail**

Run: `php artisan test tests/Feature/PublishWebsiteNotificationTest.php`
Expected: FAIL (job still calls `NotificationPusher`, nothing hits `bot-api.zaloplatforms.com`, `delivered_at` never gets set)

- [ ] **Step 3: Rewrite `PublishWebsiteNotification::handle()` in `backend/app/Jobs/PublishWebsiteNotification.php`**

```php
<?php

namespace App\Jobs;

use App\Models\NotificationBridgeSetting;
use App\Models\WebsiteNotification;
use App\Support\WebsiteNotificationPayload;
use App\Support\ZaloBotClient;
use App\Support\ZaloMessageFormatter;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class PublishWebsiteNotification implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $notificationId) {}

    public function handle(ZaloBotClient $bot): void
    {
        $notification = WebsiteNotification::find($this->notificationId);
        $setting = NotificationBridgeSetting::current();
        if (! $notification || $notification->delivered_at || $notification->cancelled_at || ! $setting->enabled) {
            return;
        }

        $notification->increment('attempts');
        $record = WebsiteNotificationPayload::for($notification);
        if (! $record) {
            Log::warning('Website notification record missing', ['notification_id' => $notification->id]);
            return;
        }

        try {
            $text = ZaloMessageFormatter::format($notification->event, $record);
            if ($bot->send($text, $setting)) {
                $notification->update(['delivered_at' => now()]);
            }
        } catch (Throwable $error) {
            Log::warning('Website notification publish failed', ['notification_id' => $notification->id]);
        }
    }
}
```

Remove the now-unused `App\Support\NotificationPusher` import.

- [ ] **Step 4: Update the retry command's description**

In `backend/app/Console/Commands/RetryWebsiteNotifications.php:14`, change
`protected $description = 'Gửi lại tín hiệu cho thông báo website chưa được Mac xác nhận';`
to
`protected $description = 'Gửi lại thông báo website chưa gửi thành công qua Bot Zalo';`.
No other change in that file — the query already keys off `delivered_at`/`published_at`, which still works since `published_at` stays null.

- [ ] **Step 5: Run tests to verify they pass**

Run: `php artisan test tests/Feature/PublishWebsiteNotificationTest.php tests/Feature/NotificationBridgeTest.php`
Expected: PASS

- [ ] **Step 6: Commit**

```bash
git add backend/app/Jobs/PublishWebsiteNotification.php backend/app/Console/Commands/RetryWebsiteNotifications.php backend/tests/Feature/PublishWebsiteNotificationTest.php
git commit -m "feat: send website notifications via Zalo Bot API instead of Pusher"
```

---

## Task 5: Filament "Thông báo Zalo" settings page

**Files:**
- Modify: `backend/app/Filament/Pages/ZaloNotifications.php`
- Modify: `backend/resources/views/filament/pages/zalo-notifications.blade.php`
- Modify: `backend/tests/Feature/NotificationBridgeTest.php` (one existing test)

**Interfaces:**
- Consumes: `ZaloBotClient::send()` (Task 3).
- Produces: nothing consumed by other tasks — this is the last task.

- [ ] **Step 1: Update the existing failing-first test**

Replace `test_admin_can_save_secrets_without_exposing_them_on_reload` in `backend/tests/Feature/NotificationBridgeTest.php`:

```php
public function test_admin_can_save_secrets_without_exposing_them_on_reload(): void
{
    $user = User::factory()->create(['email' => 'admin@chanhdayngocthuytien.vn']);
    $user->forceFill(['is_admin' => true])->save();
    $this->actingAs($user);
    Livewire::test(ZaloNotifications::class)->fillForm([
        'enabled' => true, 'app_id' => '12345', 'app_key' => 'testkey', 'cluster' => 'ap1',
        'pusher_secret' => 'secret-test', 'mac_token' => str_repeat('a', 48),
        'zalo_bot_token' => '12345:abc-xyz', 'zalo_chat_id' => 'group.1',
    ])->call('save')->assertHasNoFormErrors();
    $setting = NotificationBridgeSetting::current();
    $this->assertSame('secret-test', $setting->secrets['pusher_secret']);
    $this->assertSame('group.1', $setting->secrets['zalo_chat_id']);
    $this->assertStringNotContainsString('secret-test', $setting->getRawOriginal('secrets'));
    Livewire::test(ZaloNotifications::class)->assertSet('data.pusher_secret', null)
        ->assertSet('data.mac_token', null)->assertSet('data.zalo_bot_token', null)
        ->assertSet('data.zalo_chat_id', null);
}

public function test_enabling_without_bot_token_is_rejected(): void
{
    $user = User::factory()->create(['email' => 'admin@chanhdayngocthuytien.vn']);
    $user->forceFill(['is_admin' => true])->save();
    $this->actingAs($user);
    Livewire::test(ZaloNotifications::class)->fillForm(['enabled' => true])
        ->call('save')->assertHasFormErrors(['enabled']);
}
```

Run: `php artisan test tests/Feature/NotificationBridgeTest.php --filter=test_admin_can_save_secrets_without_exposing_them_on_reload`
Expected: FAIL (`zalo_bot_token`/`zalo_chat_id` fields don't exist yet; current validation still requires Pusher fields, not bot fields)

- [ ] **Step 2: Add the two new fields and the test action in `backend/app/Filament/Pages/ZaloNotifications.php`**

In `form()`, after the `mac_token` `TextInput`, add:

```php
TextInput::make('zalo_bot_token')->label('Bot Token Zalo')->password()->autocomplete('new-password')
    ->maxLength(255)->revealable()->helperText(fn () => $this->secretStatus('zalo_bot_token')),
TextInput::make('zalo_chat_id')->label('Chat ID nhóm Zalo')->maxLength(255)
    ->helperText(fn () => $this->secretStatus('zalo_chat_id').' Lấy bằng getUpdates sau khi có người nhắc @bot trong nhóm.'),
```

In the `Actions::make([...])` block, add a third action:

```php
Action::make('testZaloBot')->label('Gửi thử qua Bot Zalo')->action(fn () => $this->testZaloBot()),
```

- [ ] **Step 3: Update `save()` validation and secret handling**

Change the `foreach (['pusher_secret', 'mac_token'] as $key)` loop to `foreach (['pusher_secret', 'mac_token', 'zalo_bot_token', 'zalo_chat_id'] as $key)`.

Replace the Pusher-required `if` block with:

```php
if (! empty($data['enabled']) && (blank($secrets['zalo_bot_token'] ?? null) || blank($secrets['zalo_chat_id'] ?? null))) {
    throw ValidationException::withMessages([
        'data.enabled' => 'Cần Bot Token và Chat ID nhóm Zalo để bật thông báo.',
    ]);
}
```

- [ ] **Step 4: Add `testZaloBot()` method**

```php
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
```

- [ ] **Step 5: Update status copy in `getNewsletterStatusProperty()`**

Change the `'status' =>` line from the three-way Mac/Pusher check to:

```php
'status' => $latest->cancelled_at ? 'Đã hủy' : ($latest->delivered_at ? 'Bot đã gửi' : 'Chờ gửi'),
```

- [ ] **Step 6: Update copy in `backend/resources/views/filament/pages/zalo-notifications.blade.php`**

Change `Thông báo chưa được máy Mac xác nhận gửi thành công:` to `Thông báo chưa gửi thành công qua Bot Zalo:`, and `Sự kiện thử chỉ kiểm tra kết nối backend tới Pusher.` to `"Gửi thử qua Pusher" chỉ kiểm tra kết nối Pusher (không gửi Zalo thật). "Gửi thử qua Bot Zalo" gửi một tin thật vào nhóm.`

- [ ] **Step 7: Run the full Filament/bridge test file**

Run: `php artisan test tests/Feature/NotificationBridgeTest.php`
Expected: PASS, all cases including the two from Step 1.

- [ ] **Step 8: Run the full backend test suite**

Run: `php artisan test`
Expected: PASS

- [ ] **Step 9: Commit**

```bash
git add backend/app/Filament/Pages/ZaloNotifications.php backend/resources/views/filament/pages/zalo-notifications.blade.php backend/tests/Feature/NotificationBridgeTest.php
git commit -m "feat: configure Zalo Bot Token/Chat ID and test action in admin settings"
```

---

## After implementation (manual, outside code)

0. If the Mac bridge (`tools/zalo-bridge`) is already running against this backend, stop that process (and its launchd job, if any) first. It polls `/api/thong-bao-zalo/cho-gui` every 60 seconds on its own — it does not need a Pusher event to act — so while it keeps running it will send every notification a second time through the old personal-account path, and can also silently "deliver" a message the Bot API actually failed to send. Rotating `mac_token` (via "Tạo khóa cho Mac") also locks it out if you cannot stop the process directly.
1. Get the group `chat_id` first, before touching `enabled`: have someone mention `@tên bot` in the group, then run `curl -X POST "https://bot-api.zaloplatforms.com/bot<TOKEN>/getUpdates"` and read `result.message.chat.id`.
2. In Filament, open "Cài đặt chung → Thông báo Zalo", paste the Bot Token and the Chat ID together, turn on "Bật thông báo", save in one step. Do not save with `enabled` on and the Chat ID still blank, and do not leave `enabled` off while you fetch the Chat ID — either leaves a window where real orders/consultations/newsletter signups create no `WebsiteNotification` row at all (the publisher skips recording them while disabled) and are never announced, even after you finish setup.
3. Click "Gửi thử qua Bot Zalo", confirm the message lands in the group.
4. Submit a real order/consultation/newsletter signup in a test environment and confirm it reaches the group without needing the Mac machine running.
