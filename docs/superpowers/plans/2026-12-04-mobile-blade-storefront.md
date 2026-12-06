# Kế hoạch trang mobile Ngọc Thủy Tiên bằng Blade

**Mục tiêu** — Khi mở `https://m.chanhdayngocthuytien.vn/`, khách xem được giống cây, gọi/Zalo hoặc gửi yêu cầu tư vấn. Trang chủ Laravel dùng giao diện này thay cho view `welcome`.

**Kiến trúc** — Blade render danh mục phía máy chủ, Tailwind 4 biên dịch bằng Vite hiện có, JavaScript xử lý hộp thoại và gọi API cùng origin. Dùng chung truy vấn danh mục với API để đồng bộ dữ liệu Filament và tránh gọi HTTP vòng về chính Laravel.

## Thiết kế theo ảnh

| Khu vực | Bố cục và hành vi |
| --- | --- |
| Header | Logo và tên vườn bên trái. Gọi, Zalo và menu bên phải. Menu dẫn tới danh mục, hướng dẫn và liên hệ. |
| Hero | Tiêu đề “Chọn giống chanh dây phù hợp cho vườn của bạn”, ảnh trái chanh dây bên phải, nền kem chuyển xanh nhẹ để giữ tương phản. Dải ba mục vườn ươm, hỗ trợ kỹ thuật, giao cây dùng nội dung đã xác nhận. |
| Danh mục | Tối đa bốn giống ưu tiên, lưới hai cột khi đủ chỗ. Ảnh ngang, tên giống, đặc điểm ngắn, giá đ/cây và nút vàng “Đăng ký tư vấn”. Tên, ảnh và giá lấy từ danh mục thật. Chỉ dùng chữ “Từ” khi giá là giá khởi điểm. |
| Hướng dẫn và liên hệ | Ba bước chọn giống, điền thông tin, vườn ươm gọi xác nhận. Khối hỗ trợ cho khách chưa biết chọn giống. Thanh dưới cố định gồm Gọi ngay, Zalo, Đặt tư vấn. Chừa khoảng cuộn theo chiều cao thanh và safe area. |
| Hộp thoại | Nền trang tối đi, thẻ trắng bo tròn. Khi mở từ thẻ giống, đầu form có ảnh, tên, giá giống đã chọn. Khi mở từ thanh dưới, cho phép chọn giống hoặc chọn “Chưa biết chọn giống”. Họ tên, số điện thoại, khu vực trồng, số lượng bắt buộc. Ghi chú tùy chọn. Nút vàng gửi form, cuối hộp thoại có Gọi và Zalo. |

Dùng Be Vietnam Pro theo nhận diện hiện có, tiêu đề xanh đậm, giá xanh lá, nút chính vàng và Zalo xanh dương. Thiết kế theo khổ 390 px, kiểm ở 320, 360, 430 và 768 px. Khi tên giống dài hoặc lưới hai cột quá chật, cho xuống dòng hoặc chuyển một cột. Vùng chạm tối thiểu 44 px. Hộp thoại cuộn được khi bàn phím mở, hỗ trợ Escape và trả focus về nút mở.

## Dữ liệu và hợp đồng API

