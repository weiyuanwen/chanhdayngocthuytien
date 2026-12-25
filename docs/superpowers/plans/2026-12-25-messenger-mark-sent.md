# Messenger Mark-Sent Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Cho extension Banana One đánh dấu một `messenger_contacts` là đã gửi (đếm số lần, lưu thời điểm), và lọc ra những contact chưa gửi theo thời gian, để tính năng gửi hàng loạt của extension không bao giờ gửi lại cùng một người.

**Architecture:** Mở rộng `MessengerContactController`/`MessengerContact` đã có từ tính năng scan — không có bảng hay cơ chế auth mới. Thêm 3 cột (`sent_count`, `last_sent_at`, `last_sent_attempt_id`), 1 endpoint `mark-sent` idempotent theo `attempt_id` (chống tăng đếm 2 lần khi extension gọi lại vì mất response), và filter `unsent_only` + khoảng thời gian cho `index` hiện có (không đổi hành vi mặc định khi không truyền).

**Tech Stack:** Laravel 13, Filament 5, PHPUnit 12 (RefreshDatabase, sqlite :memory: — theo `tests/Feature/MessengerContactSyncTest.php` hiện có).

**Spec:** `~/Documents/GitHub/banana-one/docs/superpowers/specs/2026-12-25-messenger-bulk-send-design.md` (repo `banana-one` — mục "What's left to the builder → Backend"; design doc nằm ở repo extension vì tính năng gồm cả 2 phía).

## Global Constraints

- Token dùng chung `config('services.messenger.sync_token')` (`MESSENGER_SYNC_TOKEN`): thiếu cấu hình → 503, sai token → 401 — giống các route `messenger/contacts` hiện có.
- Không đổi response mặc định của `GET /messenger/contacts` khi không truyền `unsent_only`/`last_message_from`/`last_message_to` — tab quét hiện tại của extension không bị ảnh hưởng.
- `unsent_only=1` sắp xếp theo `first_seen_at` tăng dần (FIFO: contact được lưu sớm nhất gửi trước); không truyền thì giữ nguyên `orderByDesc('last_seen_at')->orderBy('id')` như hiện tại.
- `mark-sent` phải idempotent theo `attempt_id`: gọi lại với cùng `attempt_id` không được tăng `sent_count` thêm lần nữa.
- Route `mark-sent` nằm trong nhóm `Route::prefix('messenger/contacts')->middleware('throttle:120,1')` hiện có, không tạo middleware mới.

## Review Focus

- `mark-sent` được gọi lại với cùng `attempt_id` (extension retry vì mất response dù lần gọi trước đã thành công): `sent_count` không được tăng lần 2 (test ở Task 1).
- `mark-sent` cho `conversation_id` tồn tại nhưng thuộc `facebook_account_name` khác: phải 404, không được tăng `sent_count` của bản ghi đó (test ở Task 1).
- `mark-sent` với `attempt_id` mới (lần gửi kế tiếp, không phải retry) cho cùng contact: phải tăng tiếp, không bị coi là trùng (test ở Task 1).
- `unsent_only=1` kết hợp `last_message_from`/`last_message_to`: chỉ trả đúng các contact vừa chưa gửi (`last_sent_at` null) vừa nằm trong khoảng `last_message_at` (test ở Task 2).
- Gọi `index` như cũ (không truyền 3 param mới): thứ tự và cấu trúc response phải y hệt trước khi có thay đổi này — test hiện có `test_lists_contacts_paginated_with_phone_and_total` phải tiếp tục PASS không sửa (test ở Task 2).

---

### Task 1: Endpoint `mark-sent` (idempotent theo attempt_id)

**Files:**
- Create: `backend/database/migrations/2026_12_25_000100_add_sent_tracking_to_messenger_contacts.php`
- Modify: `backend/app/Models/MessengerContact.php` (thêm `markSent()`, cast `last_sent_at`)
- Modify: `backend/app/Http/Controllers/Api/MessengerContactController.php` (thêm `markSent()`)
- Modify: `backend/routes/api.php` (thêm route trong nhóm `messenger/contacts`)
- Test: `backend/tests/Feature/MessengerContactMarkSentTest.php`

**Interfaces:**
- Consumes: `MessengerContact` (model có sẵn), `authorizeExtension()` (private method có sẵn trong controller, không đổi chữ ký).
- Produces: `POST /api/messenger/contacts/{conversation}/mark-sent` body `{facebook_account_name, attempt_id}` → `{sent_count:int, last_sent_at:string}`; `MessengerContact::markSent(string $attemptId): void` (dùng lại ở Task 2 nếu cần test setup).

- [ ] **Step 1: Viết test thất bại trong `MessengerContactMarkSentTest.php`:**

