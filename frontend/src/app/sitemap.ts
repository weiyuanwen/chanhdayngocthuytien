import type { MetadataRoute } from "next";
import { cacheLife } from "next/cache";
import { fetchBlogList } from "@/data/blog-api";
import { contentOrigin, sitemapEnabled } from "@/lib/public-site-settings";
import { siteUrl } from "@/lib/site-seo";

export default async function sitemap(): Promise<MetadataRoute.Sitemap> {
  "use cache";
  cacheLife("minutes");
  if (!await sitemapEnabled()) return [];
  const origin = contentOrigin();
  const [articles, staticPages, products] = origin ? await Promise.all([
    fetchBlogList(origin).catch(() => []),
    fetch(`${origin}/api/homepage`, { signal: AbortSignal.timeout(4000) }).then(async (response) => {
      if (!response.ok) return [];
      const content: { static_pages?: { slug: string }[] } = await response.json();
      return content.static_pages ?? [];
    }).catch(() => []),
    fetch(`${origin}/api/products?per_page=100`, { signal: AbortSignal.timeout(4000) }).then(async (response) => {
      if (!response.ok) return [];
      const first: { data: { slug: string }[]; last_page: number } = await response.json();
      const pages = await Promise.all(Array.from({ length: first.last_page - 1 }, async (_, index) => {
        const next = await fetch(`${origin}/api/products?per_page=100&page=${index + 2}`, {
          signal: AbortSignal.timeout(4000),
        });
        if (!next.ok) throw new Error("Product list unavailable");
        return (await next.json() as { data: { slug: string }[] }).data;
      }));
      return first.data.concat(pages.flat());
    }).catch(() => []),
  ]) : [[], [], []];
  return [
    { url: siteUrl("/") },
    { url: siteUrl("/video-ky-thuat") },
    { url: siteUrl("/bai-viet") },
    ...products.map(({ slug }) => ({ url: siteUrl(`/san-pham/${slug}`) })),
    { url: siteUrl("/lien-he") },
    ...staticPages.filter(({ slug }) => slug !== "lien-he").map(({ slug }) => ({ url: siteUrl(`/trang/${slug}`) })),
    ...articles.filter(({ indexable }) => indexable).map(({ slug }) => ({ url: siteUrl(`/bai-viet/${slug}`) })),
  ];
}
