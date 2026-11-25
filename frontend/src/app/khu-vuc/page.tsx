import Link from "next/link";
import Image from "next/image";
import { ArrowRight } from "lucide-react";
import { StorefrontShell,Breadcrumb } from "@/components/storefront-shell";
import { pages } from "@/data/storefront";
export const metadata={title:"Khu vực cung ứng cây giống | Ngọc Thủy Tiên",alternates:{canonical:"/khu-vuc"}};
const regions=["gia-lai","dak-lak","kon-tum","dak-nong","lam-dong"];
export default function Page(){return <StorefrontShell><div className="store-wrap"><Breadcrumb title="Khu vực cung ứng"/><header className="store-intro"><p className="store-kicker">ĐỒNG HÀNH CÙNG NHÀ VƯỜN</p><h1>Cây giống cho từng vùng trồng.</h1><p>Khám phá thông tin cung ứng cây giống tại các vùng trồng Tây Nguyên. Liên hệ đội ngũ kỹ thuật để trao đổi về điều kiện canh tác cụ thể.</p></header><div className="store-articles">{regions.map(slug=>pages.find(p=>p.slug==="giong-chanh-day-"+slug)).filter(p=>!!p).map(p=><Link prefetch={false} className="store-article-card" key={p.slug} href={"/"+p.slug}><div className="store-article-photo"><Image src={p.extraImages[0]||"/images/nursery/nursery-800.webp"} alt="" fill sizes="(max-width:640px) 92vw, 360px"/></div><div className="store-article-copy"><h2>{p.title}</h2><span>Tìm hiểu khu vực <ArrowRight size={17}/></span></div></Link>)}</div></div></StorefrontShell>;}
