// Session-scoped opaque retry keys survive reloads. Never persist raw customer data.
export type OrderAttempt={fingerprint:string;id:string};
const storageKey="ntt-order-attempts-v2";
const ttl=24*60*60*1000;
type Stored={salt:string;entries:{digest:string;id:string;expires:number}[]};
function readStored():Stored{
  try{
    const v=JSON.parse(sessionStorage.getItem(storageKey)||"null") as Stored|null;
    if(v&&typeof v.salt==="string"&&Array.isArray(v.entries))return {...v,entries:v.entries.filter(e=>e&&typeof e.digest==="string"&&typeof e.id==="string"&&e.expires>Date.now()).slice(-8)};
  }catch{}
  return {salt:crypto.randomUUID(),entries:[]};
}
function saveStored(v:Stored){try{sessionStorage.setItem(storageKey,JSON.stringify(v));}catch{}}
export async function orderAttempt(previous:OrderAttempt|null,payload:object):Promise<OrderAttempt> {
  const fingerprint=JSON.stringify(payload);
  if(previous?.fingerprint===fingerprint)return previous;
  const stored=readStored();
  const digest=Array.from(new Uint8Array(await crypto.subtle.digest("SHA-256",new TextEncoder().encode(stored.salt+":"+fingerprint))),b=>b.toString(16).padStart(2,"0")).join("");
  const existing=stored.entries.find(e=>e.digest===digest);
  if(existing)return {fingerprint,id:existing.id};
  const id=crypto.randomUUID();
  stored.entries=[...stored.entries,{digest,id,expires:Date.now()+ttl}].slice(-8);
  saveStored(stored);
  return {fingerprint,id};
}
export function completeOrderAttempt(attempt:OrderAttempt){
  const stored=readStored();
  stored.entries=stored.entries.filter(e=>e.id!==attempt.id);
  saveStored(stored);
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
