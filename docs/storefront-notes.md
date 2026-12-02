# Ghi chú vận hành website Ngọc Thủy Tiên

Cập nhật 02/12/2026. Ghi chú này tập hợp các quyết định cần giữ khi sửa frontend và các việc chưa xác nhận trên production.

## Tính năng và quy ước

- Frontend Next.js, backend Laravel và Filament, database MySQL. Giữ tiếng Việt tự nhiên, font Be Vietnam Pro và thao tác dễ đọc, dễ chạm trên điện thoại.
- Logo mobile nằm giữa, dùng biểu tượng N. Tên nhà vườn màu đỏ và khẩu hiệu “Giống tốt, mùa bội thu” nằm bên trái. Bấm logo về `/`.
- Menu cây giống có bốn giống NTT ONE, NTT GOLD, Đài Nông 1, SUMMIT. Dùng giá bán, giá gốc và quy cách do backend cung cấp. Dải chéo GIẢM GIÁ chỉ hiện khi giá cũ cao hơn giá bán.
- Form đặt hàng trang chủ và giỏ hàng bỏ ô email. Tỉnh/thành và quận/huyện cùng hàng, sau đó chọn xã/phường. Danh mục cũ ưu tiên năm tỉnh Tây Nguyên, có “Tỉnh khác” và nhập địa chỉ đầy đủ. Nhãn “Địa chỉ cũ trước sáp nhập”. Dropdown đọc từ `address_units` qua backend.
- Footer dùng chung ở layout. Bảo trì và lỗi toàn trang có footer rút gọn. Khi thêm route, tránh chèn trùng footer. Tài liệu HTML trong `public` không đi qua layout Next.js.
- Hai video nền tắt tiếng, phát chậm, lặp và chỉ tải khi vào vùng xem. Với YouTube, dùng ảnh xem trước và tải trình phát khi bấm.
- Danh sách `/bai-viet` đã thiết kế 4 cột từ 1200 px, ít cột hơn trên màn hình nhỏ. Kiểm tra riêng các route bài viết sau khi đổi bố cục hoặc nhập dữ liệu.
- `/dang-ky-dai-ly` là trang form gọn, ưu tiên mobile. Email và số điện thoại bắt buộc, bỏ ô tỉnh, đồng ý nhận email quảng cáo mặc định bỏ chọn.
- Giữ sitemap, robots.txt, canonical và metadata chia sẻ nhất quán với tên miền chính. GA4 dùng `NEXT_PUBLIC_GA4_ID`. Không đưa tên, số điện thoại hoặc email vào analytics.

## Việc cần theo dõi

- **Ảnh trong rich text trang chính sách thanh toán:** HTML production có ảnh nhưng URL `/storage/static-pages/…` trả 403. Bản sửa Laravel có route ảnh dành riêng với kiểm tra tên tệp và MIME. Đã kiểm tra đăng ký route và đổi URL trên local. Cần xác minh ảnh thật sau khi triển khai backend lên production.
- **Đăng ký đại lý:** Form hiện là bản xem thử. Cần tích hợp nơi lưu hồ sơ thật trước khi chạy quảng cáo. Chỉ đo chuyển đổi sau khi máy chủ báo đã lưu.
- **Frontend local reload liên tục:** Từng quan sát Next dev biên dịch lặp. Chuyển cache cũ ra khỏi thư mục frontend, khởi động lại và theo dõi xác nhận trang ổn định trong lượt kiểm tra. Nguyên nhân gốc chưa được khẳng định.
- **SEO:** Báo cáo local trước đó phát hiện các trang cũ trùng title, phần bài viết trùng mô tả trang chủ và một số trang thiếu ảnh chia sẻ. Rà lại trên bản triển khai mới trước khi coi các mục đã xử lý.

Xem thêm [hướng dẫn local](../README.md), [QA đặt hàng](../COMMERCE-QA.md), [QA điều hướng](../NAVIGATION-QA.md) và [QA chuyển động](../MOTION-QA.md).
