import overview from "./seedling-overview.module.css";
import type { Metadata } from "next";
import { cacheLife } from "next/cache";
import { showsPolicySummary } from "@/lib/policy-page";
import Link from "next/link";
import Image from "next/image";
import { notFound, permanentRedirect } from "next/navigation";
import { pages,products,getPage,getProduct,description,videos } from "@/data/storefront";
import { fetchBlogArticle } from "@/data/blog-api";
import { StorefrontShell,Breadcrumb } from "@/components/storefront-shell";
import { CartCheckout } from "@/components/commerce-cart";
import { ConsultationForm } from "@/components/consultation-form";
import { TechnicalVideos } from "@/components/technical-videos";
import { ShopCatalog } from "@/components/shop-catalog";
import { pageMetadata } from "@/lib/site-seo";
import { productPath } from "@/data/seedling-navigation";
import { Phone } from "lucide-react";
import { getStaticPage, staticPageMetadata, StaticContentPage } from "@/components/static-content-page";
import { NurseryAboutPage } from "@/components/nursery-about-page";
type Props={params:Promise<{slug:string}>};
export const ensureStatic = "navigation";
const aliases:Record<string,string>={"trang-chu":"/","trang-chu-ntt-v4":"/","ntt-one":"/san-pham/chanh-day-ntt-one","ntt-one-2":"/san-pham/chanh-day-ntt-one","landing-page-4-loai-giong":"/cua-hang","cach-thu-phan-chanh-day-bang-tay":"/bai-viet/cach-thu-phan-chanh-day-bang-tay-thoi-diem-va-cach-lam-dung","nhen-trang-hai-chanh-day":"/bai-viet/nhen-trang-hai-chanh-day-trieu-chung-va-cach-phong-tri","giong-chanh-day-ntt-one-giai-phap-nang-cao-hieu-qua-canh-tac-cho-nha-vuon":"/san-pham/chanh-day-ntt-one","video-kinh-nghiem-trong-chanh-day":"/video-ky-thuat"};
const short=(s:string,max=210)=>s.length<=max?s:s.slice(0,max).replace(/\s+\S*$/,"")+"…";
const cardProducts=products.map(p=>({slug:p.slug,title:p.title,image:p.image,price:p.price||0,regularPrice:p.regularPrice||0}));
const policy=(s:string)=>s.startsWith("chinh-sach-")||["giai-quyet-phan-anh-yeu-cau-khieu-nai","giao-hang-van-chuyen","thoa-thuan-nguoi-dung"].includes(s);
export function generateStaticParams(){return [...new Set([...pages,...products].map(r=>r.slug).concat(Object.keys(aliases)))].map(slug=>({slug}));}
const appPageSlugs = new Set(["cua-hang", "gio-hang", "thanh-toan", "tai-khoan", "video-ky-thuat", "lien-he"]);

function managedPage(slug: string) {
  if (appPageSlugs.has(slug) || Object.hasOwn(aliases, slug) || getProduct(slug)) return null;
  return getStaticPage(slug);
}

const pageCopy: Record<string, { title?: string; description: string }> = {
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
  if (slug === "gioi-thieu") return pageMetadata({
    path: "/gioi-thieu", title: "Giới thiệu nhà vườn Ngọc Thủy Tiên",
    description: "Tìm hiểu Công ty Ngọc Thủy Tiên, vườn ươm cây giống tại Chư Sê, Gia Lai và cách nhà vườn hỗ trợ bà con khi chọn cây.",
    image: "/images/nursery/support.jpg",
  });
  if (slug === "giong-chanh-day-ngoc-thuy-tien") return pageMetadata({
    path: "/giong-chanh-day-ngoc-thuy-tien", title: "Danh mục giống chanh dây Ngọc Thủy Tiên",
    description: "Xem và so sánh NTT ONE, NTT GOLD, Đài Nông 1 và SUMMIT. Tra cứu thông tin từng giống trước khi gửi yêu cầu đặt cây.",
    image: "/images/nursery/nursery-800.webp",
  });
  const record = getProduct(slug) || getPage(slug);
  const adminPage = await managedPage(slug);
  if (adminPage && (slug === "gioi-thieu" || !record)) return staticPageMetadata(adminPage);
  if (!record) return {};
  const copy = pageCopy[slug];
  const metadata = pageMetadata({
      path: "/" + slug,
      title: adminPage?.title ?? copy?.title ?? record.title,
      description: adminPage?.summary?.trim() || copy?.description || description(record),
      image: record.image || record.extraImages[0],
  });
  return {
    ...metadata,
    ...(slug === "giong-chanh-day-ngoc-thuy-tien"
      ? { title: { absolute: adminPage?.title ?? record.title } }
      : {}),
    ...(["gio-hang", "thanh-toan", "tai-khoan"].includes(slug)
      ? { robots: { index: false, follow: true } }
      : {}),
  };
}

