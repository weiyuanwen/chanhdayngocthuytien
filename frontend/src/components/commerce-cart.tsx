"use client";
import { useEffect, useState, useRef, FormEvent } from "react";
import Link from "next/link";
import Image from "next/image";
import {
  orderAttempt,
  sendOrder,
  completeOrderAttempt,
  SubmissionError,
  type OrderAttempt,
} from "@/lib/order-request";
import { readCart, writeCart, subscribeCart, type CartItem } from "@/lib/cart-store";
import { getPublicJson } from "@/lib/public-json";
import { OrderAddress } from "./order-address";
import { PageSkeleton } from "@/components/page-skeleton";
import { RequestReceipt } from "./request-receipt";
type Catalog = { slug: string; name: string; price: number; compare_price: number | null };
type Product = { slug: string; title: string; image: string; price: number; regularPrice: number };
const money = (n: number) => new Intl.NumberFormat("vi-VN").format(n) + " ₫";
// Share concurrent catalog requests between components; route changes must not
// abort a request another component is still awaiting. No stale price cache.
let pendingCatalog: Promise<Catalog[]> | null = null;
function loadCatalog(): Promise<Catalog[]> {
  if (pendingCatalog) return pendingCatalog;
  pendingCatalog = getPublicJson("/api/products", 10000)
    .then((data) => {
      if (
        !Array.isArray(data) ||
        !data.every(
          (p) =>
            p &&
            typeof p.slug === "string" &&
            typeof p.name === "string" &&
            Number.isSafeInteger(p.price) &&
            p.price >= 0 &&
            (p.compare_price === null || Number.isSafeInteger(p.compare_price)),
        )
      )
        throw Error("Invalid catalog");
      return data as Catalog[];
    })
    .finally(() => {
      pendingCatalog = null;
    });
  return pendingCatalog;
}
export function useCatalog() {
  const [rows, setRows] = useState<Catalog[] | null>(null),
    [failed, setFailed] = useState(false),
    [version, setVersion] = useState(0);
  function retry() {
    setRows(null);
    setFailed(false);
    setVersion((v) => v + 1);
  }
  useEffect(() => {
    let active = true;
    const frame = requestAnimationFrame(() => {
      if (active)
        loadCatalog()
          .then((data) => {
            if (active) setRows(data);
          })
          .catch(() => {
            if (active) setFailed(true);
          });
    });
    return () => {
      active = false;
      cancelAnimationFrame(frame);
    };
  }, [version]);
  return { rows, failed, retry };
}
const apiSlug = (slug: string) => slug.replace(/^giong-/, "");
export function ProductPurchase({ product }: { product: Product }) {
  const { rows, failed, retry } = useCatalog();
  const [quantity, setQuantity] = useState("1"),
    [added, setAdded] = useState(false),
    [storageError, setStorageError] = useState("");
  const live = rows?.find((r) => r.slug === apiSlug(product.slug));
  const price = live?.price ?? product.price;
  const old = live ? (live.compare_price ?? live.price) : product.regularPrice;
  function add() {
    const n = Number(quantity);
    if (!Number.isInteger(n) || n < 1 || n > 999) return;
    const items = readCart();
    const existing = items.find((i) => i.slug === product.slug);
    setAdded(false);
    setStorageError("");
    if (existing && existing.quantity + n > 999) {
      setStorageError(
        "Giỏ hàng chỉ hỗ trợ tối đa 999 thùng mỗi giống. Vui lòng giảm số lượng hoặc gọi tư vấn.",
      );
      return;
    }
    if (!existing && items.length >= 10) {
      setStorageError("Giỏ hàng đã có 10 giống. Vui lòng xem lại giỏ hàng hoặc gọi tư vấn.");
      return;
    }
    if (existing) existing.quantity += n;
    else items.push({ slug: product.slug, quantity: n });
    if (writeCart(items)) {
      setAdded(true);
    } else setStorageError("Trình duyệt không lưu được giỏ hàng. Vui lòng gọi tư vấn.");
  }
  return (
    <div className="store-purchase" data-catalog-state={rows ? "ready" : failed ? "error" : "loading"}>
      <div className="store-price">
        {old > price && <del>{money(old)}</del>}
        <strong>{money(price)}</strong>
        <span>/ thùng</span>
      </div>
      <p className="store-muted">
        {live ? "Giá danh mục hiện tại" : "Giá tham khảo; xác nhận khi đặt hàng."} · COD, phí vận chuyển xác
        nhận riêng.
      </p>
      {rows && !live ? (
        <p role="status">Sản phẩm chưa có trong danh mục đặt hàng hiện tại. Vui lòng liên hệ tư vấn.</p>
      ) : (
        <>
          <div className="store-purchase-actions">
            <label>
              Số thùng{" "}
              <input
                type="number"
                inputMode="numeric"
                min={1}
                max={999}
                value={quantity}
                onChange={(e) => {
                  setQuantity(e.target.value);
                  setAdded(false);
                  setStorageError("");
                }}
              />
            </label>
            <button
              type="button"
              className="premium-primary"
              disabled={!Number.isInteger(Number(quantity)) || Number(quantity) < 1 || Number(quantity) > 999}
              onClick={add}
            >
              Thêm vào giỏ hàng
            </button>
          </div>
          {added && (
            <p role="status">
              Đã thêm vào giỏ.{" "}
              <Link prefetch={false} href="/gio-hang">
                Xem giỏ hàng
              </Link>{" "}
              ·{" "}
              <Link prefetch={false} href="/thanh-toan">
                Đặt hàng ngay
              </Link>
            </p>
          )}
        </>
      )}
      {storageError && <p role="alert">{storageError}</p>}
      {failed && (
        <p className="store-muted">
          Chưa kết nối được danh mục trực tuyến.{" "}
          <button type="button" className="premium-link" onClick={retry}>
            Thử lại
          </button>
        </p>
      )}
      <Link prefetch={false} className="store-secondary" href="/gio-hang">
        Giỏ hàng
      </Link>
      <a className="store-secondary" href="tel:0987358181">
        Tư vấn chọn giống
      </a>
    </div>
  );
}
function CartQuantity({
  quantity,
  onCommit,
  disabled,
}: {
  quantity: number;
  onCommit: (value: number) => void;
  disabled?: boolean;
}) {
  const [value, setValue] = useState(String(quantity));
  return (
    <input
      type="number"
      min={1}
      max={999}
      inputMode="numeric"
      disabled={disabled}
      value={value}
      onChange={(e) => setValue(e.target.value)}
      onBlur={() => {
        const n = Number(value);
        if (Number.isInteger(n) && n >= 1 && n <= 999) onCommit(n);
        else setValue(String(quantity));
      }}
      onKeyDown={(e) => {
        if (e.key === "Enter") {
          e.preventDefault();
          e.currentTarget.blur();
        }
      }}
    />
  );
}
export function CartCheckout({ products, checkout = false }: { products: Product[]; checkout?: boolean }) {
  const [items, setItems] = useState<CartItem[] | null>(null);
  const { rows, failed, retry } = useCatalog();
  const [busy, setBusy] = useState(false),
    [error, setError] = useState(""),
    [errorField, setErrorField] = useState<string | undefined>(),
    [order, setOrder] = useState<number | null>(null),
    [cartWarning, setCartWarning] = useState(false);
  const formRef = useRef<HTMLFormElement>(null);
  useEffect(() => {
    if (!error || busy) return;
    const field = errorField ? formRef.current?.elements.namedItem(errorField) : null;
    if (field instanceof HTMLElement) field.focus();
    else formRef.current?.querySelector<HTMLElement>('[role="alert"]')?.focus();
  }, [error, errorField, busy]);
  const lock = useRef(false);
  const attemptRef = useRef<OrderAttempt | null>(null);
  useEffect(() => {
    const sync = () => {
      if (!lock.current) setItems(readCart());
    };
    const task = requestAnimationFrame(sync);
    const unsubscribe = subscribeCart(sync);
    return () => {
      cancelAnimationFrame(task);
      unsubscribe();
    };
  }, []);
  const lines = (items || []).map((i) => ({
    item: i,
    product: products.find((p) => p.slug === i.slug),
    live: rows?.find((p) => p.slug === apiSlug(i.slug)),
  }));
  const valid = !!rows && lines.length > 0 && lines.every((l) => l.live && l.product);
  const subtotal = lines.reduce((n, l) => n + (l.live?.price ?? l.product?.price ?? 0) * l.item.quantity, 0);
  function update(slug: string, quantity: number) {
    if (!items || lock.current) return;
    const current = readCart();
    const next =
      quantity === 0
        ? current.filter((i) => i.slug !== slug)
        : current.map((i) =>
            i.slug === slug ? { ...i, quantity: Math.max(1, Math.min(999, Math.trunc(quantity) || 1)) } : i,
          );
    if (writeCart(next)) {
      setItems(next);
      setError("");
      setErrorField(undefined);
    } else setError("Không thể lưu giỏ hàng trên trình duyệt.");
  }
  async function submit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    if (!valid || lock.current) return;
    const latest = readCart();
    if (JSON.stringify(latest) !== JSON.stringify(items)) {
      setItems(latest);
      setErrorField(undefined);
      setError("Giỏ hàng vừa thay đổi. Vui lòng kiểm tra số lượng trước khi gửi.");
      return;
    }
    const f = new FormData(e.currentTarget);
    const address = [f.get("address"), f.get("address_area")]
      .map((v) => String(v || "").trim())
      .filter(Boolean)
      .join(", ");
    if (!String(f.get("address") || "").trim()) {
      setErrorField("address");
      setError("Vui lòng nhập đầy đủ địa chỉ.");
      return;
    }
    lock.current = true;
    setBusy(true);
    setError("");
    setErrorField(undefined);
    try {
      const payload = {
        customer_name: f.get("customer_name"),
        phone: f.get("phone"),
        email: f.get("email"),
        address,
        note: f.get("note"),
        items: lines.map((l) => ({
          product_slug: l.live!.slug,
          product_name: l.live!.name,
          quantity: l.item.quantity,
        })),
      };
      attemptRef.current = await orderAttempt(attemptRef.current, payload);
      const orderNumber = await sendOrder(payload, attemptRef.current);
      setOrder(orderNumber);
      const submitted = new Map(lines.map((l) => [l.item.slug, l.item.quantity]));
      const remaining = readCart()
        .map((i) => ({ ...i, quantity: i.quantity - (submitted.get(i.slug) || 0) }))
        .filter((i) => i.quantity > 0);
      const cleared = writeCart(remaining);
      setCartWarning(!cleared);
      setItems(remaining);
      if (cleared) completeOrderAttempt(attemptRef.current);
      attemptRef.current = null;
    } catch (e) {
      setError(e instanceof Error ? e.message : "Lỗi kết nối");
      setErrorField(e instanceof SubmissionError ? e.field : undefined);
    } finally {
      lock.current = false;
      setBusy(false);
      setItems(readCart());
    }
  }
  if (order !== null) return <RequestReceipt number={order} kind="order" cartWarning={cartWarning} />;
  if (items === null) return <PageSkeleton variant={checkout ? "checkout" : "cart"} embedded />;
  if (!items.length)
    return (
      <div className="store-callout">
        <h2>Giỏ hàng đang trống.</h2>
        <p>Khám phá các giống chanh dây phù hợp với vườn của bạn.</p>
        <Link prefetch={false} className="premium-primary" href="/cua-hang">
          Xem cây giống
        </Link>
      </div>
    );
  return (
    <div className="store-cart-grid" data-catalog-state={rows ? "ready" : failed ? "error" : "loading"}>
      <section className="store-cart-lines">
        {lines.map((l) => (
          <div className="store-cart-line" key={l.item.slug}>
            {l.product && (
              <div className="store-cart-photo">
                <Image src={l.product.image} alt="" fill sizes="100px" />
              </div>
            )}
            <div>
              <Link prefetch={false} href={"/" + l.item.slug}>
                {l.product?.title || "Sản phẩm không khả dụng"}
              </Link>
              <p>{money(l.live?.price ?? l.product?.price ?? 0)} / thùng</p>
              <label>
                Số thùng{" "}
                <CartQuantity
                  key={l.item.slug + ":" + l.item.quantity}
                  quantity={l.item.quantity}
                  disabled={busy}
                  onCommit={(n) => update(l.item.slug, n)}
                />
              </label>
              <button
                type="button"
                className="premium-link"
                disabled={busy}
                onClick={() => update(l.item.slug, 0)}
              >
                Xóa khỏi giỏ
              </button>
            </div>
          </div>
        ))}
        {error && !checkout && <p role="alert">{error}</p>}
        <Link prefetch={false} href="/cua-hang" className="premium-link">
          Tiếp tục chọn giống
        </Link>
      </section>
      <section className="store-order-summary">
        <h2>{checkout ? "Thông tin nhận hàng" : "Tóm tắt đơn hàng"}</h2>
        <p>
          Tạm tính tiền giống <strong>{money(subtotal)}</strong>
        </p>
        <p className="store-muted">Phí giao hàng được xác nhận trước khi gửi COD.</p>
        {!valid && (
          <p role="status">
            {failed
              ? "Chưa kết nối được hệ thống đặt hàng."
              : rows
                ? "Có sản phẩm không khả dụng. Vui lòng kiểm tra lại giỏ."
                : "Đang kiểm tra danh mục…"}{" "}
            {failed && (
              <button type="button" className="premium-link" onClick={retry}>
                Thử lại
              </button>
            )}{" "}
            <a href="tel:0987358181">Gọi tư vấn</a>
          </p>
        )}
        {checkout ? (
          <form ref={formRef} className="store-checkout" onSubmit={submit} aria-busy={busy}>
            <label>
              Họ và tên
              <input
                name="customer_name"
                maxLength={160}
                autoComplete="name"
                required
                disabled={busy}
                aria-invalid={errorField === "customer_name" || undefined}
                aria-describedby={errorField === "customer_name" ? "order-error" : undefined}
              />
            </label>
            <label>
              Số điện thoại
              <input
                name="phone"
                type="tel"
                minLength={9}
                maxLength={18}
                autoComplete="tel"
                required
                disabled={busy}
                aria-invalid={errorField === "phone" || undefined}
                aria-describedby={errorField === "phone" ? "order-error" : undefined}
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
                aria-invalid={errorField === "email" || undefined}
                aria-describedby={errorField === "email" ? "order-error" : undefined}
              />
            </label>
            <OrderAddress disabled={busy} invalid={errorField === "address"} />
            <label>
              Ghi chú
              <textarea
                name="note"
                maxLength={2000}
                disabled={busy}
                aria-invalid={errorField === "note" || undefined}
                aria-describedby={errorField === "note" ? "order-error" : undefined}
              />
            </label>
            <p className="store-muted">
              Thông tin được dùng để xác nhận và giao đơn hàng theo{" "}
              <Link prefetch={false} href="/chinh-sach-bao-mat-thong-tin">
                chính sách bảo mật
              </Link>
              .
            </p>
            {error && (
              <p id="order-error" role="alert" tabIndex={-1}>
                {error}
              </p>
            )}
            <button className="premium-primary" disabled={!valid || busy}>
              {busy ? "Đang gửi…" : "Gửi yêu cầu đặt hàng"}
            </button>
            <Link prefetch={false} href="/chinh-sach-doi-tra-hang">
              Chính sách đổi trả
            </Link>
          </form>
        ) : (
          <Link prefetch={false} className="premium-primary" href="/thanh-toan">
            Tiếp tục đặt hàng
          </Link>
        )}
      </section>
    </div>
  );
}
