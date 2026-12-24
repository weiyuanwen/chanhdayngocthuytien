import styles from "./landing-preview.module.css";
import type { Metadata } from "next";
import Image from "next/image";
import Link from "next/link";
import { Suspense } from "react";
import { connection } from "next/server";
import { HighlandsMap } from "@/components/highlands-map";
import Home from "@/components/home-page";
import { PremiumHero,NurseryJourney } from "@/components/premium-static";
import { fetchBlogList } from "@/data/blog-api";
import { JsonLd } from "@/components/json-ld";
import { NewsletterPopupLoader } from "@/components/newsletter-popup-loader";
import { organizationId, pageMetadata, siteUrl } from "@/lib/site-seo";

const homeMetadata = pageMetadata({
  path: "/",
  title: "Cây giống chanh dây Tây Nguyên",
  description: "Chanh Dây Ngọc Thủy Tiên là vườn ươm tại Chư Sê, Gia Lai. Xem các giống chanh dây NTT One, NTT Gold, SUMMIT và Đài Nông 1, được tư vấn chọn giống theo vùng trồng.",
});

export const metadata: Metadata = {
  ...homeMetadata,
  alternates: {
    ...homeMetadata.alternates,
    media: { "only screen and (max-width: 640px)": "https://m.chanhdayngocthuytien.vn/" },
  },
};

async function LatestArticles() {
  await connection();
  const articles = (await fetchBlogList()).slice(0, 4);
  return articles.map((article, i) => <Link prefetch={false} href={`/bai-viet/${article.slug}`} className="article-card" key={article.slug}>
    <div className="article-image"><Image src={article.image} alt="" fill unoptimized sizes="(max-width: 640px) calc(100vw - 38px), (max-width: 900px) calc(50vw - 48px), 448px"/><span>0{i + 1}</span></div>
    <div className="article-meta"><span>{article.category || "Kiến thức nhà vườn"}</span><span>{(article.publishedAt ?? "").slice(0, 10).split("-").reverse().join("/")}</span></div>
    <h3>{article.title}</h3><p className="article-summary">{article.summary.slice(0, 220)}</p><span className="article-link">Đọc bài viết</span>
  </Link>);
}

// Same card boxes as the real list, so the sections below do not jump.
const articlePlaceholders = Array.from({ length: 4 }, (_, i) => <div className="article-card" aria-hidden="true" key={i}>
  <div className="article-image"/><div className="article-meta"><span>&nbsp;</span></div><h3>&nbsp;</h3><p className="article-summary">&nbsp;</p><span className="article-link">&nbsp;</span>
</div>);

export default function Page() {
  return <>
    <NewsletterPopupLoader />
    <JsonLd data={{
      "@context": "https://schema.org",
      "@graph": [
        {
          "@type": "Organization",
          "@id": organizationId,
          name: "Công ty TNHH SX & TM Ngọc Thủy Tiên",
          alternateName: "Chanh Dây Ngọc Thủy Tiên",
          url: siteUrl("/"),
          logo: siteUrl("/images/logo-ngoc-thuy-tien.png"),
          telephone: "+84987358181",
          email: "ngocthuytiengialai@gmail.com",
          taxID: "5901198058",
          address: { "@type": "PostalAddress", streetAddress: "Thôn Hăngring, Xã Chư Sê", addressRegion: "Gia Lai", addressCountry: "VN" },
          sameAs: ["https://www.facebook.com/chanhdayngocthuytien/", "https://www.tiktok.com/@mr_ngocchanhday"],
        },
        {
          "@type": "WebSite",
          "@id": siteUrl("/#website"),
          url: siteUrl("/"),
          name: "Ngọc Thủy Tiên",
          inLanguage: "vi",
          publisher: { "@id": organizationId },
        },
      ],
    }} />
    <div className={styles.preview}>
      {/* Only the article cards wait for the API; the hero is sent immediately. */}
      <Home articles={<Suspense fallback={articlePlaceholders}><LatestArticles/></Suspense>} hero={<PremiumHero/>} journey={<><NurseryJourney/><HighlandsMap/></>}/>
    </div>
  </>;
}
