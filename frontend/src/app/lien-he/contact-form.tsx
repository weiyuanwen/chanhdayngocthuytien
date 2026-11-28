"use client";

import { useEffect, useState, type FormEvent } from "react";

const provinces = ["Đắk Lắk", "Lâm Đồng", "Đắk Nông", "Gia Lai", "Kon Tum", "Khác"];
type Seedling = { id: number; name: string };

export function ContactForm() {
  const [seedlings, setSeedlings] = useState<Seedling[]>();
  const [catalogError, setCatalogError] = useState(false);
  useEffect(() => {
    const controller = new AbortController();
    fetch("/api/products?per_page=12", { signal: controller.signal })
      .then(async response => {
        if (!response.ok) throw new Error();
        const { data }: { data: Seedling[] } = await response.json();
        setSeedlings(data);
      })
      .catch(() => { if (!controller.signal.aborted) setCatalogError(true); });
    return () => controller.abort();
  }, []);

  const [sending, setSending] = useState(false);
  const [notice, setNotice] = useState<{ success: boolean; text: string }>();

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (sending) return;
    const form = event.currentTarget;
    const payload = Object.fromEntries(new FormData(form));
    const localPhone = String(payload.phone).replace(/[ .-]/g, "").replace(/^(?:\+84|84(?=\d{9}$)|0)/, "");
    if (!/^\d{9}$/.test(localPhone)) {
      setNotice({ success: false, text: "Vui lòng nhập số điện thoại Việt Nam hợp lệ." });
      form.querySelector<HTMLInputElement>('[name="phone"]')?.focus();
      return;
    }
    payload.phone = `+84${localPhone}`;
    setSending(true);
    setNotice(undefined);
    try {
      const response = await fetch("/api/consultations", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(payload),
      });
      if (response.status === 422) {
        setNotice({ success: false, text: "Vui lòng kiểm tra lại các thông tin đã nhập." });
        return;
      }
      if (response.status === 429) {
        setNotice({ success: false, text: "Bạn đã gửi nhiều yêu cầu. Vui lòng chờ một phút rồi thử lại." });
        return;
      }
      if (response.status !== 201) throw new Error();
      const { request_number } = await response.json();
      form.reset();
      setNotice({ success: true, text: `Đã gửi yêu cầu #${request_number}. Nhà vườn sẽ liên hệ lại với bạn.` });
    } catch {
      setNotice({ success: false, text: "Chưa gửi được yêu cầu. Vui lòng thử lại hoặc gọi 0987 35 81 81." });
    } finally {
      setSending(false);
    }
  }

  return <section className="dealer-form contact-form" aria-labelledby="contact-title">
    <div className="contact-form-heading">
      <h2 id="contact-title">Thông tin liên hệ</h2>
      <p>Các mục có dấu * là bắt buộc.</p>
    </div>
    <form method="post" action="/api/consultations" onSubmit={submit} aria-busy={sending}>
      <label>Họ tên *<input name="customer_name" autoComplete="name" required maxLength={160} /></label>
      <label>Số điện thoại *
        <div className="contact-phone-field">
          <span aria-hidden="true">+84</span>
          <input name="phone" type="tel" autoComplete="tel-national" required maxLength={18}
            aria-label="Số điện thoại Việt Nam, mã quốc gia +84" placeholder="912 345 678" />
        </div>
      </label>
      <label>Loại giống
        <select name="product_id" defaultValue="">
          <option value="">{catalogError ? "Chưa tải được danh sách giống" : seedlings ? "Chọn loại giống" : "Đang tải danh sách giống…"}</option>
          {seedlings?.map(seedling => <option key={seedling.id} value={seedling.id}>{seedling.name}</option>)}
        </select>
      </label>
      <label>Tỉnh thành
        <select name="province" defaultValue="">
          <option value="">Chọn tỉnh thành</option>
          {provinces.map(province => <option key={province} value={province}>{province}</option>)}
        </select>
      </label>
      <label>Số lượng thùng <small>100 cây / thùng</small>
        <input name="box_quantity" type="number" min={1} max={1000000} step={1} inputMode="numeric" placeholder="Nhập số thùng" />
      </label>
      <label className="contact-full">Ghi chú<textarea name="message" rows={4} maxLength={2000} /></label>
      <button className="premium-primary dealer-cta contact-submit" type="submit" disabled={sending}>{sending ? "Đang gửi…" : "Gửi liên hệ"}</button>
      {notice && <p className={`contact-full contact-notice ${notice.success ? "is-success" : "is-error"}`} role={notice.success ? "status" : "alert"}>{notice.text}</p>}
    </form>
  </section>;
}
