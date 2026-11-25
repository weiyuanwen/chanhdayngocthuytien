import type { MetadataRoute } from "next";
import { articles } from "@/data/articles";
import { siteUrl } from "@/lib/site-seo";

export default function sitemap(): MetadataRoute.Sitemap {
  return [
    { url: siteUrl("/") },
    ...articles.map(({ slug }) => ({ url: siteUrl(`/bai-viet/${slug}`) })),
  ];
}
