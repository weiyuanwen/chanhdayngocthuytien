# Quy tắc nhập dữ liệu đơn hàng

Áp dụng cho MỌI cách đưa đơn hàng vào hệ thống: nhập Excel/CSV, lệnh artisan, API, script hay SQL.

## Nhà xe và người giao

Cột "Nhà xe" trong file nguồn thường lẫn tên xe, người giao và ghi chú. Luôn tách trước khi lưu:

1. **Nhiều tên trong một ô thì chỉ tính cho tên đầu tiên.** Tên cách nhau bằng `,` `;` `/` `&` hoặc chữ "hoặc". "Ngọc, Tâm" là đơn của Ngọc. Áp dụng cho người giao, nhà xe và nhân viên lên đơn.
2. **Người giao** lưu ở `orders.deliverer_id`, dùng chung danh sách Nhân viên (`staff_members`). Không tạo người giao trong bảng `carriers`.
   Hiện có: Anh Ngọc, Tâm, Tiến, Thuý Vân, Thành, Bé Em, Bi Tùng. "A.ngọc Giao", "Anh Ngọc", "A Ngọc Chở" là cùng một người.
   **Mỗi nhân viên chỉ có một tên.** Không tạo nhân viên kiểu "Tâm, Ngọc"; đơn ghi như vậy tính cho Tâm và gộp vào nhân viên Tâm đã có.
3. **Đơn do người mình giao** thì để trống nhà xe.
4. **Trực Tiếp, Công Ty, Đã Giao, Tự Giao** là "Công Ty Giao", để trống người giao.
5. **Khách tự lấy, tự chở** dưới mọi cách ghi là "Tự Lấy".
6. **Anh Bảy là nhà xe**, không phải người giao.
7. **Giữ tên gốc** để đối chiếu, trong `import_values` hoặc `carrier_raw`.
8. **Tên lạ hoặc không rõ là người hay xe: hỏi người dùng**, không tự đoán hay tự gộp.

## Cách làm

- Quy tắc nằm trong `backend/app/Support/DeliveryNames.php`. Code nhập đơn phải gọi `DeliveryNames::split()` cho nhà xe và `DeliveryNames::staff()` cho nhân viên lên đơn; không viết lại logic ở nơi khác.
- Có người giao mới hoặc cách ghi sai mới: thêm vào `PEOPLE` hoặc `CARRIERS` trong file đó, kèm một dòng trong `NormalizeCarriersTest`.
- Nếu dữ liệu đã vào mà chưa qua quy tắc (ví dụ nhập bằng SQL): chạy `php artisan orders:normalize-carriers` để xem trước, rồi thêm `--apply` để lưu.
- Trước khi ghi vào production: sao lưu database, chạy thử và cho người dùng xem kết quả.
