import { featuredNavigation } from "@/data/featured-navigation";
import { productPath } from "@/data/seedling-navigation";
import type { MetadataRoute } from "next";
import { connection } from "next/server";
import { records, canonicalOrigin } from "@/data/storefront";
import { fetchBlogList } from "@/data/blog-api";
import { noindexCategorySlugs } from "@/components/journal-page";

export default async function sitemap(): Promise<MetadataRoute.Sitemap> {
  await connection();
  const excluded = new Set(["trang-chu", "trang-chu-ntt-v4", "video-kinh-nghiem-trong-chanh-day", "landing-page-4-loai-giong", "ntt-one-2", "tai-khoan", "gio-hang", "thanh-toan"]);
  const articles = await fetchBlogList();
  const entries: MetadataRoute.Sitemap = [
    { url: canonicalOrigin + "/" },
    ...featuredNavigation.map(({ href }) => ({ url: canonicalOrigin + href })),
    ...records.filter(record => !excluded.has(record.slug)).map(record => ({
      url: canonicalOrigin + (record.kind === "product" ? productPath(record.slug) : "/" + record.slug),
      ...(record.modified ? { lastModified: new Date(record.modified) } : {}),
    })),
    ...articles.filter(article => article.indexable).map(article => ({
      url: canonicalOrigin + "/bai-viet/" + article.slug,
      ...(article.updatedAt ? { lastModified: new Date(article.updatedAt) } : {}),
    })),
    ...Array.from(new Map(articles.flatMap(article => article.categories).map(category => [category.slug, category])).values())
      .filter(category => !noindexCategorySlugs.has(category.slug))
      .map(category => ({ url: canonicalOrigin + "/danh-muc/" + category.slug })),
  ];
  // Keep the first canonical entry when a featured page also exists in the content catalog.
  return Array.from(new Map(entries.slice().reverse().map(entry => [entry.url, entry])).values()).reverse();
}
