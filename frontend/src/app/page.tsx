import type { Metadata } from "next";
import Home from "@/components/home-page";
import { PremiumHero,NurseryJourney } from "@/components/premium-static";
import { posts, articleCard } from "@/data/storefront";
import { JsonLd } from "@/components/json-ld";
import { organizationId, pageMetadata, siteUrl } from "@/lib/site-seo";

export const metadata: Metadata = pageMetadata({
  path: "/",
  title: "Cây giống chanh dây Tây Nguyên",
  description: "Chanh Dây Ngọc Thủy Tiên là vườn ươm tại Chư Sê, Gia Lai. Xem các giống chanh dây NTT One, NTT Gold, SUMMIT và Đài Nông 1, được tư vấn chọn giống theo vùng trồng.",
});

export default function Page() {
  return <>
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
    <Home articles={posts.slice(0,3).map(articleCard)} hero={<PremiumHero/>} journey={<NurseryJourney/>}/>
  </>;
}
