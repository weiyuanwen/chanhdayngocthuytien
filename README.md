# Ngọc Thủy Tiên — website nhà vườn

Monorepo giới thiệu nhà vườn và cây giống chanh dây, nhận yêu cầu đặt hàng để CSKH gọi xác nhận trước khi gửi COD.

## Cấu trúc

- `frontend/` — Next.js, TypeScript, CSS thiết kế riêng (không cần Tailwind utility compiler; build production dùng Webpack đã kiểm thử Lighthouse)
- `backend/` — Laravel API, Filament Admin, MySQL

## Chạy local

Yêu cầu Node.js 22+, PHP 8.4+, Composer 2+, MySQL 8+, npm.

```sh
# Backend
cd backend
cp .env.example .env
# Tạo database và tài khoản MySQL riêng cho ứng dụng
mysql -u root -e "CREATE DATABASE chanhdayngocthuytien CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE USER 'ntt_app'@'localhost' IDENTIFIED BY 'change-this-local-password'; GRANT ALL PRIVILEGES ON chanhdayngocthuytien.* TO 'ntt_app'@'localhost';"
# Đặt DB_PASSWORD trong .env khớp với mật khẩu ở lệnh trên
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000

# Tạo tài khoản quản trị một lần
php artisan make:filament-user
# Cấp quyền admin rõ ràng cho email vừa tạo
php artisan admin:access admin@example.com grant

# Frontend (terminal khác)
cd frontend
npm install
cp .env.local.example .env.local
npm run dev
```

- Website: <http://localhost:3000>
- API: <http://127.0.0.1:8000/api/products>, <http://127.0.0.1:8000/api/articles>
- Quản trị Filament: <http://127.0.0.1:8000/admin>

API nhận đơn `POST /api/orders`; trạng thái ban đầu là `pending_confirmation`. Giá lấy từ bản ghi sản phẩm trong MySQL, không tin giá do trình duyệt gửi lên. CSKH xác nhận đơn và phí vận chuyển trước khi gửi COD.

Danh mục trong Filament có **Cây giống**, **Phân bón** và **Vật tư**. Trang công khai chỉ hiển thị sản phẩm đã có dữ liệu trong catalog; khi chưa có thông tin xác thực về phân bón/vật tư, khách được hướng dẫn gọi CSKH.

## Thông tin và hình ảnh tham khảo

Thông tin thương hiệu, liên hệ, danh mục giống, giá tham khảo, tiêu đề bài viết và ảnh đang được dẫn trực tiếp từ website chính thức [chanhdayngocthuytien.vn](https://chanhdayngocthuytien.vn/). Ảnh nội dung công khai đã được migrate vào repository; nguồn gốc được ghi trong inventory. Giá có thể thay đổi; hãy xác nhận quy cách, số lượng và phí vận chuyển với CSKH. Trước khi triển khai công khai, xác nhận quyền sử dụng nội dung và ảnh với chủ website.

## Ghi chú bảo mật

Không commit `.env`, thông tin kết nối database hoặc tài khoản quản trị. Đổi mật khẩu, khóa CORS theo domain thật, tắt debug và cấu hình HTTPS trước khi triển khai production.

### Dữ liệu địa chỉ nhận hàng

Trong thư mục `backend`, chạy:

```sh
php artisan migrate
php artisan addresses:import
```

Lệnh nhập dùng JSON tỉnh đính kèm làm trang đầu và lấy các trang còn lại,
huyện và xã từ [API tinhthanhpho.com](https://tinhthanhpho.com/api-docs).
Đây là danh mục địa chỉ trước 1/7/2025. Nếu API giới hạn truy cập, cần
cho phép IP của máy chạy lệnh với nhà cung cấp rồi chạy lại. Các trang
đã tải hợp lệ được lưu tạm một ngày.

Laravel phục vụ danh sách qua `/api/address/provinces`,
`/api/address/provinces/{province}/districts` và
`/api/address/districts/{district}/wards`. Frontend dùng cùng
`API_BASE_URL` như API đơn hàng.
