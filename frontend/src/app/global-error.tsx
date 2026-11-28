"use client";

import { SiteFooter } from "@/components/site-footer";
import { SiteStatus } from "@/components/site-status";

export default function GlobalError() {
  return (
    <html lang="vi">
      <head><title>Trang chưa tải được | Ngọc Thủy Tiên</title></head>
      <body style={{ margin: 0, fontFamily: "system-ui, sans-serif" }}>
        <SiteStatus title="Trang chưa tải được" message="Bạn thử lại hoặc gọi nhà vườn nếu cần hỗ trợ." onRetry={() => window.location.reload()} />
        <SiteFooter />
      </body>
    </html>
  );
}