```php
private function contact(string $account = 'Chanh Dây', string $id = '100000261441286'): MessengerContact
{
    return MessengerContact::create(['facebook_account_name' => $account, 'conversation_id' => $id,
        'contact_name' => 'A', 'conversation_url' => 'https://www.facebook.com/messages/t/'.$id,
        'first_seen_at' => now(), 'last_seen_at' => now()]);
}

public function test_requires_configured_token(): void
{
    config(['services.messenger.sync_token' => null]);
    $this->postJson('/api/messenger/contacts/1/mark-sent', [])->assertStatus(503);
    config(['services.messenger.sync_token' => 'secret-token']);
    $this->withToken('wrong')->postJson('/api/messenger/contacts/1/mark-sent', [])->assertStatus(401);
}

public function test_marks_sent_and_increments_count(): void
{
    config(['services.messenger.sync_token' => 'secret-token']);
    $contact = $this->contact();
    $this->withToken('secret-token')
        ->postJson("/api/messenger/contacts/{$contact->conversation_id}/mark-sent",
            ['facebook_account_name' => 'Chanh Dây', 'attempt_id' => 'attempt-1'])
        ->assertOk()->assertJsonPath('sent_count', 1);
    $this->assertSame(1, $contact->fresh()->sent_count);
    $this->assertNotNull($contact->fresh()->last_sent_at);
}

public function test_retry_with_same_attempt_id_does_not_double_increment(): void
{
    config(['services.messenger.sync_token' => 'secret-token']);
    $contact = $this->contact();
    $body = ['facebook_account_name' => 'Chanh Dây', 'attempt_id' => 'attempt-1'];
    $this->withToken('secret-token')->postJson("/api/messenger/contacts/{$contact->conversation_id}/mark-sent", $body)->assertOk();
    $this->withToken('secret-token')->postJson("/api/messenger/contacts/{$contact->conversation_id}/mark-sent", $body)
        ->assertOk()->assertJsonPath('sent_count', 1);
    $this->assertSame(1, $contact->fresh()->sent_count);
}

public function test_different_attempt_id_increments_again(): void
{
    config(['services.messenger.sync_token' => 'secret-token']);
    $contact = $this->contact();
    $base = ['facebook_account_name' => 'Chanh Dây'];
    $this->withToken('secret-token')->postJson("/api/messenger/contacts/{$contact->conversation_id}/mark-sent", $base + ['attempt_id' => 'attempt-1'])->assertOk();
    $this->withToken('secret-token')->postJson("/api/messenger/contacts/{$contact->conversation_id}/mark-sent", $base + ['attempt_id' => 'attempt-2'])
        ->assertOk()->assertJsonPath('sent_count', 2);
}

public function test_404_for_mismatched_account_or_unknown_conversation(): void
{
    config(['services.messenger.sync_token' => 'secret-token']);
    $contact = $this->contact('Chanh Dây', '42');
    $this->withToken('secret-token')->postJson('/api/messenger/contacts/42/mark-sent', ['facebook_account_name' => 'Khác', 'attempt_id' => 'a'])->assertStatus(404);
    $this->withToken('secret-token')->postJson('/api/messenger/contacts/999/mark-sent', ['facebook_account_name' => 'Chanh Dây', 'attempt_id' => 'a'])->assertStatus(404);
    $this->assertSame(0, $contact->fresh()->sent_count);
}
```

- [ ] **Step 2:** `php artisan test --filter=MessengerContactMarkSentTest` → FAIL (route/method chưa tồn tại).
- [ ] **Step 3: Migration** — `sent_count` (`unsignedInteger`, default 0), `last_sent_at` (`timestamp` nullable, `->index()`), `last_sent_attempt_id` (`string` nullable), đặt sau `last_message_label`.
- [ ] **Step 4: Model** — thêm cast `'last_sent_at' => 'datetime'`; thêm method:

```php
public function markSent(string $attemptId): void
{
    if ($this->last_sent_attempt_id === $attemptId) {
        return;
    }
    $this->forceFill(['sent_count' => $this->sent_count + 1, 'last_sent_at' => now(), 'last_sent_attempt_id' => $attemptId])->save();
}
```

Không thêm 3 cột này vào `$fillable` — chỉ `markSent()` được đổi chúng, giống cách `assignPhone()` đang làm với `phone`/`customer_id`.

- [ ] **Step 5: Controller** — thêm:

```php
public function markSent(Request $request, string $conversationId): JsonResponse
{
    $this->authorizeExtension($request);
    $data = $request->validate([
        'facebook_account_name' => ['required', 'string', 'max:255'],
        'attempt_id' => ['required', 'string', 'max:64'],
    ]);
    $contact = MessengerContact::where('facebook_account_name', $data['facebook_account_name'])
        ->where('conversation_id', $conversationId)->firstOrFail();
    $contact->markSent($data['attempt_id']);
    return response()->json(['sent_count' => $contact->sent_count, 'last_sent_at' => $contact->last_sent_at?->toIso8601String()]);
}
```

