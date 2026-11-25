import type { Metadata } from "next";
import Home from "@/components/home-page";
import { PremiumHero,NurseryJourney } from "@/components/premium-static";
import { posts, articleCard } from "@/data/storefront";
import { JsonLd } from "@/components/json-ld";
import { organizationId, siteUrl } from "@/lib/site-seo";

export const metadata: Metadata = { alternates: { canonical: "/" } };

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
