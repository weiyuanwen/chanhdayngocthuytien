import styles from "./landing-preview.module.css";
import type { Metadata } from "next";
import { connection } from "next/server";
import { HighlandsMap } from "@/components/highlands-map";
import Home from "@/components/home-page";
import { PremiumHero,NurseryJourney } from "@/components/premium-static";
import { fetchBlogList } from "@/data/blog-api";
import { JsonLd } from "@/components/json-ld";
import { NewsletterPopupLoader } from "@/components/newsletter-popup-loader";
import { organizationId, pageMetadata, siteUrl } from "@/lib/site-seo";

export const metadata: Metadata = pageMetadata({
  path: "/",
  title: "Cây giống chanh dây Tây Nguyên",
  description: "Chanh Dây Ngọc Thủy Tiên là vườn ươm tại Chư Sê, Gia Lai. Xem các giống chanh dây NTT One, NTT Gold, SUMMIT và Đài Nông 1, được tư vấn chọn giống theo vùng trồng.",
});

export default async function Page() {
  await connection();
  const articles = (await fetchBlogList()).slice(0, 4);
  return <>
    <NewsletterPopupLoader />
    <JsonLd data={{
      "@context": "https://schema.org",
      "@type": "Organization",
      "@id": organizationId,
      name: "Công ty TNHH SX & TM Ngọc Thủy Tiên",
      url: siteUrl("/"),
      logo: siteUrl("/images/logo-ngoc-thuy-tien.png"),
      telephone: "+84987358181",
      address: { "@type": "PostalAddress", streetAddress: "Thôn Hăngring, Xã Chư Sê", addressRegion: "Gia Lai", addressCountry: "VN" },
    }} />
    <div className={styles.preview}>
    <Home articles={articles.map(article => ({
      slug: article.slug,
      title: article.title,
      summary: article.summary.slice(0, 220),
      image: article.image,
      date: article.publishedAt ?? "",
      category: article.category || "Kiến thức nhà vườn",
    }))} hero={<PremiumHero/>} journey={<><NurseryJourney/><HighlandsMap/></>}/>
    </div>
  </>;
}
