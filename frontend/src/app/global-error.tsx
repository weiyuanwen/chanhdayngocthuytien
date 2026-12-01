"use client";

import { SiteStatus } from "@/components/site-status";

export default function GlobalError() {
  return (
    <html lang="vi">
      <head><title>Trang chưa tải được | Ngọc Thủy Tiên</title></head>
      <body style={{ margin: 0, fontFamily: "system-ui, sans-serif" }}>
        <SiteStatus title="Trang chưa tải được" message="Bạn thử lại hoặc gọi nhà vườn nếu cần hỗ trợ." onRetry={() => window.location.reload()} />
        <footer style={{ padding: "20px 24px", background: "#193327", color: "#fff" }}>
          <strong>Nhà vườn Ngọc Thủy Tiên</strong>{" · "}
          <a href="tel:0987358181" style={{ color: "inherit" }}>0987 35 81 81</a>
        </footer>
      </body>
    </html>
  );
}
