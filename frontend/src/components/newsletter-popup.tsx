"use client";

import { FormEvent, useEffect, useRef, useState } from "react";
import { X } from "lucide-react";

const DISMISSED_KEY = "ntt-newsletter-dismissed-v1";

export function NewsletterPopup() {
  const dialogRef = useRef<HTMLDialogElement>(null);
  const [phone, setPhone] = useState("");
  const [busy, setBusy] = useState(false);
  const [message, setMessage] = useState("");
  const [success, setSuccess] = useState(false);

  useEffect(() => {
    if (window.localStorage.getItem(DISMISSED_KEY)) return;
    dialogRef.current?.showModal();
  }, []);

  function dismiss() {
    window.localStorage.setItem(DISMISSED_KEY, "1");
    dialogRef.current?.close();
  }

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (busy) return;
    setBusy(true);
    setMessage("");

    try {
      const response = await fetch("/api/dang-ky-nhan-tin", {
        method: "POST",
        headers: { "Content-Type": "application/json", Accept: "application/json" },
        body: JSON.stringify({ phone }),
      });
      const result = await response.json().catch(() => ({})) as { message?: string; errors?: { phone?: string[] } };
      if (!response.ok) {
        setMessage(result.errors?.phone?.[0] ?? result.message ?? "Chưa gửi được thông tin. Vui lòng thử lại.");
        return;
      }

      setSuccess(true);
      setMessage("Đã nhận số điện thoại. Nhà vườn sẽ liên hệ với bạn.");
      window.localStorage.setItem(DISMISSED_KEY, "1");
      window.setTimeout(() => dialogRef.current?.close(), 1500);
    } catch {
      setMessage("Kết nối chưa ổn định. Vui lòng thử lại.");
    } finally {
      setBusy(false);
    }
  }

  return (
    <dialog
      ref={dialogRef}
      className="newsletter-dialog"
      aria-labelledby="newsletter-title"
      onClose={() => window.localStorage.setItem(DISMISSED_KEY, "1")}
    >
      <button type="button" className="newsletter-close" aria-label="Đóng thông báo nhận tin" onClick={dismiss}>
        <X size={21} aria-hidden="true" />
      </button>
      <p className="newsletter-kicker">ĐỒNG HÀNH CÙNG NHÀ VƯỜN</p>
      <h2 id="newsletter-title">Nhận tin chăm sóc vườn</h2>
      <p className="newsletter-description">Để lại số điện thoại để nhận thông tin giống cây và kinh nghiệm trồng chanh dây từ Ngọc Thủy Tiên.</p>
      <form onSubmit={submit}>
        <label htmlFor="newsletter-phone">Số điện thoại</label>
        <input
          id="newsletter-phone"
          name="phone"
          type="tel"
          autoComplete="tel"
          inputMode="tel"
          placeholder="Ví dụ: 0987 358 181"
          minLength={9}
          maxLength={18}
          required
          value={phone}
          onChange={event => setPhone(event.target.value)}
          disabled={busy || success}
        />
        {message && <p className={success ? "newsletter-message is-success" : "newsletter-message"} role={success ? "status" : "alert"}>{message}</p>}
        <button className="newsletter-submit" type="submit" disabled={busy || success}>
          {busy ? "Đang gửi…" : success ? "Đã đăng ký" : "Đăng ký nhận tin"}
        </button>
      </form>
      <small className="newsletter-note">Thông tin của bạn được lưu trong danh sách khách hàng để tiện liên hệ.</small>
    </dialog>
  );
}
