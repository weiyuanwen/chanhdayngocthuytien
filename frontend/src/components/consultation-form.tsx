"use client";
import { useEffect, useRef, useState, FormEvent } from "react";
import Link from "next/link";
import { gardenPlanMessage } from "@/lib/garden-plan";
import {
  orderAttempt,
  completeOrderAttempt,
  submitRequest,
  SubmissionError,
  type OrderAttempt,
} from "@/lib/order-request";
import { RequestReceipt } from "./request-receipt";

export function ConsultationForm({ promotion = false }: { promotion?: boolean }) {
  const messageRef = useRef<HTMLTextAreaElement>(null);
  const formRef = useRef<HTMLFormElement>(null);
  const attemptRef = useRef<OrderAttempt | null>(null);
  useEffect(() => {
    const field = messageRef.current;
    const message = gardenPlanMessage(location.search);
    if (field && !field.value && message) field.value = message;
  }, []);
  const busyRef = useRef(false);
  const [busy, setBusy] = useState(false),
    [error, setError] = useState<SubmissionError | null>(null),
    [receipt, setReceipt] = useState<number | null>(null);
  useEffect(() => {
    if (!error || busy) return;
    const field = error.field ? formRef.current?.elements.namedItem(error.field) : null;
    if (field instanceof HTMLElement) field.focus();
    else formRef.current?.querySelector<HTMLElement>('[role="alert"]')?.focus();
  }, [error, busy]);
  async function submit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    if (busyRef.current) return;
    const fields = new FormData(e.currentTarget);
    const payload = Object.fromEntries(fields);
    busyRef.current = true;
    setBusy(true);
    setError(null);
    try {
      attemptRef.current = await orderAttempt(attemptRef.current, payload, "consultation");
      const number = await submitRequest("yeu-cau-tu-van", payload, attemptRef.current);
      completeOrderAttempt(attemptRef.current, "consultation");
      attemptRef.current = null;
      setReceipt(number);
    } catch (e) {
      setError(
        e instanceof SubmissionError
          ? e
          : new SubmissionError("Chưa xác nhận được yêu cầu. Vui lòng thử lại cùng thông tin hoặc gọi CSKH."),
      );
    } finally {
      busyRef.current = false;
      setBusy(false);
    }
  }
  function fieldError(name: string) {
    return {
      "aria-invalid": error?.field === name || undefined,
      "aria-describedby": error?.field === name ? "consultation-error" : undefined,
    };
  }
  return (
    <section className={receipt === null ? "store-callout" : undefined} id="form-lien-he">
      <span id="dang-ky" />
      <span id="Dang_ky_dai_ly_NPP_Chanh_Day" />
      {receipt !== null ? (
        <RequestReceipt number={receipt} kind="consultation" />
      ) : (
        <>
          <h2>{promotion ? "Đăng ký tư vấn ưu đãi" : "Liên hệ và đăng ký tư vấn"}</h2>
          <form ref={formRef} className="store-checkout" onSubmit={submit} aria-busy={busy}>
            <label>
              Họ và tên
              <input
                name="customer_name"
                required
                maxLength={160}
                autoComplete="name"
                disabled={busy}
                {...fieldError("customer_name")}
              />
            </label>
            <label>
              Số điện thoại
              <input
                name="phone"
                type="tel"
                required
                minLength={9}
                maxLength={18}
                autoComplete="tel"
                disabled={busy}
                {...fieldError("phone")}
              />
            </label>
            <label>
              Email (không bắt buộc)
              <input
                name="email"
                type="email"
                maxLength={254}
                autoComplete="email"
                disabled={busy}
                {...fieldError("email")}
              />
            </label>
            <label>
              Nhu cầu
              <select
                name="topic"
                defaultValue={promotion ? "promotion" : "seedling"}
                disabled={busy}
                {...fieldError("topic")}
              >
                <option value="seedling">Tư vấn cây giống</option>
                <option value="technical">Hỗ trợ kỹ thuật</option>
                <option value="dealership">Đăng ký đại lý</option>
                <option value="promotion">Tư vấn ưu đãi</option>
                <option value="other">Nhu cầu khác</option>
              </select>
            </label>
            <label>
              Nội dung cần hỗ trợ
              <textarea
                ref={messageRef}
                name="message"
                required
                maxLength={2000}
                rows={4}
                disabled={busy}
                {...fieldError("message")}
              />
            </label>
            <label className="store-consent">
              <input type="checkbox" required disabled={busy} /> Tôi đồng ý gửi thông tin để Ngọc Thủy Tiên
              liên hệ theo{" "}
              <Link prefetch={false} href="/chinh-sach-bao-mat-thong-tin">
                chính sách bảo mật
              </Link>
              .
            </label>
            {error && (
              <p id="consultation-error" role="alert" tabIndex={-1}>
                {error.message}
              </p>
            )}
            <button type="submit" className="premium-primary" disabled={busy}>
              {busy ? "Đang gửi…" : "Gửi yêu cầu tư vấn"}
            </button>
          </form>
        </>
      )}
    </section>
  );
}
