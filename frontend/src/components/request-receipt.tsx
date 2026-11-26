"use client";
import { useEffect, useRef, useState } from "react";
import Link from "next/link";

export function RequestReceipt({
  number,
  kind,
  cartWarning = false,
}: {
  number: number;
  kind: "order" | "consultation";
  cartWarning?: boolean;
}) {
  const [copy, setCopy] = useState<"idle" | "copied" | "failed">("idle");
  const heading = useRef<HTMLHeadingElement>(null);
  useEffect(() => {
    heading.current?.focus();
  }, []);
  const label = kind === "order" ? "đặt hàng" : "tư vấn";
  async function copyNumber() {
    try {
      await navigator.clipboard.writeText(String(number));
      setCopy("copied");
    } catch {
      setCopy("failed");
    }
  }
  return (
    <div className="store-callout" aria-label={`Xác nhận yêu cầu ${label}`}>
      <h2 tabIndex={-1} ref={heading}>
        Đã nhận yêu cầu {label}
      </h2>
      <p>
        Mã yêu cầu: <strong>#{number}</strong> ·{" "}
        <button className="premium-link" type="button" onClick={copyNumber}>
          Sao chép mã
        </button>
      </p>
      <p role="status">
        {copy === "copied"
          ? "Đã sao chép mã yêu cầu."
          : copy === "failed"
            ? "Không thể sao chép tự động. Bạn có thể ghi lại mã ở trên."
            : ""}
      </p>
      <p>
        {kind === "order"
          ? "CSKH sẽ gọi xác nhận số lượng, giá và phí vận chuyển trước khi gửi COD."
          : "Ngọc Thủy Tiên sẽ liên hệ theo số điện thoại bạn đã cung cấp."}{" "}
        Giữ mã này để tiện trao đổi.
      </p>
      {cartWarning && (
        <p role="alert">
          Đơn đã được nhận, nhưng trình duyệt chưa cập nhật được giỏ hàng. Không gửi lại đơn; hãy dùng mã yêu
          cầu để liên hệ CSKH.
        </p>
      )}
      <p>
        <a href="tel:0987358181">Gọi CSKH: 0987 35 81 81</a>
      </p>
      <Link prefetch={false} href={kind === "order" ? "/cua-hang" : "/kien-thuc"}>
        {kind === "order" ? "Tiếp tục khám phá cây giống" : "Khám phá kiến thức nhà vườn"}
      </Link>
    </div>
  );
}
