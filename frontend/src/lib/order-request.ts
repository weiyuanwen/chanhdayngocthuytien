// Reuse an opaque request id for retries of the same payload in the current form.
// Do not persist customer contact information to browser storage.
export type OrderAttempt={fingerprint:string;id:string};
export function orderAttempt(previous:OrderAttempt|null,payload:object):OrderAttempt {
  const fingerprint=JSON.stringify(payload);
  return previous?.fingerprint===fingerprint?previous:{fingerprint,id:crypto.randomUUID()};
}
export async function sendOrder(payload:object,attempt:OrderAttempt) {
  const r=await fetch("/api/orders",{method:"POST",headers:{"Content-Type":"application/json",Accept:"application/json"},body:JSON.stringify({...payload,request_id:attempt.id}),signal:AbortSignal.timeout(15000)});
  const data=await r.json().catch(()=>null);
  if(!r.ok){
    const messages=data?.errors&&Object.values(data.errors).flat().filter((v):v is string=>typeof v==="string");
    throw Error(r.status===422?"Vui lòng kiểm tra thông tin nhận hàng và sản phẩm. "+(messages?.[0]||""):r.status===429?"Bạn đã gửi quá nhiều yêu cầu. Vui lòng thử lại sau.":r.status===409?"Yêu cầu đã thay đổi. Vui lòng liên hệ CSKH để kiểm tra đơn trước khi gửi lại.":"Chưa xác nhận được yêu cầu. Bạn có thể thử gửi lại cùng thông tin.");
  }
  if(!Number.isSafeInteger(data?.order_number)||data.order_number<1)throw Error("Chưa xác nhận được mã đơn hàng. Vui lòng thử lại cùng thông tin.");
  return data.order_number as number;
}
