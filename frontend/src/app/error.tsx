"use client";

import { SiteStatus } from "@/components/site-status";

export default function ErrorPage({ reset }: { reset?: () => void }) {
  return <SiteStatus title="Trang chưa tải được" message="Bạn thử lại hoặc gọi nhà vườn nếu cần hỗ trợ." onRetry={reset ?? (() => window.location.reload())} />;
}
