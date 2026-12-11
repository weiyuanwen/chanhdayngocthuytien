import Link from "next/link";
import { PremiumHeader } from "./premium-header";
import { ContactFloat } from "./contact-float";
export function StorefrontShell({children, showCart = true}:{children:React.ReactNode;showCart?:boolean}){return <div className="premium-home storefront-page"><PremiumHeader home={false} showCart={showCart}/><main id="noi-dung-bai-viet" tabIndex={-1}>{children}</main><ContactFloat/></div>;}
export function Breadcrumb({section,title,href}:{section?:string;title:string;href?:string}){return <nav className="store-breadcrumb" aria-label="Đường dẫn"><Link prefetch={false} href="/">Trang chủ</Link><span aria-hidden="true">/</span>{section&&href&&<><Link prefetch={false} href={href}>{section}</Link><span aria-hidden="true">/</span></>}<span aria-current="page">{title}</span></nav>;}
