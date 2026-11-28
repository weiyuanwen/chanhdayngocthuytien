import type { MetadataRoute } from "next";
import { sitemapEnabled } from "@/lib/public-site-settings";
import { siteUrl } from "@/lib/site-seo";

export default async function robots(): Promise<MetadataRoute.Robots> {
  return {
    rules: { userAgent: "*", allow: "/", disallow: "/api/" },
    sitemap: await sitemapEnabled() ? siteUrl("/sitemap.xml") : undefined,
  };
}
