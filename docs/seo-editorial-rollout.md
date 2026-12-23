# Triển khai bản biên tập SEO tháng 12

Bản cập nhật gồm 171 bài có thay đổi, 34 chuyển hướng và phần hiển thị nội dung từ API. Các bài chuyển sang nháp vẫn được giữ trong database. Dữ liệu không tự cập nhật khi chỉ pull code.

## Triển khai

1. Sao lưu database production và xác nhận có thể khôi phục. Lệnh áp dụng không thay thế bản sao lưu.
2. Triển khai backend và chạy các migration đang chờ theo quy trình hiện có, gồm migration chuẩn hóa số điện thoại công khai. Không chạy `migrate:fresh`.
3. Trong thư mục backend, kiểm tra trước:

   ```bash
   php artisan seo:apply-editorial-review
   ```

4. Nếu kiểm tra thành công, áp dụng:

   ```bash
   php artisan seo:apply-editorial-review --apply
   php artisan seo:apply-editorial-review
   ```

   Lần cuối phải báo 0 bài và 0 chuyển hướng. Lệnh dùng transaction, so sánh nội dung trước khi ghi và không ghi gì nếu phát hiện xung đột. Nếu có bài thiếu hoặc đã thay đổi, lệnh liệt kê các trường khác bản đã duyệt, chẳng hạn `content_blocks`, `seo_title` hoặc `body`. Đối chiếu bài đó với bản sao lưu và bản biên tập trước khi xử lý. Không ép ghi đè. Để xuất riêng các bản xung đột phục vụ đối chiếu, chạy `php artisan seo:export-editorial-conflicts`. Lệnh ghi tệp JSON vào `storage/app/private`, không thay đổi database. Tải và chia sẻ qua kênh riêng sau khi kiểm tra nội dung, rồi xóa bản xuất khi không còn cần.
5. Triển khai frontend cùng phiên bản. Nếu frontend tự triển khai từ GitHub, thực hiện bước database ngay khi backend mới sẵn sàng. Kiểm tra một bài chính trả 200 và URL cũ chuyển hướng tới bài chính. Cache JSON công khai có thể giữ dữ liệu tối đa khoảng 5 phút.
6. Nếu cần hoàn tác dữ liệu, khôi phục từ bản sao lưu đã tạo ở bước 1 theo quy trình vận hành, đồng thời hoàn tác phiên bản frontend tương ứng. Không chạy lại bản vá để hoàn tác.