- **Danh mục** — `GET /api/products` hiện trả giống đang hoạt động theo `sort_order`, gồm `id`, `name`, `slug`, `description`, `price`, `image_url` và các trường mở rộng. Trích truy vấn dùng chung và lấy tối đa bốn cây giống trên trang chủ. Xác nhận phạm vi danh mục theo `category` trước khi bật. Ảnh lỗi hoặc thiếu dùng fallback, danh mục rỗng vẫn hiển thị liên hệ. Nội dung, tên và giá trong ảnh tham chiếu không dùng làm dữ liệu sản xuất.
- **Địa chỉ** — Tải `GET /api/address/current/provinces` khi mở form và `GET /api/address/current/provinces/{province}/wards` khi chọn tỉnh/thành. Dùng tỉnh/thành và xã/phường theo bộ hiện hành. Xóa xã/phường cũ khi đổi tỉnh, bỏ phản hồi đến muộn nếu khách đã đổi lựa chọn, và cho tải lại nếu lỗi.
- **Tư vấn** — Gửi JSON tới `POST /api/consultations` với `Accept: application/json`. Gửi `customer_name`, `phone`, `topic: seedling`, `request_id` dạng UUID và `message` tối đa 2.000 ký tự. Ghép tên và mã giống nếu có, tên khu vực, số lượng cây và ghi chú vào `message` để hồ sơ vẫn vào mục Tư vấn của Filament. Kiểm tra trường bắt buộc và số lượng nguyên dương trên form. Phạm vi dự kiến giữ nguyên schema. Nếu sau này cần lọc/báo cáo số lượng và khu vực, thiết kế trường có cấu trúc riêng.
- **Phản hồi** — Vô hiệu hóa nút khi đang gửi. Hiện mã `request_number` sau 201 hoặc 200 do gửi lại. Giữ nguyên UUID và dữ liệu khi thử lại sau lỗi mạng. Sinh UUID mới khi khách sửa dữ liệu cho lần gửi mới. Xử lý 422 theo trường, 429 bằng thông báo chờ và 409 với thông báo mã gửi đã được dùng cho dữ liệu khác. Giữ bản nháp khi lỗi.
- **Liên hệ** — Kiểm tra số điện thoại và đích Zalo đang dùng trên storefront trước khi đưa vào cấu hình Laravel. Dùng liên kết `tel:` và URL Zalo cấu hình được.

## Các bước triển khai

- [ ] **Đổi route và chia sẻ danh mục.** Trong `backend/routes/web.php`, chuyển GET `/` sang `MobileHomeController`. Thêm truy vấn danh mục công khai dưới `backend/app/Support/` và dùng lại ở `Api/ProductController.php`. Kiểm tra GET `/` trả giao diện mới, API giữ đúng dữ liệu công khai và thứ tự, sản phẩm tắt không xuất hiện, và admin vẫn truy cập được.
- [ ] **Dựng giao diện.** Thêm `backend/resources/views/mobile/home.blade.php` và các thành phần Blade cho thẻ giống, hộp thoại, thanh hành động. Dùng entry CSS/JS của Vite hiện có, tài nguyên thương hiệu thật và ảnh danh mục. Kiểm tra giao diện danh mục đầy đủ, danh mục rỗng, giá dài, ảnh lỗi và độ đọc được ở 320–430 px.
- [ ] **Nối form.** Thêm mô-đun `backend/resources/js/mobile-consultation.js`, nối địa chỉ, sản phẩm được chọn, kiểm tra form, UUID và phản hồi API. Chạy `php artisan test --filter=ConsultationSubmissionTest` và kiểm thử trình duyệt trên cơ sở dữ liệu thử. Xác nhận mỗi lần gửi hợp lệ tạo một hồ sơ và gửi lại cùng UUID nhận đúng mã.
- [ ] **Chuẩn bị triển khai.** Chạy `npm ci`, `npm run build`, `php artisan route:list` và test liên quan trong `backend/`. Trỏ DNS `m` về origin Laravel qua cấu hình proxy phù hợp, thêm virtual host dùng document root `backend/public`, cấp HTTPS và kiểm tra Vite manifest cùng tài nguyên ảnh.
- [ ] **Xác minh điều hướng mobile.** Coi `m` là một địa chỉ truy cập trực tiếp trong giai đoạn đầu. Nếu cần tự chuyển từ domain chính, triển khai ở lớp phục vụ domain chính sau khi staging đạt. Giới hạn ban đầu cho trang chủ trên mobile, giữ query/UTM, có lựa chọn quay lại bản đầy đủ, tránh vòng lặp và kiểm tra cache thiết bị. Rà soát canonical trước khi mở lập chỉ mục để hai trang chủ không cạnh tranh. Xác minh GET trang, assets, địa chỉ và gửi form cùng origin trên staging trước khi đổi DNS production.

## Trạng thái

Đã đối chiếu mã nguồn cục bộ. Cần xác minh danh sách bốn giống được ưu tiên, ảnh thương hiệu, cấu hình liên hệ và hạ tầng DNS/TLS trước khi triển khai. Kế hoạch giả định truy cập trực tiếp qua `m` trước và coi chuyển hướng tự động từ domain chính là bước cấu hình riêng.
