import Link from "next/link";
import { PremiumHeader } from "./premium-header";
import { ContactFloat } from "./contact-float";
import { JsonLd } from "./json-ld";
import { siteUrl } from "@/lib/site-seo";
export function StorefrontShell({children}:{children:React.ReactNode}){return <div className="premium-home storefront-page"><PremiumHeader home={false}/><main id="noi-dung-bai-viet" tabIndex={-1}>{children}</main><ContactFloat/></div>;}
export function Breadcrumb({section,title,href}:{section?:string;title:string;href?:string}){
  const items=[{name:"Trang chủ",item:siteUrl("/")},...(section&&href?[{name:section,item:siteUrl(href)}]:[]),{name:title}];
  return <>
    <JsonLd data={{"@context":"https://schema.org","@type":"BreadcrumbList",itemListElement:items.map((it,i)=>({"@type":"ListItem",position:i+1,name:it.name,...(it.item?{item:it.item}:{})}))}}/>
    <nav className="store-breadcrumb" aria-label="Đường dẫn"><Link prefetch={false} href="/">Trang chủ</Link><span aria-hidden="true">/</span>{section&&href&&<><Link prefetch={false} href={href}>{section}</Link><span aria-hidden="true">/</span></>}<span aria-current="page">{title}</span></nav>
  </>;
}
