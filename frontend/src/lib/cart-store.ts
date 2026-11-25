export type CartItem={slug:string;quantity:number};
const key="ntt-cart-v1";
const changeEvent="ntt-cart-change";
export function normalizeCart(value:unknown):CartItem[]{
  if(!Array.isArray(value))return [];
  const entries=new Map<string,number>();
  for(const item of value){
    if(!item||typeof item.slug!=="string"||!/^giong-chanh-day-[a-z0-9-]{1,120}$/.test(item.slug)||!Number.isInteger(item.quantity)||item.quantity<1||item.quantity>999)continue;
    if(entries.has(item.slug)||entries.size<10)entries.set(item.slug,Math.min(999,(entries.get(item.slug)||0)+item.quantity));
  }
  return [...entries].map(([slug,quantity])=>({slug,quantity}));
}
export function readCart():CartItem[]{try{return normalizeCart(JSON.parse(localStorage.getItem(key)||"[]"));}catch{return [];}}
export function writeCart(items:CartItem[]):boolean{try{localStorage.setItem(key,JSON.stringify(normalizeCart(items)));window.dispatchEvent(new Event(changeEvent));return true;}catch{return false;}}
export function subscribeCart(listener:()=>void){window.addEventListener(changeEvent,listener);window.addEventListener("storage",listener);return()=>{window.removeEventListener(changeEvent,listener);window.removeEventListener("storage",listener);};}
export function cartCount(){return readCart().reduce((n,i)=>n+i.quantity,0);}
export const emptyCartCount=()=>0;
