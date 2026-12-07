import type { Metadata } from "next";
import { showsPolicySummary } from "@/lib/policy-page";
import Link from "next/link";
import Image from "next/image";
import { notFound, permanentRedirect } from "next/navigation";
import { pages,products,getPage,getProduct,description,videos } from "@/data/storefront";
import { fetchBlogArticle } from "@/data/blog-api";
import { StorefrontShell,Breadcrumb } from "@/components/storefront-shell";
import { ProductGallery } from "@/components/product-gallery";
import { ProductPurchase,CartCheckout } from "@/components/commerce-cart";
import { ConsultationForm } from "@/components/consultation-form";
import { TechnicalVideos } from "@/components/technical-videos";
import { ShopCatalog } from "@/components/shop-catalog";
import { JsonLd } from "@/components/json-ld";
import { productShareImage } from "@/lib/product-share-image";
import { pageMetadata, siteUrl } from "@/lib/site-seo";
import { Phone } from "lucide-react";
import { responsiveProductEditorial } from "@/data/product-editorial";
import { cacheLife } from "next/cache";
import { contentOrigin } from "@/lib/public-site-settings";
type Props={params:Promise<{slug:string}>};
type AdminStaticPage={title:string;slug:string;summary?:string|null;body:string};
export const ensureStatic = "navigation";
const aliases:Record<string,string>={"trang-chu":"/","trang-chu-ntt-v4":"/","ntt-one":"/san-pham/chanh-day-ntt-one","ntt-one-2":"/san-pham/chanh-day-ntt-one","landing-page-4-loai-giong":"/san-pham","chinh-sach-doi-tra-hang":"/trang/chinh-sach-doi-tra-hang","cach-thu-phan-chanh-day-bang-tay":"/bai-viet/cach-thu-phan-chanh-day-bang-tay-thoi-diem-va-cach-lam-dung","nhen-trang-hai-chanh-day":"/bai-viet/nhen-trang-hai-chanh-day-trieu-chung-va-cach-phong-tri","giong-chanh-day-ntt-one-giai-phap-nang-cao-hieu-qua-canh-tac-cho-nha-vuon":"/giong-chanh-day-ntt-one","video-kinh-nghiem-trong-chanh-day":"/video-ky-thuat"};
const short=(s:string,max=210)=>s.length<=max?s:s.slice(0,max).replace(/\s+\S*$/,"")+"…";
const cardProducts=products.map(p=>({slug:p.slug,title:p.title,image:p.image,price:p.price||0,regularPrice:p.regularPrice||0}));
const policy=(s:string)=>s.startsWith("chinh-sach-")||["giai-quyet-phan-anh-yeu-cau-khieu-nai","giao-hang-van-chuyen","thoa-thuan-nguoi-dung"].includes(s);
export function generateStaticParams(){return [...new Set([...pages,...products].map(r=>r.slug).concat(Object.keys(aliases)))].map(slug=>({slug}));}
async function getAdminPaymentPolicy():Promise<AdminStaticPage|null>{
 "use cache";
 cacheLife("minutes");
 const origin=contentOrigin();
 if(!origin)return null;
 try{
  const response=await fetch(`${origin}/api/trang-tinh/chinh-sach-thanh-toan`,{headers:{Accept:"application/json"},signal:AbortSignal.timeout(4000)});
  if(!response.ok)return null;
  return await response.json();
 }catch{return null;}
}
const pageCopy: Record<string, { title?: string; description: string }> = {
  "giong-chanh-day-ntt-one": {
    description: "Tìm hiểu NTT ONE, dòng giống cải tiến từ Đài Nông 1. Xem ảnh cây, quy cách 102 cây mỗi thùng và cách gửi yêu cầu đặt giống.",
  },
  "giong-chanh-day-ntt-gold": {
    description: "Xem đặc điểm cây NTT GOLD, hình ảnh trái vỏ cứng và dịch vàng sánh, cùng quy cách đóng thùng và thông tin đặt cây giống.",
  },
  "giong-chanh-day-dai-nong-1": {
    description: "Tìm hiểu Đài Nông 1, giống chanh dây quả tím, ruột vàng dùng cho thị trường trái tươi và chế biến. Xem hình ảnh cây và quy cách thùng.",
  },
  "giong-chanh-day-summit": {
    description: "Xem đặc điểm giống SUMMIT với trái to, vỏ cứng và ruột vàng sánh. Tìm hiểu hình ảnh cây giống, quy cách và cách đặt theo thùng.",
  },
  "cua-hang": {
    title: "Cửa hàng cây giống chanh dây",
    description: "Xem NTT ONE, NTT GOLD, Đài Nông 1 và SUMMIT. So sánh giá tham khảo theo thùng, đọc thông tin từng giống và gửi yêu cầu đặt cây.",
  },
  "giong-chanh-day-ngoc-thuy-tien": {
    description: "Tìm hiểu bốn dòng cây giống Ngọc Thủy Tiên và xem thông tin liên hệ của bộ phận chăm sóc khách hàng, hỗ trợ kỹ thuật nhà vườn.",
  },
  "landing-page-4-loai-giong": {
    title: "Chọn giữa 4 giống chanh dây",
    description: "So sánh đặc điểm của NTT ONE, NTT GOLD, SUMMIT và Đài Nông 1 để trao đổi với nhà vườn về điều kiện trồng, mục tiêu và kế hoạch xuống giống.",
  },
  "ntt-one-2": {
    title: "Ưu đãi NTT ONE và hình ảnh vườn ươm",
    description: "Xem hình ảnh nhà vườn, đặc điểm giống NTT ONE và thông tin quy cách 102 cây mỗi thùng. Giá đăng ký được xác nhận khi tư vấn.",
  },
  "uu-dai-ntt-one": {
    title: "Đăng ký ưu đãi giống chanh dây NTT ONE",
    description: "Xem quy cách thùng, câu hỏi thường gặp và cách gửi yêu cầu ưu đãi NTT ONE. Nhà vườn liên hệ xác nhận giá, điều kiện áp dụng và lịch giao.",
  },
  "lien-he": {
    title: "Liên hệ nhà vườn tại Chư Sê, Gia Lai",
    description: "Gọi, nhắn Zalo hoặc gửi yêu cầu tư vấn giống chanh dây cho Ngọc Thủy Tiên tại thôn Hăngring, xã Chư Sê, Gia Lai.",
  },
  "video-ky-thuat": {
    title: "Video kỹ thuật trồng và chăm sóc chanh dây",
    description: "Xem video hướng dẫn trồng, làm giàn, tạo tán, bón phân và chăm sóc cây chanh dây từ nhà vườn Ngọc Thủy Tiên.",
  },
};

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { slug } = await params;
  const record = getProduct(slug) || getPage(slug);
  if (!record) return {};
  const adminPolicy = slug === "chinh-sach-thanh-toan" ? await getAdminPaymentPolicy() : null;
  const copy = pageCopy[slug];
  const share = record.kind === "product" ? productShareImage(slug.replace(/^giong-/, ""), record.title) : undefined;
  const metadata = pageMetadata({
      path: "/" + slug,
      title: adminPolicy?.title ?? copy?.title ?? record.title,
      description: copy?.description ?? (adminPolicy?.summary?.trim() || description(record)),
      image: record.image || record.extraImages[0],
  });
  return {
    ...metadata,
    ...(share ? {
      openGraph: { ...metadata.openGraph, images: [share] },
      twitter: { ...metadata.twitter, images: [share] },
    } : {}),
    ...(["gio-hang", "thanh-toan", "tai-khoan"].includes(slug)
      ? { robots: { index: false, follow: true } }
      : {}),
  };
}

