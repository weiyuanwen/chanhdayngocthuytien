// Session-scoped opaque retry keys survive reloads. Never persist raw customer data.
export type OrderAttempt = { fingerprint: string; id: string };
type Scope = "order" | "consultation";
const storageKey = (scope: Scope) => "ntt-" + scope + "-attempts-v2";
const ttl = 24 * 60 * 60 * 1000;
type Stored = { salt: string; entries: { digest: string; id: string; expires: number }[] };
function readStored(scope: Scope): Stored {
  try {
    const v = JSON.parse(sessionStorage.getItem(storageKey(scope)) || "null") as Stored | null;
    if (v && typeof v.salt === "string" && Array.isArray(v.entries))
      return {
        ...v,
        entries: v.entries
          .filter(
            (e) => e && typeof e.digest === "string" && typeof e.id === "string" && e.expires > Date.now(),
          )
          .slice(-8),
      };
  } catch {}
  return { salt: crypto.randomUUID(), entries: [] };
}
function saveStored(v: Stored, scope: Scope) {
  try {
    sessionStorage.setItem(storageKey(scope), JSON.stringify(v));
  } catch {}
}
export async function orderAttempt(
  previous: OrderAttempt | null,
  payload: object,
  scope: Scope = "order",
): Promise<OrderAttempt> {
  const fingerprint = JSON.stringify(payload);
  if (previous?.fingerprint === fingerprint) return previous;
  const stored = readStored(scope);
  const digest = Array.from(
    new Uint8Array(
      await crypto.subtle.digest("SHA-256", new TextEncoder().encode(stored.salt + ":" + fingerprint)),
    ),
    (b) => b.toString(16).padStart(2, "0"),
  ).join("");
  const existing = stored.entries.find((e) => e.digest === digest);
  if (existing) return { fingerprint, id: existing.id };
  const id = crypto.randomUUID();
  stored.entries = [...stored.entries, { digest, id, expires: Date.now() + ttl }].slice(-8);
  saveStored(stored, scope);
  return { fingerprint, id };
}
export function completeOrderAttempt(attempt: OrderAttempt, scope: Scope = "order") {
  const stored = readStored(scope);
  stored.entries = stored.entries.filter((e) => e.id !== attempt.id);
  saveStored(stored, scope);
}
export class SubmissionError extends Error {
  constructor(
    message: string,
    readonly field?: string,
  ) {
    super(message);
  }
}
const fieldMessages: Record<string, string> = {
  customer_name: "Vui lòng nhập họ và tên (tối đa 160 ký tự).",
  phone: "Vui lòng nhập số điện thoại hợp lệ, từ 9 đến 15 chữ số.",
  email: "Vui lòng kiểm tra lại địa chỉ email.",
  address: "Vui lòng nhập đầy đủ địa chỉ nhận hàng.",
  note: "Ghi chú không được vượt quá 2.000 ký tự.",
  topic: "Vui lòng chọn nhu cầu tư vấn.",
  message: "Vui lòng nhập nội dung tư vấn (tối đa 2.000 ký tự).",
  items: "Sản phẩm hoặc số lượng không còn hợp lệ. Hãy kiểm tra lại giỏ hàng.",
};
export async function submitRequest(
  resource: "don-hang" | "yeu-cau-tu-van",
  payload: object,
  attempt: OrderAttempt,
) {
  let response: Response;
  try {
    response = await fetch("/api/" + resource, {
      method: "POST",
      headers: { "Content-Type": "application/json", Accept: "application/json" },
      body: JSON.stringify({ ...payload, request_id: attempt.id }),
      signal: AbortSignal.timeout(15000),
    });
  } catch {
    throw new SubmissionError("Chưa xác nhận được yêu cầu do kết nối. Bạn có thể gửi lại cùng thông tin.");
  }
  const data = await response.json().catch(() => null);
  if (!response.ok) {
    if (response.status === 422) {
      const field = Object.keys(data?.errors ?? {})[0]?.split(".")[0];
      throw new SubmissionError(
        (field && Object.hasOwn(fieldMessages, field) && fieldMessages[field]) ||
          "Vui lòng kiểm tra lại thông tin đã nhập.",
        field,
      );
    }
    if (response.status === 429) {
      const seconds = Number(response.headers.get("Retry-After"));
      throw new SubmissionError(
        seconds > 0 && seconds <= 3600
          ? `Bạn đã gửi quá nhiều yêu cầu. Vui lòng thử lại sau khoảng ${Math.ceil(seconds / 60)} phút.`
          : "Bạn đã gửi quá nhiều yêu cầu. Vui lòng thử lại sau.",
      );
    }
    throw new SubmissionError(
      response.status === 409
        ? "Mã yêu cầu đã được sử dụng cho thông tin khác. Vui lòng liên hệ CSKH trước khi gửi lại."
        : "Chưa xác nhận được yêu cầu. Bạn có thể thử gửi lại cùng thông tin.",
    );
  }
  const number = resource === "don-hang" ? data?.order_number : data?.request_number;
  if (!Number.isSafeInteger(number) || number < 1)
    throw new SubmissionError("Chưa xác nhận được mã yêu cầu. Vui lòng thử lại cùng thông tin.");
  return number as number;
}
export async function sendOrder(payload: object, attempt: OrderAttempt) {
  const orderNumber = await submitRequest("don-hang", payload, attempt);
  try {
    const analytics = window as Window & { dataLayer?: unknown[] };
    analytics.dataLayer ??= [];
    analytics.dataLayer.push({
      event: "order_form_success",
      form_type: "seedling_order",
    });
  } catch {
    // Analytics must not interrupt the confirmation of a saved order.
  }
  return orderNumber;
}
