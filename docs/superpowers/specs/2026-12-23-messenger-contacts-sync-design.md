# Đồng bộ khách Messenger vào CRM (thiết kế)

## Mục đích
Extension `n-messenger-crm` quét danh sách hội thoại Messenger của profile Chanh Dây và đẩy lên backend. Ban đầu chỉ có link Facebook; nhân viên bổ sung số điện thoại sau. Số điện thoại là khoá nối hội thoại Messenger với khách hàng hiện có (`customers`), từ đó gom đơn hàng, cuộc gọi và hội thoại của cùng một người thành một cây:

```
Customer (phone, unique)
 ├── MessengerContact (nhiều; theo từng profile FB)
 ├── Order
 └── CustomerCall
```

## Mục tiêu / không làm
- Có: endpoint sync thêm mới hoặc cập nhật theo lô; màn Filament "Khách Messenger" để xem và nhập SĐT; nhập SĐT thì nối vào khách có sẵn hoặc tạo khách mới.
- Không: extension gửi SĐT; đọc nội dung tin nhắn; gom Zalo/kênh khác (để sau, có thể nâng lên bảng `customer_identities`).
- Chống mục tiêu: lần quét sau ghi đè hoặc xoá SĐT / liên kết khách đã nhập; tạo khách trùng SĐT.

## Hướng đã chọn
Đã cân nhắc 3 hướng:
1. **Bảng riêng `messenger_contacts` + `customer_id`.** Đã chọn.
2. Thêm cột FB vào `customers`. Bỏ, vì `customers` coi SĐT là bắt buộc, khách thiếu SĐT bị đánh dấu "vãng lai", và mỗi khách chỉ giữ được một link FB.
3. Bảng chung `customer_identities`. Bỏ ở thời điểm này, vì hiện chỉ có một kênh.

## Database
Bảng `messenger_contacts`:

| cột | kiểu | ghi chú |
|---|---|---|
| id | bigint | |
| facebook_account_name | string(255) | profile FB đã quét |
| conversation_id | string(32) | ID số trong `/messages/t/{id}` |
| contact_name | string(255) | |
| conversation_url | string(255) | |
| phone | string(30) null | đã chuẩn hoá bằng `Customer::normalizePhone` |
| customer_id | FK customers null, nullOnDelete | |
| first_seen_at, last_seen_at | timestamp | |
| timestamps, softDeletes | | |

- Unique: `(facebook_account_name, conversation_id)`.
- Index: `phone`, `customer_id`.

## API
`POST /api/messenger/contacts/sync`
- **Xác thực:** Bearer token so sánh `hash_equals` với `config('services.messenger.sync_token')`, lấy từ `MESSENGER_SYNC_TOKEN`. Chưa cấu hình thì trả 503, sai token thì 401. Theo mẫu của `NotificationBridgeController`.
- **Dữ liệu gửi lên:** `{ facebook_account_name, contacts: [{ conversation_id, contact_name, conversation_url }] }`, tối đa 500 dòng mỗi lô.
  - `conversation_id` chỉ gồm chữ số.
  - `conversation_url` phải là `https://www.facebook.com/messages/t/{conversation_id}`.
- **Xử lý:** upsert theo cặp unique. Bản ghi mới thì đặt `first_seen_at` và `last_seen_at`. Bản ghi đã có chỉ cập nhật `contact_name`, `conversation_url`, `last_seen_at`. **Không bao giờ chạm `phone` / `customer_id`.**
- **Trả về:** `{ created, updated }`. Extension đã đọc đúng hai trường này.

## Filament
Resource "Khách Messenger", nhóm "Khách hàng", quyền `AdminPermission` key `messenger-contacts` cho admin, sales, support.
- **Danh sách:** tên, profile FB, link hội thoại, SĐT, khách đã nối, lần thấy gần nhất. Có lọc theo đã/chưa có SĐT.
- **Sửa:** chỉ cho sửa `phone`. Khi lưu:
  - Chuẩn hoá số.
  - Rỗng thì gỡ liên kết (`customer_id = null`).
  - Có số thì nối vào `Customer` có cùng SĐT nếu đã tồn tại, không đổi tên khách. Nếu chưa có thì tạo khách mới với `name = contact_name`, `acquisition_channel = 'facebook'` (giá trị có sẵn trong `Order::CHANNELS`).
- Trang khách hàng hiện có thêm danh sách hội thoại Messenger qua quan hệ `Customer::messengerContacts()`.

## Phần để người làm tự quyết
Tên class và file, bố cục form và bảng Filament, cách viết test (feature test: sync tạo/cập nhật/giữ phone, token 401/503, nhập SĐT nối/tạo khách).
