import Link from "next/link";
import Image from "next/image";
import { ArrowRight } from "lucide-react";
import { StorefrontShell,Breadcrumb } from "@/components/storefront-shell";
import { pages } from "@/data/storefront";
import { pageMetadata } from "@/lib/site-seo";
import { fetchBlogList, type BlogArticle } from "@/data/blog-api";
import { retainedLocationArticleSlugs } from "@/data/location-articles";
const regionDescription = "Khám phá thông tin cung ứng cây giống chanh dây tại các vùng trồng Tây Nguyên và liên hệ đội ngũ kỹ thuật để trao đổi về điều kiện canh tác.";
export const metadata = pageMetadata({
  path: "/khu-vuc",
  title: "Khu vực cung ứng cây giống chanh dây",
  description: regionDescription,
});
const regions=["gia-lai","dak-lak","kon-tum","dak-nong","lam-dong"];
export default async function Page(){
  let articles: BlogArticle[] = [];
  try {
    articles = await fetchBlogList();
  } catch {
    // Keep the regional directory available if the article API is temporarily down.
  }
  const locationArticles = retainedLocationArticleSlugs
    .map(slug => articles.find(article => article.slug === slug))
    .filter((article): article is BlogArticle => article !== undefined);
  const regionalPages = regions
    .map(slug => pages.find(page => page.slug === "giong-chanh-day-" + slug))
    .filter(page => !!page);

  return <StorefrontShell><div className="store-wrap">
    <Breadcrumb title="Khu vực cung ứng"/>
    <header className="store-intro"><h1>Khu vực cung ứng cây giống chanh dây</h1><p>{regionDescription}</p></header>
    <section aria-labelledby="regional-coverage-title">
      <h2 id="regional-coverage-title">Thông tin theo khu vực</h2>
      <div className="store-articles">{regionalPages.map(page=><Link prefetch={false} className="store-article-card" key={page.slug} href={"/"+page.slug}>
        <div className="store-article-photo"><Image src={page.extraImages[0]||"/images/nursery/nursery-800.webp"} alt="" fill sizes="(max-width:640px) 92vw, 360px"/></div>
        <div className="store-article-copy"><h3>{page.title}</h3><span>Tìm hiểu khu vực <ArrowRight size={17}/></span></div>
      </Link>)}</div>
    </section>
    {locationArticles.length > 0 && <section aria-labelledby="local-seedling-guides-title">
      <h2 id="local-seedling-guides-title">Bài viết theo địa bàn</h2>
      <div className="store-articles">{locationArticles.map(article=><Link prefetch={false} className="store-article-card" key={article.slug} href={`/bai-viet/${article.slug}`}>
        <div className="store-article-photo"><Image src={article.image||"/images/nursery/nursery-800.webp"} alt={article.title} fill sizes="(max-width:640px) 92vw, 360px" unoptimized/></div>
        <div className="store-article-copy"><h3>{article.title}</h3><span>Đọc thông tin và liên hệ tư vấn <ArrowRight size={17}/></span></div>
      </Link>)}</div>
    </section>}
  </div></StorefrontShell>;
}
