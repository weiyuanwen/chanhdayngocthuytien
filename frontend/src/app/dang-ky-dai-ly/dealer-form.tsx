"use client";

import { type FormEvent, useState } from "react";

const fields = ["name", "phone", "email", "business"] as const;
type Field = typeof fields[number];
type Errors = Partial<Record<Field, string>>;

function validate(field: Field, raw: string) {
  const value = raw.trim();
  switch (field) {
    case "name": return value ? undefined : "Nhập họ và tên.";
    case "phone": return /^(?:0|\+84|84)\d{9}$/.test(value.replace(/[ .-]/g, "")) ? undefined : "Nhập số điện thoại hợp lệ.";
    case "email": return !value ? "Nhập email của bạn." : /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value) ? undefined : "Nhập địa chỉ thư điện tử hợp lệ.";
    case "business": return value === "active" || value === "preparing" ? undefined : "Chọn tình trạng điểm bán.";
  }
}

export function DealerForm() {
  const [errors, setErrors] = useState<Errors>({});
  const [unavailable, setUnavailable] = useState(false);

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = event.currentTarget;
    const data = new FormData(form);
    const next: Errors = {};
    for (const field of fields) {
      const message = validate(field, String(data.get(field) ?? ""));
      if (message) next[field] = message;
    }
    setErrors(next);
    const first = fields.find(field => next[field]);
    setUnavailable(!first);
    if (first) form.querySelector<HTMLElement>(`[name="${first}"]`)?.focus();
  }

  function errorProps(field: Field) {
    return { "aria-invalid": !!errors[field], "aria-describedby": errors[field] ? `dealer-error-${field}` : undefined };
  }

  function error(field: Field) {
    return errors[field] && <span className="dealer-field-error" id={`dealer-error-${field}`} role="alert">{errors[field]}</span>;
  }

  return (
    <section className="dealer-form" id="nhan-chinh-sach" tabIndex={-1} aria-labelledby="dealer-form-title">
      <h1 id="dealer-form-title">Nhận chính sách đại lý</h1>
      <p>Để lại thông tin để nhà vườn tư vấn giống, số lượng nhập và giao hàng theo khu vực.</p>
      <p className="dealer-form-notice">Biểu mẫu xem thử. Để được tư vấn, gọi <a href="tel:0987358181">0987 35 81 81</a>.</p>
      <form method="post" noValidate onSubmit={submit} onChange={() => setUnavailable(false)}>
        <label>Họ và tên
          <input name="name" autoComplete="name" required maxLength={160} {...errorProps("name")} />
          {error("name")}
        </label>
        <label>Số điện thoại gọi hoặc nhắn Zalo
          <input name="phone" type="tel" autoComplete="tel" required maxLength={25} {...errorProps("phone")} />
          {error("phone")}
        </label>
        <label>Email (bắt buộc)
          <input name="email" type="email" autoComplete="email" required maxLength={254} {...errorProps("email")} />
          {error("email")}
        </label>
        <fieldset>
          <legend>Tình trạng điểm bán</legend>
          <label className="dealer-choice"><input name="business" type="radio" value="active" required {...errorProps("business")} />Đang kinh doanh</label>
          <label className="dealer-choice"><input name="business" type="radio" value="preparing" required {...errorProps("business")} />Đang chuẩn bị mở điểm bán</label>
          {error("business")}
        </fieldset>
        <label className="dealer-choice">
          <input name="marketing" type="checkbox" />
          Tôi muốn nhận tin và ưu đãi qua email.
        </label>
        <button type="submit" className="premium-primary dealer-cta">Nhận chính sách đại lý</button>
        {unavailable && <p role="status" className="dealer-form-notice">Yêu cầu chưa được gửi. Bạn có thể gọi <a href="tel:0987358181">0987 35 81 81</a>.</p>}
      </form>
    </section>
  );
}
