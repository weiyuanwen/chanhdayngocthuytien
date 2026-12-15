<!-- BEGIN:nextjs-agent-rules -->

## This is NOT the Next.js you know

This version has breaking changes — APIs, conventions, and file structure may all differ from your training data. Read the relevant guide in `node_modules/next/dist/docs/` (resolved from this file's directory; in monorepos the `next` package may not be visible from the repo root) before writing any code. Heed deprecation notices.

This block is written and re-added by `next dev` — verify at `node_modules/next/dist/server/lib/generate-agent-files.js`. Removing it from a diff only re-creates the uncommitted change; committing it with your work keeps the tree clean.

<!-- END:nextjs-agent-rules -->

## Ghi nhớ dự án và quyết định đã chốt

- Website nhà vườn Ngọc Thủy Tiên; nội dung tiếng Việt phải hiển thị dấu ổn định. Dùng Google Font hỗ trợ tiếng Việt (Be Vietnam Pro) và shadcn/ui cho component giao diện.
- Giữ nhận diện xanh vườn `#24583E`, xanh lá `#7D9C54`, kem `#F5F3E9`, vàng đất `#C88B47`, than `#26312B`; thiết kế responsive cho desktop và mobile.
- Responsive đã chốt: tablet 641–1200px dùng menu thu gọn, lưới sản phẩm/video/footer 2 cột và chừa lề bên phải cho nút liên hệ cố định; mobile giữ lưới sản phẩm 2 cột, video dạng slide một video/lần. Kiểm tra tablet dọc/ngang, mobile và desktop; tránh tràn ngang và nội dung bị nút liên hệ che.
- Dùng logo/favicon và banner do người dùng cung cấp; thông tin, hình ảnh và nội dung sản phẩm/bài viết lấy từ website chính thức khi có nguồn. Không tự bịa dữ liệu.
- Banner có slide nhưng không có nút mũi tên hoặc play/pause. Nút vàng “Khám phá sản phẩm” nằm ở vị trí cũ trong thanh ngay dưới ảnh banner; chữ phải căn giữa cả ngang lẫn dọc bên trong nút. `Button asChild` gắn class lên thẻ `<a>` con, vì vậy CSS căn giữa cần đặt trực tiếp trên `.hero-order-button` (không dùng selector `.hero-order-button>a`). Không di chuyển nút lên giữa ảnh khi chỉ yêu cầu căn chữ.
- Nút “Đặt mua” có hình viên thuốc/bo tròn, không vuông. Không hiển thị dòng ghi chú giá tham khảo kèm link nguồn dưới sản phẩm; cũng bỏ các icon mũi tên/link `↗` ở những chỗ người dùng đã yêu cầu. Giữ giá sản phẩm và luồng yêu cầu đặt hàng để CSKH gọi xác nhận; COD chỉ xác nhận sau khi CSKH liên hệ.
- Mục trước đây là “PHÂN BÓN & VẬT TƯ NHÀ VƯỜN” được đổi thành “KINH NGHIỆM TRỒNG CHANH DÂY”. Desktop hiển thị 4 video YouTube theo lưới 2 cột × 2 hàng; mobile chỉ hiện 1 video mỗi lần, tự chuyển sau 8 giây khi section đang hiển thị và tạm dừng khi người xem tương tác với trình phát. Điều hướng thủ công trên mobile chỉ dùng mũi tên trước/sau, không hiện số pagination hoặc bộ đếm; đặt cụm mũi tên lệch trái để tránh thanh gọi cố định che mất vùng chạm. Video đầu tiên dùng ID do người dùng cung cấp; ba video còn lại lấy từ trang Video Kỹ Thuật chính thức. Không khôi phục danh mục phân bón/vật tư ở vị trí này nếu không được yêu cầu.
- Section bài viết có nhãn “03 / GÓC KIẾN THỨC NHÀ VƯỜN”, tiêu đề “Chia sẻ từ đồng đất.” Bài viết cần hiển thị ảnh đầy đủ cả ở danh sách và trang chi tiết. Đã ưu tiên 3 bài: “Cách trồng chanh dây đúng kỹ thuật cho người mới bắt đầu”, “Vai trò của Canxi, Bo và Magie đối với cây chanh dây”, và “Kỹ thuật quản lý nước tưới trong sản xuất chanh dây hiệu quả”. Trên desktop danh sách bài viết chia 2 bài mỗi hàng; trên mobile xếp 1 cột.
- Nút liên hệ nhanh cố định bên phải với TikTok, Messenger, Zalo và số gọi `0987 35 81 81`; giữ liên kết liên hệ theo thông tin người dùng đã cung cấp.
- Trên mobile, nút gọi cố định là nút tròn 42px cùng cỡ nút social, chỉ có biểu tượng điện thoại và hiệu ứng gợn sóng tỏa nhẹ; giữ số trong nhãn trợ năng và liên kết `tel:`. Biểu tượng Messenger cần có bong bóng trắng với tia sét tím. Tôn trọng cài đặt giảm chuyển động.
- Footer dùng logo Ngọc Thủy Tiên trên nền kem tương phản, kèm mô tả nhà vườn và MSDN `5901198058`; các nhóm nội dung gồm 4 giống chanh dây, kiến thức nhà vườn, địa chỉ, CSKH duy nhất `0987 35 81 81`; không công khai số kỹ thuật riêng, email, Facebook/Zalo/video kỹ thuật, bản đồ Google Maps nhúng tại vị trí công ty và các liên kết chính sách. Trên mobile, đặt logo nhỏ cạnh phần giới thiệu, thông tin pháp nhân bên dưới, liên hệ thành lưới hai cột và bản đồ co theo chiều ngang; giữ nguyên các URL footer người dùng cung cấp và kiểm tra responsive khi chỉnh.
- Khi người dùng góp ý một chi tiết đã chốt, chỉ sửa đúng chi tiết đó; giữ nguyên vị trí, bố cục và các quyết định khác. Trước khi chỉnh tiếp, kiểm tra phần đang có để tránh đảo ngược yêu cầu trước đó.