function ProductGrid(){return <ShopCatalog products={products.map(p=>({slug:p.slug,title:p.title,image:p.image,sku:p.sku||"",summary:short(p.summary,115),price:p.price||0}))}/>;}
export default async function Page({params}:Props){const {slug}=await params;if(Object.hasOwn(aliases,slug))permanentRedirect(aliases[slug]);const product=getProduct(slug),sourcePage=getPage(slug),adminPolicy=slug==="chinh-sach-thanh-toan"?await getAdminPaymentPolicy():null,r=sourcePage&&adminPolicy?{...sourcePage,title:adminPolicy.title,summary:adminPolicy.summary??sourcePage.summary,html:adminPolicy.body}:sourcePage;
 if(product)return <StorefrontShell><JsonLd data={{
   "@context": "https://schema.org",
   "@type": "Product",
   name: product.title,
   url: siteUrl("/" + slug),
   description: description(product),
   ...(product.sku ? { sku: product.sku } : {}),
   ...(product.image ? { image: siteUrl(product.image) } : {}),
   ...(["giong-chanh-day-ntt-one", "giong-chanh-day-ntt-gold"].includes(slug)
     ? { brand: { "@type": "Brand", name: "Ngọc Thủy Tiên" } }
     : {}),
 }}/><div className="store-wrap"><Breadcrumb section="Cây giống" href="/cua-hang" title={product.title}/><div className="store-product-detail"><header className="store-product-heading"><p className="store-kicker">CÂY GIỐNG · {product.sku}</p><h1>{product.title}</h1></header><ProductGallery images={product.gallery} title={product.title}/><div className="store-product-buy"><ProductPurchase product={cardProducts.find(p=>p.slug===slug)!}/><p className="store-product-short">{short(product.summary)}</p></div></div><section className="store-editorial"><h2>Hiểu rõ giống trước khi xuống cây</h2><p className="store-product-overview">{product.summary}</p><div className="store-prose" dangerouslySetInnerHTML={{__html:responsiveProductEditorial(product.html)}}/></section><section className="store-related"><h2>Khám phá các giống khác</h2>{products.filter(p=>p.slug!==slug).map(p=><Link prefetch={false} key={p.slug} href={"/"+p.slug}>{p.title}</Link>)}</section></div></StorefrontShell>;
 if(!r){
  try {
   if(await fetchBlogArticle(slug))permanentRedirect("/bai-viet/"+slug);
  } catch {}
  notFound();
 }
 if(["cua-hang","giong-chanh-day-ngoc-thuy-tien"].includes(slug))return <StorefrontShell><div className="store-wrap"><Breadcrumb title="Cây giống chanh dây"/><header className="store-intro"><h1>{slug==="cua-hang"?"Cửa hàng cây giống chanh dây":"Cây giống chanh dây Ngọc Thủy Tiên"}</h1><p>Tìm hiểu bốn dòng cây giống Ngọc Thủy Tiên. Chọn đúng giống theo điều kiện canh tác và mục tiêu của nhà vườn.</p><Link prefetch={false} className="premium-link" href="/#tinh-so-luong-cay">Tính số lượng cây cần trồng</Link> · <Link prefetch={false} className="premium-link" href="/gio-hang">Giỏ hàng</Link></header><ProductGrid/>{r.html.trim()&&slug!=="cua-hang"&&<div className="store-prose" dangerouslySetInnerHTML={{__html:r.html}}/>}</div></StorefrontShell>;
 if(["gio-hang","thanh-toan"].includes(slug))return <StorefrontShell><div className="store-wrap"><Breadcrumb title={r.title}/><header className="store-intro"><p className="store-kicker">CÂY GIỐNG NGỌC THỦY TIÊN</p><h1>{r.title}</h1></header><CartCheckout products={cardProducts} checkout={slug==="thanh-toan"}/></div></StorefrontShell>;
 if(slug==="tai-khoan")return <StorefrontShell><div className="store-wrap"><Breadcrumb title="Tài khoản"/><header className="store-intro"><h1>Hỗ trợ đơn hàng</h1><p>Đặt cây giống không cần tài khoản. Đội ngũ chăm sóc khách hàng xác nhận đơn qua số điện thoại đã cung cấp.</p></header><div className="store-callout"><h2>Cần tra cứu đơn hàng cũ?</h2><p>Hệ thống tài khoản cũ chưa được chuyển sang website mới. Vui lòng liên hệ CSKH; không nhập mật khẩu WordPress tại đây.</p><a className="premium-primary" href="tel:0987358181">Gọi chăm sóc khách hàng</a><Link prefetch={false} href="/gio-hang">Giỏ hàng</Link></div></div></StorefrontShell>;
 if(slug==="video-ky-thuat")return <StorefrontShell><div className="store-wrap"><Breadcrumb title="Video kỹ thuật"/><header className="store-intro"><h1>Video kỹ thuật trồng chanh dây</h1><p>Hướng dẫn trồng, chăm sóc và bảo vệ cây chanh dây.</p></header><TechnicalVideos videos={videos}/><div className="store-prose" dangerouslySetInnerHTML={{__html:r.html}}/></div></StorefrontShell>;
 return <StorefrontShell><div className="store-wrap"><Breadcrumb title={r.title}/><header className="store-intro"><h1>{r.title}</h1>{showsPolicySummary(slug)&&r.summary&&!policy(slug)&&<p>{r.summary}</p>}</header>{slug==="lien-he"&&<div className="store-contact-actions"><a href="tel:0987358181" className="premium-primary"><Phone size={18}/> Gọi CSKH</a><a href="https://zalo.me/0987358181" className="store-secondary" target="_blank" rel="noreferrer">Chat Zalo</a><a href="mailto:ngocthuytiengialai@gmail.com" className="store-secondary">Gửi email</a></div>}<article className="store-editorial">{r.extraImages[0]&&<div className="store-editorial-photo"><Image src={r.extraImages[0]} alt="" fill sizes="(max-width:900px) 92vw, 920px"/></div>}<div className="store-prose" dangerouslySetInnerHTML={{__html:r.html}}/>{r.extraImages.length>1&&<div className="store-asset-grid">{r.extraImages.slice(1).map((src,i)=><div key={src+i}><Image src={src} alt="" fill sizes="(max-width:640px) 92vw, 44vw"/></div>)}</div>}</article>{(slug.includes("ntt-one")||slug==="landing-page-4-loai-giong")&&<><ProductGrid/><ConsultationForm promotion/></>}{slug==="lien-he"&&<ConsultationForm/>}{policy(slug)&&<div className="store-related"><h2>Chính sách khác</h2>{pages.filter(p=>policy(p.slug)&&p.slug!==slug).map(p=><Link prefetch={false} key={p.slug} href={"/"+p.slug}>{p.title}</Link>)}</div>}</div></StorefrontShell>;
}
