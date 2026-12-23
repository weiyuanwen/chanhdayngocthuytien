# Messenger Contacts Sync Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Nhận danh sách hội thoại Messenger từ extension, lưu vào `messenger_contacts`, cho nhân viên nhập SĐT để nối với `customers`.

**Architecture:** Bảng `messenger_contacts` (FK `customer_id` nullable). Endpoint token-auth upsert theo `(facebook_account_name, conversation_id)`. Logic nối SĐT nằm ở một method model `MessengerContact::assignPhone()` dùng chung cho Filament.

**Tech Stack:** Laravel 13, Filament 5, PHPUnit 12 (sqlite :memory:), MySQL production.

**Spec:** `docs/superpowers/specs/2026-12-23-messenger-contacts-sync-design.md`

## Global Constraints
- Sync không bao giờ ghi `phone` / `customer_id`.
- SĐT luôn qua `Customer::normalizePhone()`; hợp lệ khi khớp `/^\d{9,15}$/`.
- Khách mới từ Messenger: `name = contact_name`, `acquisition_channel = 'facebook'`.
- Token: `config('services.messenger.sync_token')` ← `MESSENGER_SYNC_TOKEN`; thiếu → 503, sai → 401.
- Lô tối đa 500 contacts; route throttle `120,1` như nhóm `thong-bao-zalo`.
- Quyền: `AdminPermission` key `messenger-contacts` => `['admin', 'sales', 'support']`.

## Review Focus
- SĐT trùng một khách đã bị ẩn (soft-deleted): `customers.phone` unique gồm cả bản ghi đã xoá → phải tìm `withTrashed()`, khôi phục và nối, không tạo mới (test ở Task 1).
- Cùng `conversation_id` lặp trong một lô: không được lỗi unique, đếm 1 lần (test ở Task 2).
- Quét lại sau khi đã nhập SĐT: `phone`/`customer_id` giữ nguyên (test ở Task 2).
- `conversation_url` trỏ ngoài facebook.com hoặc khác ID: 422 (test ở Task 2).
- Nhập SĐT rác (`abc`, 5 số): báo lỗi validate, không đổi liên kết (test ở Task 3).

---

### Task 1: Bảng, model, logic nối SĐT

**Files:**
- Create: `backend/database/migrations/2026_12_23_000100_create_messenger_contacts_table.php`
- Create: `backend/app/Models/MessengerContact.php`
- Modify: `backend/app/Models/Customer.php` (thêm quan hệ)
- Test: `backend/tests/Feature/MessengerContactPhoneTest.php`

**Interfaces:**
- Produces: `MessengerContact` (fillable: facebook_account_name, conversation_id, contact_name, conversation_url, first_seen_at, last_seen_at; casts datetime; `belongsTo customer`; SoftDeletes); `MessengerContact::assignPhone(?string $phone): void`; `Customer::messengerContacts(): HasMany`.

- [ ] **Step 1: Write failing tests** — `test_phone_links_existing_customer_without_renaming` (Customer 'Chị Lan' 0901234567; assignPhone('+84 901 234 567') → customer_id = khách đó, tên vẫn 'Chị Lan', phone '0901234567'); `test_phone_creates_customer_when_missing` (tạo Customer name = contact_name, acquisition_channel 'facebook'); `test_blank_phone_unlinks` (phone null, customer_id null, khách không bị xoá); `test_phone_matching_hidden_customer_restores_it` (Customer bị delete() → được restore và nối, `Customer::withTrashed()->count()` vẫn 1).
- [ ] **Step 2:** `php artisan test --filter=MessengerContactPhoneTest` → FAIL (class not found).
- [ ] **Step 3:** Migration theo bảng trong spec (unique cặp, index phone, `foreignId('customer_id')->nullable()->constrained()->nullOnDelete()`, softDeletes). Model + `assignPhone`: normalize; rỗng → null cả hai; ngược lại `Customer::withTrashed()->firstOrCreate(['phone'=>…], ['name'=>contact_name,'acquisition_channel'=>'facebook'])`, restore nếu trashed, lưu phone + customer_id.
- [ ] **Step 4:** chạy lại → PASS.
- [ ] **Step 5:** Commit `feat(crm): add messenger contacts table and phone linking`.