async function hasLegacyArticle(slug: string): Promise<boolean> {
  "use cache";
  cacheLife("minutes");
  return Boolean(await fetchBlogArticle(slug));
}

function ProductGrid(){return <ShopCatalog products={products.map(p=>({slug:p.slug,title:p.title,image:p.image,sku:p.sku||"",summary:short(p.summary,115),price:p.price||0}))}/>;}
export default async function Page({params}:Props){const {slug}=await params;if(Object.hasOwn(aliases,slug))permanentRedirect(aliases[slug]);const product=getProduct(slug),sourcePage=getPage(slug),adminPage=await managedPage(slug),r=sourcePage&&adminPage?{...sourcePage,title:adminPage.title,summary:adminPage.summary??sourcePage.summary,html:adminPage.body}:sourcePage;
 if(slug==="gioi-thieu") return <NurseryAboutPage/>;
 if(product)permanentRedirect(productPath(product.slug));
 if(adminPage && (slug==="gioi-thieu" || !r))return <StaticContentPage page={adminPage}/>;
 if(slug==="gioi-thieu" && r)return <StaticContentPage page={{slug,title:r.title,summary:r.summary,body:r.html,source_url:r.url}}/>;
 if(!r){
  if (await hasLegacyArticle(slug)) permanentRedirect("/bai-viet/" + slug);
  notFound();
 }
 if (slug === "giong-chanh-day-ngoc-thuy-tien") {
  return (
   <StorefrontShell>
    <div className="store-wrap">
     <Breadcrumb title={r.title} />
     <header className={overview.intro}>
      <div className="store-intro">
       <h1>Danh mục giống chanh dây</h1>
       <p>Đối chiếu các dòng NTT ONE, NTT GOLD, Đài Nông 1 và SUMMIT. Chọn từng giống để xem thông tin trước khi gửi yêu cầu đặt cây.</p>
       <div className={overview.actions}>
        <Link href="/#tinh-so-luong-cay" className="store-secondary">Tính số cây cần trồng</Link>
        <Link href="/gio-hang" className="premium-link">Giỏ hàng</Link>
       </div>
      </div>
      <Image src="/images/nursery/nursery-800.webp" alt="Vườn ươm cây giống Ngọc Thủy Tiên" width={800} height={450} sizes="(max-width: 720px) 90vw, 38vw" className={overview.photo} />
     </header>
     <section aria-labelledby="seedling-options">
      <h2 id="seedling-options" className={overview.sectionTitle}>Các giống chanh dây</h2>
      <ProductGrid />
     </section>
     <section className={overview.details} aria-labelledby="choose-seedling-title">
      <h2 id="choose-seedling-title">Chọn giống cho vườn của bạn</h2>
      <div className="store-prose"><p>Khi chọn giống, hãy cân nhắc điều kiện đất, khí hậu, nguồn nước và mục tiêu tiêu thụ. Mở từng trang giống để xem thông tin chi tiết, hoặc dùng chức năng so sánh trong danh mục.</p>
      <p>Nếu cần trao đổi về số lượng cây và lịch giao dự kiến, <Link href="/lien-he">liên hệ chăm sóc khách hàng</Link>.</p></div>
     </section>
    </div>
   </StorefrontShell>
  );
 }
 if (slug === "cua-hang") return <StorefrontShell><div className="store-wrap"><Breadcrumb title="Cây giống chanh dây"/><header className="store-intro"><h1>Cửa hàng cây giống chanh dây</h1><p>Tìm hiểu bốn dòng cây giống Ngọc Thủy Tiên. Chọn đúng giống theo điều kiện canh tác và mục tiêu của nhà vườn.</p><Link prefetch={false} className="premium-link" href="/#tinh-so-luong-cay">Tính số lượng cây cần trồng</Link> · <Link prefetch={false} className="premium-link" href="/gio-hang">Giỏ hàng</Link></header><ProductGrid/></div></StorefrontShell>;
 if(["gio-hang","thanh-toan"].includes(slug))return <StorefrontShell><div className="store-wrap"><Breadcrumb title={r.title}/><header className="store-intro"><p className="store-kicker">CÂY GIỐNG NGỌC THỦY TIÊN</p><h1>{r.title}</h1></header><CartCheckout products={cardProducts} checkout={slug==="thanh-toan"}/></div></StorefrontShell>;
 if(slug==="tai-khoan")return <StorefrontShell><div className="store-wrap"><Breadcrumb title="Tài khoản"/><header className="store-intro"><h1>Hỗ trợ đơn hàng</h1><p>Đặt cây giống không cần tài khoản. Đội ngũ chăm sóc khách hàng xác nhận đơn qua số điện thoại đã cung cấp.</p></header><div className="store-callout"><h2>Cần tra cứu đơn hàng cũ?</h2><p>Hệ thống tài khoản cũ chưa được chuyển sang website mới. Vui lòng liên hệ CSKH; không nhập mật khẩu WordPress tại đây.</p><a className="premium-primary" href="tel:0987358181">Gọi chăm sóc khách hàng</a><Link prefetch={false} href="/gio-hang">Giỏ hàng</Link></div></div></StorefrontShell>;
 if(slug==="video-ky-thuat")return <StorefrontShell><div className="store-wrap"><Breadcrumb title="Video kỹ thuật"/><header className="store-intro"><h1>Video kỹ thuật trồng chanh dây</h1><p>Hướng dẫn trồng, chăm sóc và bảo vệ cây chanh dây.</p></header><TechnicalVideos videos={videos}/><div className="store-prose" dangerouslySetInnerHTML={{__html:r.html}}/></div></StorefrontShell>;
 return <StorefrontShell><div className="store-wrap"><Breadcrumb title={r.title}/><header className="store-intro"><h1>{r.title}</h1>{showsPolicySummary(slug)&&r.summary&&!policy(slug)&&<p>{r.summary}</p>}</header>{slug==="lien-he"&&<div className="store-contact-actions"><a href="tel:0987358181" className="premium-primary"><Phone size={18}/> Gọi CSKH</a><a href="https://zalo.me/0987358181" className="store-secondary" target="_blank" rel="noreferrer">Chat Zalo</a><a href="mailto:ngocthuytiengialai@gmail.com" className="store-secondary">Gửi email</a></div>}<article className="store-editorial">{r.extraImages[0]&&<div className="store-editorial-photo"><Image src={r.extraImages[0]} alt="" fill sizes="(max-width:900px) 92vw, 920px"/></div>}<div className="store-prose" dangerouslySetInnerHTML={{__html:r.html}}/>{r.extraImages.length>1&&<div className="store-asset-grid">{r.extraImages.slice(1).map((src,i)=><div key={src+i}><Image src={src} alt="" fill sizes="(max-width:640px) 92vw, 44vw"/></div>)}</div>}</article>{(slug.includes("ntt-one")||slug==="landing-page-4-loai-giong")&&<><ProductGrid/><ConsultationForm promotion/></>}{slug==="lien-he"&&<ConsultationForm/>}{policy(slug)&&<div className="store-related"><h2>Chính sách khác</h2>{pages.filter(p=>policy(p.slug)&&p.slug!==slug).map(p=><Link prefetch={false} key={p.slug} href={"/"+p.slug}>{p.title}</Link>)}</div>}</div></StorefrontShell>;
}