(`firstOrFail()` ném `ModelNotFoundException`, Laravel tự trả 404 JSON — không cần catch riêng.)

- [ ] **Step 6: Route** — trong nhóm `Route::prefix('messenger/contacts')->middleware('throttle:120,1')->group(...)` ở `routes/api.php`, thêm `Route::post('/{conversation}/mark-sent', [\App\Http\Controllers\Api\MessengerContactController::class, 'markSent']);`.
- [ ] **Step 7:** `php artisan test --filter=MessengerContactMarkSentTest` → PASS.
- [ ] **Step 8:** Commit `feat(crm): add idempotent messenger mark-sent endpoint`.

### Task 2: Lọc danh sách chưa gửi + hiển thị thống kê trong Filament

**Files:**
- Modify: `backend/app/Http/Controllers/Api/MessengerContactController.php` (mở rộng `index()`)
- Modify: `backend/app/Filament/Resources/MessengerContacts/MessengerContactResource.php` (thêm 2 cột)
- Test: `backend/tests/Feature/MessengerContactSyncTest.php` (thêm test method)

**Interfaces:**
- Consumes: `MessengerContact::markSent()` (Task 1, dùng trong test để tạo contact đã gửi).
- Produces: `GET /messenger/contacts` nhận thêm `unsent_only` (bool), `last_message_from`, `last_message_to` (date) — tất cả optional, không đổi response khi không truyền.

- [ ] **Step 1: Viết test thất bại, thêm vào `MessengerContactSyncTest.php`:**

```php
public function test_unsent_only_excludes_sent_and_orders_by_first_seen_at(): void
{
    config(['services.messenger.sync_token' => 'secret-token']);
    $this->sync([$this->row('1', 'A'), $this->row('2', 'B')])->assertOk();
    $this->travel(1)->hours();
    $this->sync([$this->row('3', 'C')])->assertOk();
    MessengerContact::where('conversation_id', '2')->first()->markSent('a1');

    $result = $this->withToken('secret-token')->getJson('/api/messenger/contacts?facebook_account_name=Chanh+D%C3%A2y&unsent_only=1')->assertOk();
    $this->assertSame(['1', '3'], collect($result->json('data'))->pluck('conversation_id')->all());
}

public function test_last_message_date_range_filters(): void
{
    config(['services.messenger.sync_token' => 'secret-token']);
    $this->sync([$this->row('1', 'A') + ['last_message_at' => '2026-12-01T00:00:00Z'], $this->row('2', 'B') + ['last_message_at' => '2026-12-20T00:00:00Z']])->assertOk();

    $result = $this->withToken('secret-token')->getJson('/api/messenger/contacts?facebook_account_name=Chanh+D%C3%A2y&last_message_from=2026-12-10')->assertOk();
    $this->assertSame(['2'], collect($result->json('data'))->pluck('conversation_id')->all());
}
```

(`test_lists_contacts_paginated_with_phone_and_total` đã có, không sửa — là bằng chứng hành vi mặc định giữ nguyên.)

- [ ] **Step 2:** `php artisan test --filter=MessengerContactSyncTest` → FAIL (2 test mới không khớp dữ liệu trả về).
- [ ] **Step 3: Controller `index()`** — thêm vào mảng validate: `'unsent_only' => ['sometimes', 'boolean'], 'last_message_from' => ['sometimes', 'date'], 'last_message_to' => ['sometimes', 'date']`. Thay dòng `->orderByDesc('last_seen_at')->orderBy('id')` bằng logic điều kiện: `unsent_only` thật thì `->whereNull('last_sent_at')->orderBy('first_seen_at')`, ngược lại giữ nguyên thứ tự cũ. Thêm `when(!empty($data['last_message_from']), fn ($q) => $q->where('last_message_at', '>=', $data['last_message_from']))` và tương tự cho `last_message_to`.
- [ ] **Step 4:** `php artisan test --filter=MessengerContactSyncTest` → PASS; chạy `php artisan test` toàn bộ để chắc các test cũ (sync, phone) không bị ảnh hưởng.
- [ ] **Step 5: Filament** — trong `MessengerContactResource::table()`, thêm 2 cột sau `last_seen_at`: `TextColumn::make('sent_count')->label('Đã gửi (số lần)')->toggleable(isToggledHiddenByDefault: true)` và `TextColumn::make('last_sent_at')->label('Gửi gần nhất')->dateTime('d/m/Y H:i')->toggleable(isToggledHiddenByDefault: true)->placeholder('Chưa gửi')`. Hai cột hiển thị thuần, không logic — không cần test riêng.
- [ ] **Step 6:** Commit `feat(crm): filter unsent messenger contacts and show send stats`.
