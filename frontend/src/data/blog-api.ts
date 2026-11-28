
import { articles, type JournalArticle } from "./articles";

type BlogBlock = {
  type: "text" | "rich_text" | "video_link" | "image" | "video" | "youtube" | "social";
  data: { html?: string; url?: string; alt?: string; label?: string };
};

type BlogRecord = {
  slug: string;
  title: string;
  category: string | null;
  excerpt: string | null;
  image_url: string | null;
  source_url: string | null;
  body: string | null;
  seo_title?: string | null;
  seo_description?: string | null;
  social_title?: string | null;
  social_description?: string | null;
  social_image_url?: string | null;
  social_image_alt?: string | null;
  allow_indexing?: boolean;
  published_at?: string | null;
  updated_at?: string;
  content_blocks?: BlogBlock[];
};

export type BlogArticle = JournalArticle & { blocks?: BlogBlock[]; body?: string | null;
  seoTitle: string; seoDescription: string; socialTitle: string; socialDescription: string;
  shareAlt: string; indexable: boolean; publishedAt?: string; updatedAt?: string;
};



function fromApi(record: BlogRecord): BlogArticle {
  const original = articles.find((article) => article.slug === record.slug);
  const image = safeWebUrl(record.image_url) ?? (record.image_url?.startsWith("/") && !record.image_url.startsWith("//") ? record.image_url : null)
    ?? original?.image ?? "/images/logo-ngoc-thuy-tien.png";

  return {
    slug: record.slug,
    title: record.title,
    category: record.category ?? "",
    summary: record.excerpt ?? "",
    image,
    shareImage: safeWebUrl(record.social_image_url) ?? (original && original.image === image ? original.shareImage : image),
    seoTitle: record.seo_title || `${record.title} | Ngọc Thủy Tiên`,
    seoDescription: record.seo_description || record.excerpt || record.title,
    socialTitle: record.social_title || record.seo_title || record.title,
    socialDescription: record.social_description || record.seo_description || record.excerpt || record.title,
    shareAlt: record.social_image_alt || record.title,
    indexable: record.allow_indexing !== false,
    publishedAt: record.published_at ?? undefined,
    updatedAt: record.updated_at,
    imageWidth: original?.imageWidth ?? 900,
    imageHeight: original?.imageHeight ?? 500,
    imageAlt: record.title,
    sourceUrl: externalEditorialSource(record.source_url) ?? "",
    readingTime: original?.readingTime ?? "",
    sections: [],
    blocks: record.content_blocks,
    body: record.body,
  };
}

export function safeWebUrl(value?: string | null): string | undefined {
  if (!value) return;
  try {
    const url = new URL(value);
    if (url.protocol === "https:" || url.protocol === "http:") return url.href;
  } catch {
    return;
  }
}

export function externalEditorialSource(value?: string | null) {
  const url = safeWebUrl(value);
  if (!url) return;
  const host = new URL(url).hostname.replace(/^www\./, "");
  return host === "chanhdayngocthuytien.vn" ? undefined : url;
}

export async function fetchBlogPage(origin = "", page = 1, perPage = 12) {
  const response = await fetch(`${origin}/api/articles?page=${page}&per_page=${perPage}`, {
    signal: AbortSignal.timeout(4000),
  });
  if (!response.ok) throw new Error("Article list unavailable");
  const result: { data: BlogRecord[]; last_page: number; total: number } = await response.json();
  return { articles: result.data.map(fromApi), lastPage: result.last_page, total: result.total };
}

export async function fetchBlogList(origin: string): Promise<BlogArticle[]> {
  const first = await fetchBlogPage(origin, 1, 100);
  const remaining = await Promise.all(
    Array.from({ length: first.lastPage - 1 }, (_, index) => fetchBlogPage(origin, index + 2, 100)),
  );
  return first.articles.concat(remaining.flatMap(page => page.articles));
}

export async function fetchBlogArticle(origin: string, slug: string): Promise<BlogArticle | undefined> {
  const response = await fetch(`${origin}/api/articles/${encodeURIComponent(slug)}`, {
    signal: AbortSignal.timeout(4000),
  });
  if (response.status === 404) return;
  if (!response.ok) throw new Error("Article unavailable");
  return fromApi(await response.json());
}