### Task 2: Endpoint sync

**Files:**
- Create: `backend/app/Http/Controllers/Api/MessengerContactSyncController.php` (invokable)
- Modify: `backend/routes/api.php`, `backend/config/services.php` (`'messenger' => ['sync_token' => env('MESSENGER_SYNC_TOKEN')]`), `backend/.env.example`
- Test: `backend/tests/Feature/MessengerContactSyncTest.php`

**Interfaces:**
- Consumes: `MessengerContact` (Task 1).
- Produces: `POST /api/messenger/contacts/sync` → `{created:int, updated:int}`.

- [ ] **Step 1: Write failing tests** — `test_requires_configured_token` (no config → 503; sai token → 401); `test_creates_then_updates_without_touching_phone` (lần 1 created=2; gán phone cho 1 bản; lần 2 đổi tên → created=0 updated=2, tên mới, phone/customer_id giữ nguyên, first_seen_at giữ); `test_duplicate_ids_in_batch_count_once`; `test_rejects_foreign_url_and_oversized_batch` (url `https://evil.test/messages/t/1` → 422; url ID khác conversation_id → 422; 501 contacts → 422).
- [ ] **Step 2:** chạy → FAIL (404).
- [ ] **Step 3:** Validate (`facebook_account_name` required string max 255; `contacts` required array max 500; `contacts.*.conversation_id` regex `/^\d{1,32}$/`; `contact_name` required max 255; `conversation_url` phải bằng `https://www.facebook.com/messages/t/{id}` — kiểm trong closure rule). Khử trùng theo id (giữ bản cuối), trong `DB::transaction` tìm bản có sẵn bằng `whereIn`, tạo/cập nhật từng bản. Route `Route::post('/messenger/contacts/sync', …)->middleware('throttle:120,1')`.
- [ ] **Step 4:** chạy → PASS.
- [ ] **Step 5:** Commit `feat(crm): add messenger contacts sync endpoint`.

### Task 3: Filament "Khách Messenger" + lịch sử trên trang khách

**Files:**
- Create: `backend/app/Filament/Resources/MessengerContacts/MessengerContactResource.php`, `ListMessengerContacts.php`, `EditMessengerContact.php`
- Create: `backend/app/Filament/Resources/Customers/CustomerMessengerContacts.php` (TableWidget như `CustomerOrders`)
- Modify: `backend/app/Support/AdminPermission.php`, `backend/app/Filament/Resources/Customers/EditCustomer.php` (footer widgets)
- Test: `backend/tests/Feature/AdminMessengerContactsTest.php`

**Interfaces:**
- Consumes: `MessengerContact::assignPhone()`, `Customer::messengerContacts()`.

- [ ] **Step 1: Write failing tests** — `test_editor_cannot_access` (role editor → list 403); `test_support_sets_phone_and_links_customer` (Livewire EditMessengerContact fillForm phone '0901234567' → save → customer_id set); `test_invalid_phone_rejected` (`abc` → hasFormErrors phone, customer_id không đổi); `test_customer_page_lists_conversations` (Livewire CustomerMessengerContacts record=khách → assertCanSeeTableRecords).
- [ ] **Step 2:** chạy → FAIL.
- [ ] **Step 3:** Resource slug `khach-messenger`, nhóm 'Khách hàng', không có create; bảng: contact_name (search), facebook_account_name, conversation_url (link mở tab mới), phone (search), customer.name, last_seen_at (sort desc mặc định); filter TernaryFilter có SĐT. Form chỉ `phone` (tel, nullable, validate sau normalize `/^\d{9,15}$/`). Edit page: `handleRecordUpdate` gọi `assignPhone`.
- [ ] **Step 4:** chạy → PASS, rồi `php artisan test` toàn bộ → PASS.
- [ ] **Step 5:** Commit `feat(crm): add messenger contacts admin`.
