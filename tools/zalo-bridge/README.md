# Cầu nối thông báo Zalo trên Mac

Backend tạo thông báo khi lưu đơn hoặc yêu cầu tư vấn từ website. Pusher đánh thức cầu nối. Cầu nối lấy nội dung qua API xác thực và xác nhận sau khi công cụ Zalo gửi thành công. Khi mất mạng, cầu nối kiểm tra danh sách chờ mỗi phút.

## Backend

Chạy `php artisan migrate` sau khi triển khai mã. Cấu hình queue worker và Laravel scheduler chạy thường xuyên, ví dụ `php artisan queue:work` và cron chạy `php artisan schedule:run` mỗi phút. Cần giữ nguyên APP_KEY đã dùng để mã hóa dữ liệu.

Vào **Cài đặt chung → Thông báo Zalo**. Nhập App ID, App Key, App Secret, Cluster từ ứng dụng Pusher Channels. Tạo khóa cho Mac, mở hiển thị và sao chép khóa mới vào nơi lưu an toàn trước khi lưu. Bật thông báo, lưu rồi chọn **Gửi thử qua Pusher đã lưu**. Nút này xác nhận Pusher nhận sự kiện, chưa xác nhận Zalo gửi.

## Mac

Cài Node.js 20 trở lên. Trong thư mục này chạy `npm ci`, sao chép `.env.example` thành `.env` và điền URL backend HTTPS, App Key, Cluster và khóa Mac. Không nhập App Secret vào Mac.

`ZALO_SEND_COMMAND` là đường dẫn tuyệt đối tới chương trình chuyển tiếp tới công cụ Zalo đang có. Chương trình nhận một dòng JSON qua stdin với `notification_id` và `text`, gửi `text` vào nhóm đã cấu hình rồi thoát với mã 0 khi gửi thành công. Khi thất bại phải trả mã khác 0. Cần viết adapter theo công cụ Zalo thực tế trên Mac. Không đưa thông tin đăng nhập vào Git.

Chạy `node --env-file=.env bridge.mjs` từ thư mục này. Khi thấy kết nối Pusher thành công, bấm gửi thử ở admin và kiểm tra log Mac. Sau đó thử một đơn và một yêu cầu tư vấn thật ở môi trường thử nghiệm. Có thể dùng launchd để chạy nền sau khi xác nhận adapter hoạt động.

Giữ thư mục state riêng tư và chỉ chạy một tiến trình cho mỗi nhóm. Sổ trạng thái giảm gửi trùng khi API xác nhận bị lỗi. Nếu máy dừng đúng lúc Zalo đã gửi nhưng chưa ghi sổ, tin vẫn có thể bị gửi lại.
