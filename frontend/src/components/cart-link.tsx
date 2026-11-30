"use client";
import Link from "next/link";
import { ShoppingBag } from "lucide-react";
import { useSyncExternalStore } from "react";
import { cartCount,emptyCartCount,subscribeCart } from "@/lib/cart-store";
export function CartLink({onNavigate}:{onNavigate:()=>void}){
  const count=useSyncExternalStore(subscribeCart,cartCount,emptyCartCount);
  return <Link prefetch={false} href="/gio-hang" className="premium-icon header-cart" aria-label={count?"Giỏ hàng, "+count+" thùng":"Giỏ hàng"} onClick={onNavigate}><ShoppingBag size={21} aria-hidden="true"/>{count>0&&<span className="header-cart-count" aria-hidden="true">{count>99?"99+":count}</span>}</Link>;
}
