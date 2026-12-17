# Cầu nối thông báo Zalo trên Mac

Backend tạo thông báo khi lưu đơn, yêu cầu tư vấn hoặc đăng ký nhận tin mới từ website. Số điện thoại đăng ký lại không tạo thông báo trùng. Pusher đánh thức cầu nối. Cầu nối lấy nội dung qua API xác thực và xác nhận sau khi công cụ Zalo gửi thành công. Khi mất mạng, cầu nối kiểm tra danh sách chờ mỗi phút.

## Backend

Chạy `php artisan migrate` sau khi triển khai mã. Cấu hình queue worker và Laravel scheduler chạy thường xuyên, ví dụ `php artisan queue:work` và cron chạy `php artisan schedule:run` mỗi phút. Cần giữ nguyên APP_KEY đã dùng để mã hóa dữ liệu.

Vào **Cài đặt chung → Thông báo Zalo**. Nhập App ID, App Key, App Secret, Cluster từ ứng dụng Pusher Channels. Tạo khóa cho Mac, mở hiển thị và sao chép khóa mới vào nơi lưu an toàn trước khi lưu. Bật thông báo, lưu rồi chọn **Gửi thử qua Pusher đã lưu**. Nút này xác nhận Pusher nhận sự kiện, chưa xác nhận Zalo gửi.

## Mac

Cài Node.js 20 trở lên. Trong thư mục này chạy `npm ci`, sao chép `.env.example` thành `.env` và điền URL backend HTTPS, App Key, Cluster và khóa Mac. Không nhập App Secret vào Mac.

`ZALO_SEND_COMMAND` là đường dẫn tuyệt đối tới chương trình chuyển tiếp tới công cụ Zalo đang có. Chương trình nhận một dòng JSON qua stdin với `notification_id` và `text`, gửi `text` vào nhóm đã cấu hình rồi thoát với mã 0 khi gửi thành công. Khi thất bại phải trả mã khác 0. Cần viết adapter theo công cụ Zalo thực tế trên Mac. Không đưa thông tin đăng nhập vào Git.

### Dùng zalo-agent-cli

Đã có adapter `zalo-agent-adapter.mjs` cho lệnh `zalo-agent --json msg send THREAD_ID TEXT -t 1`. Adapter chỉ xác nhận khi CLI trả mã tin nhắn. Không cần gửi khóa đăng nhập Zalo cho backend.

Trong `.env` đặt thêm các giá trị sau, dùng đường dẫn tuyệt đối thực tế trên Mac.

```env
ZALO_SEND_COMMAND=/duong/dan/toi/tools/zalo-bridge/zalo-agent-adapter.mjs
ZALO_AGENT_BIN=/duong/dan/toi/zalo-agent
ZALO_GROUP_ID=ID_NHOM_ZALO
```

Chạy `command -v zalo-agent` để lấy đường dẫn CLI. Lấy ID nhóm qua `zalo-agent listen --json` khi có tin nhắn trong nhóm, rồi dừng lệnh listen trước khi chạy cầu nối. CLI tự đăng nhập bằng tài khoản đã lưu trên Mac. Tránh chạy nhiều phiên web cùng tài khoản. Công cụ dùng API Zalo không chính thức nên có rủi ro tài khoản bị hạn chế.

Có thể kiểm tra adapter bằng tin thử sau khi điền biến môi trường vào `.env`. Lệnh này gửi một tin thật tới nhóm đã chọn.

```bash
printf '%s\n' '{"notification_id":0,"text":"Tin thử kết nối website"}' | node --env-file=.env zalo-agent-adapter.mjs
```

Mã thoát 0 nghĩa là CLI trả mã tin nhắn. Kiểm tra tin trong nhóm trước khi bật cầu nối. Tránh chạy lại liên tục nếu kết quả gửi chưa rõ.

Chạy `node --env-file=.env bridge.mjs` từ thư mục này. Khi thấy kết nối Pusher thành công, bấm gửi thử ở admin và kiểm tra log Mac. Sau đó thử một đơn và một yêu cầu tư vấn thật ở môi trường thử nghiệm. Có thể dùng launchd để chạy nền sau khi xác nhận adapter hoạt động.

Giữ thư mục state riêng tư và chỉ chạy một tiến trình cho mỗi nhóm. Sổ trạng thái giảm gửi trùng khi API xác nhận bị lỗi. Nếu máy dừng đúng lúc Zalo đã gửi nhưng chưa ghi sổ, tin vẫn có thể bị gửi lại.
