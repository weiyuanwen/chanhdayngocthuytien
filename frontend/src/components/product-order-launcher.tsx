"use client";

import { useEffect, useRef, useState, type FormEvent } from "react";
import { Check, X } from "lucide-react";
import { OrderAddress } from "@/components/order-address";
import { completeOrderAttempt, orderAttempt, sendOrder, type OrderAttempt } from "@/lib/order-request";

type ProductOrder = { slug: string; name: string; image: string; price: number };
const money = (value: number) => new Intl.NumberFormat("vi-VN").format(value) + " ₫";

export function ProductOrderLauncher({ product }: { product: ProductOrder }) {
  const [open, setOpen] = useState(false);
  const [quantity, setQuantity] = useState("1");
  const [error, setError] = useState("");
  const [busy, setBusy] = useState(false);
  const [receipt, setReceipt] = useState<number | null>(null);
  const dialogRef = useRef<HTMLDialogElement>(null);
  const triggerRef = useRef<HTMLButtonElement>(null);
  const closeRef = useRef<HTMLButtonElement>(null);
  const attemptRef = useRef<OrderAttempt | null>(null);
  const busyRef = useRef(false);
  const backdropDown = useRef(false);

  useEffect(() => {
    const dialog = dialogRef.current;
    if (!dialog) return;
    if (open) {
      if (!dialog.open) dialog.showModal();
      closeRef.current?.focus({ preventScroll: true });
      const syncViewport = () => {
        const viewport = window.visualViewport;
        dialog.style.setProperty("--dialog-height", (viewport?.height ?? window.innerHeight) + "px");
        dialog.style.setProperty("--dialog-top", (viewport?.offsetTop ?? 0) + "px");
      };
      syncViewport();
      window.visualViewport?.addEventListener("resize", syncViewport);
      window.visualViewport?.addEventListener("scroll", syncViewport);
      window.addEventListener("resize", syncViewport);
      return () => {
        window.visualViewport?.removeEventListener("resize", syncViewport);
        window.visualViewport?.removeEventListener("scroll", syncViewport);
        window.removeEventListener("resize", syncViewport);
      };
    }
    if (dialog.open) {
      dialog.close();
      requestAnimationFrame(() => {
        if (!dialog.open) triggerRef.current?.focus({ preventScroll: true });
      });
    }
  }, [open]);

  useEffect(() => {
    if (receipt && open) dialogRef.current?.querySelector<HTMLElement>("#product-order-title")?.focus({ preventScroll: true });
  }, [receipt, open]);

  function startOrder() {
    setQuantity("1");
    setError("");
    setReceipt(null);
    setOpen(true);
  }

  function closeOrder() {
    if (!busyRef.current) setOpen(false);
  }

  async function submitOrder(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (busyRef.current) return;
    const form = new FormData(event.currentTarget);
    const address = String(form.get("address") ?? "").trim();
    if (!address) {
      setError("Bạn vui lòng chọn tỉnh/thành phố nhận hàng.");
      return;
    }

    busyRef.current = true;
    setBusy(true);
    setError("");
    const payload = {
      customer_name: form.get("customer_name"),
      phone: form.get("phone"),
      address: [address, form.get("address_area")].map((value) => String(value ?? "").trim()).filter(Boolean).join(", "),
      items: [{ product_name: product.name, quantity: Number(form.get("quantity")), product_slug: product.slug.replace(/^giong-/, "") }],
    };
    try {
      attemptRef.current = await orderAttempt(attemptRef.current, payload);
      const orderNumber = await sendOrder(payload, attemptRef.current);
      completeOrderAttempt(attemptRef.current);
      attemptRef.current = null;
      setReceipt(orderNumber);
    } catch (cause) {
      setError(cause instanceof Error ? cause.message : "Có lỗi kết nối. Vui lòng gọi 0987 35 81 81.");
    } finally {
      busyRef.current = false;
      setBusy(false);
    }
  }

  return <>
    <button ref={triggerRef} type="button" className="premium-primary" onClick={startOrder}>Để lại thông tin</button>
    <dialog
      ref={dialogRef}
      className="order-modal premium-order-dialog"
      aria-labelledby="product-order-title"
      onCancel={(event) => { event.preventDefault(); closeOrder(); }}
      onPointerDown={(event) => { backdropDown.current = event.target === event.currentTarget; }}
      onClick={(event) => {
        if (backdropDown.current && event.target === event.currentTarget) closeOrder();
        backdropDown.current = false;
      }}
    >
      <div className="premium-dialog-content">
        <button ref={closeRef} type="button" disabled={busy} className="modal-close" onClick={closeOrder} aria-label="Đóng">
          <X size={23} />
        </button>
        {receipt ? (
          <div className="success-state">
            <span className="success-icon"><Check size={24} /></span>
            <div className="section-kicker">ĐÃ GỬI YÊU CẦU #{receipt}</div>
            <h2 id="product-order-title" tabIndex={-1}>Cảm ơn bạn đã<br /><em>tin tưởng Ngọc Thủy Tiên.</em></h2>
            <p>Đội ngũ chăm sóc khách hàng sẽ liên hệ để xác nhận sản phẩm, số lượng và phí vận chuyển trước khi gửi hàng COD.</p>
            <button type="button" className="button button-primary" onClick={closeOrder}>Hoàn tất</button>
          </div>
        ) : <>
          <div className="section-kicker">CHÚNG TÔI SẼ GỌI XÁC NHẬN</div>
          <h2 id="product-order-title" className="order-form-title">Nhập thông tin đặt hàng</h2>
          <div className="selected-product">
            <div className="selected-thumb" style={product.image ? { backgroundImage: `url("${product.image}")` } : undefined} />
            <div><small>SẢN PHẨM BẠN CHỌN</small><strong>{product.name}</strong><span>{product.price > 0 ? `${money(product.price)} / thùng` : "Liên hệ để biết giá"}</span></div>
          </div>
          <form onSubmit={submitOrder}>
            <label>Họ và tên<input name="customer_name" maxLength={160} required placeholder="Tên của bạn" autoComplete="name" /></label>
            <div className="form-row">
              <label>Số điện thoại (bắt buộc)<input name="phone" required type="tel" minLength={9} maxLength={18} placeholder="09xx xxx xxx" autoComplete="tel" /></label>
              <label>Số thùng<input name="quantity" inputMode="numeric" type="number" min="1" max="999" value={quantity} onChange={(event) => setQuantity(event.target.value)} required /></label>
            </div>
            <OrderAddress provinceOnly invalid={!!error} />
            {error && <p id="order-error" className="form-error" role="alert">{error}</p>}
            <div className="premium-order-total"><span>Tạm tính tiền giống</span><strong>{product.price > 0 && Number(quantity) >= 1 && Number(quantity) <= 999 && Number.isInteger(Number(quantity)) ? money(product.price * Number(quantity)) : "—"}</strong></div>
            <button className="button button-primary submit-button" disabled={busy} aria-busy={busy}>{busy ? "Đang gửi yêu cầu…" : "Gửi yêu cầu"}</button>
          </form>
        </>}
      </div>
    </dialog>
  </>;
}
