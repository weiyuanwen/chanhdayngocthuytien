# Gửi thông báo website qua Zalo Bot Platform (thiết kế)

## Mục đích
Thay đường gửi thông báo Zalo hiện tại (Pusher đánh thức máy Mac → `tools/zalo-bridge` → `zalo-agent-cli`, API Zalo không chính thức, đăng nhập tài khoản cá nhân qua QR) bằng cách Laravel gọi thẳng Zalo Bot Platform chính thức (`bot.zaloplatforms.com`) khi có đơn hàng, yêu cầu tư vấn hoặc đăng ký nhận tin mới. Bỏ rủi ro khoá tài khoản cá nhân và không cần máy nào chạy 24/7.

## Mục tiêu / không làm
- Có: `PublishWebsiteNotification` gọi Zalo Bot API (`sendMessage`) để gửi tin vào nhóm Zalo đã có bot, ngay trong job, không qua trung gian.
- Có: trang Filament "Thông báo Zalo" thêm cấu hình Bot Token + Chat ID nhóm, nút gửi thử.
- Không: không xoá Pusher / `tools/zalo-bridge` / `NotificationBridgeController` — giữ nguyên trong repo làm dự phòng, chỉ không còn là đường gửi chính.
- Không: không dựng webhook nhận tin từ Zalo (thông báo là một chiều website → nhóm, không cần nhận lại).
- Chống mục tiêu: không được gửi trùng một thông báo nhiều lần khi Bot API báo thành công; không được để lộ Bot Token ra ngoài (log, response, frontend).

## Ràng buộc đã biết (tra tài liệu Zalo Bot Platform)
- `POST https://bot-api.zaloplatforms.com/bot<TOKEN>/sendMessage`, body JSON `{chat_id, text}` (text 1–2000 ký tự), trả về `{ok: true, result: {...}}` khi thành công.
- Không có API tra `chat_id` theo số điện thoại hay tên nhóm. `chat_id` của nhóm phải lấy thủ công một lần: nhắn gì đó có nhắc `@tên bot` trong nhóm, rồi gọi `getUpdates` bằng curl để đọc `chat.id` — việc này làm ngoài code, không cần endpoint hay migration riêng.
- Mỗi lần gọi `sendMessage` tính vào hạn mức tháng của bot (không rõ con số) — không cần xử lý đặc biệt trong code, chỉ log khi thất bại để còn thấy nếu có.

## Hướng đã chọn
Đã bàn 3 hướng với người dùng:
1. **Gọi thẳng Bot API từ Laravel job, giữ Pusher/Mac bridge trong repo nhưng không chạy.** Đã chọn.
2. Giữ nguyên Pusher + máy Mac, chỉ đổi adapter cuối sang gọi Bot API. Bỏ — vẫn phải canh máy Mac chạy, không cần thiết vì Bot API gọi thẳng từ server được.
3. Dựng webhook chính thức để nhận tin từ nhóm. Bỏ ở giai đoạn này — chưa có nhu cầu bot nhận/trả lời, có thể làm sau nếu cần.

## Cấu hình
`NotificationBridgeSetting.secrets` (JSON mã hoá sẵn có, không cần migration) thêm 2 khoá:
- `zalo_bot_token` — Bot Token dạng `12345689:abc-xyz`.
- `zalo_chat_id` — chat_id của nhóm, lấy thủ công như trên.

Khi `enabled = true`, bắt buộc phải có `zalo_bot_token` và `zalo_chat_id` (thay vì bắt buộc đủ thông tin Pusher như trước). Thông tin Pusher (app_id/app_key/cluster/pusher_secret/mac_token) trở thành tuỳ chọn, không bắt buộc nữa, nhưng vẫn lưu và dùng được cho nút test Pusher cũ nếu cần.

## Luồng gửi
1. `WebsiteNotificationPublisher::record()` tạo `WebsiteNotification` và dispatch `PublishWebsiteNotification` — giữ nguyên, không đổi.
2. `PublishWebsiteNotification::handle()`:
   - Bỏ qua nếu đã `delivered_at`, đã `cancelled_at`, hoặc `setting->enabled` false — giữ nguyên điều kiện cũ.
   - Lấy dữ liệu bản ghi (đơn hàng / tư vấn / newsletter) — tái dùng logic đang có trong `NotificationBridgeController::show()`, tách thành một hàm dùng chung để hai nơi không lặp code.
   - Build nội dung tiếng Việt bằng `ZaloMessageFormatter::format(string $event, array $record): string` — port logic đang có trong `tools/zalo-bridge/message-format.mjs` sang PHP, giữ nguyên định dạng (emoji, nhãn trạng thái đơn, dòng SĐT/tỉnh/nội dung...).
   - Gọi `ZaloBotClient::send(string $text): bool` — `Http::asJson()->post(...)`, trả `true` khi response `ok === true`.
   - Thành công: `update(['delivered_at' => now()])`. Thất bại: `Log::warning(...)`, giữ nguyên để lệnh `notifications:retry-website` (đã có, chạy theo lịch) gửi lại.
3. Không còn bước `published_at` trung gian cho đường Bot API (đó là trạng thái "Pusher đã nhận, Mac chưa xác nhận" của kiến trúc cũ, không còn ý nghĩa khi gọi thẳng và biết kết quả ngay).

## Trang Filament "Thông báo Zalo"
- Thêm `TextInput` cho `zalo_bot_token` (password, revealable) và `zalo_chat_id`.
- Thêm nút "Gửi thử qua Bot Zalo" gọi `ZaloBotClient::send()` với một câu thử, báo thành công/thất bại bằng `Notification`.
- Đổi điều kiện validate khi lưu: bắt buộc `zalo_bot_token` + `zalo_chat_id` khi `enabled = true`; bỏ bắt buộc với các trường Pusher.
- Giữ nguyên nút "Gửi thử qua Pusher đã lưu" và mọi hành vi Pusher hiện có.

## Những gì giữ nguyên, không đụng
- `tools/zalo-bridge/*`, `NotificationPusher`, `PusherFailure`, `NotificationBridgeController` (các route `/api/thong-bao-zalo/*`), bảng `website_notifications`, lệnh `notifications:retry-website` — không xoá, không sửa hành vi.
- Test hiện có của Mac bridge/Pusher (`tests/Feature/NotificationBridgeTest.php` các case liên quan `/api/thong-bao-zalo/*`, `testPusher`) — không đổi.

## Phần cần cập nhật test hiện có
- `test_admin_can_save_secrets_without_exposing_them_on_reload`: thêm `zalo_bot_token`, `zalo_chat_id` vào `fillForm` vì nay là bắt buộc khi `enabled = true`.
