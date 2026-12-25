import "server-only";
import { normalizeLegacySiteDomain, normalizeSiteUrl } from "@/lib/site-domain";
import { backendOrigin } from "@/lib/backend-origin";
import { fetchCachedPublicJson } from "@/lib/public-redis-cache";
import { consolidatedLocationArticleSet } from "@/data/location-articles";
import { editorialRedirectArticleSlugSet } from "@/data/editorial-redirect-slugs";

export type BlogCategory = { id: number; name: string; slug: string };
export type BlogBlock = {
  type: "text" | "rich_text" | "video_link" | "image" | "video" | "youtube" | "social";
  data: { html?: string; url?: string; path?: string; text?: string; alt?: string; label?: string };
};

type BlogRecord = {
  id: number;
  slug: string;
  title: string;
  category: string | null;
  categories: BlogCategory[];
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
  updated_at?: string | null;
  content_blocks?: BlogBlock[];
};

type Pagination<T> = {
  data: T[];
  meta?: { current_page: number; last_page: number; total: number; per_page: number };
  last_page?: number;
  total?: number;
};

export type BlogArticle = {
  slug: string;
  title: string;
  category: string;
  categories: BlogCategory[];
  summary: string;
  image: string;
  shareImage: string;
  sourceUrl: string;
  body?: string | null;
  blocks?: BlogBlock[];
  seoTitle: string;
  seoDescription: string;
  socialTitle: string;
  socialDescription: string;
  shareAlt: string;
  indexable: boolean;
  publishedAt?: string;
  updatedAt?: string;
};

export function blogApiOrigin(): string {
  const origin = backendOrigin();
  if (!origin) throw new Error("API_BASE_URL or NEXT_PUBLIC_API_URL is required to serve articles.");
  return origin.origin;
}

export function safeWebUrl(value?: string | null): string | undefined {
  if (!value) return;
  try {
    const url = new URL(value);
    if (url.protocol === "https:" || url.protocol === "http:") return normalizeSiteUrl(url).href;
  } catch {
    return;
  }
}

export function externalEditorialSource(value?: string | null): string | undefined {
  const url = safeWebUrl(value);
  if (!url) return;
  return new URL(url).hostname.replace(/^www\./, "") === "chanhdayngocthuytien.vn" ? undefined : url;
}

function safeImage(value?: string | null): string {
  return safeWebUrl(value) ?? (value?.startsWith("/") && !value.startsWith("//") ? value : "/images/logo-ngoc-thuy-tien.png");
}

function fromApi(record: BlogRecord): BlogArticle {
  const categories = record.categories ?? [];
  const image = safeImage(record.image_url);

  const text = (value?: string | null) => normalizeLegacySiteDomain(value ?? "");

  return {
    slug: record.slug,
    title: text(record.title),
    category: categories[0]?.name ?? record.category ?? "",
    categories,
    summary: text(record.excerpt),
    image,
    shareImage: safeWebUrl(record.social_image_url) ?? image,
    sourceUrl: safeWebUrl(record.source_url) ?? "",
    body: record.body ? text(record.body) : record.body,
    blocks: record.content_blocks,
    seoTitle: text(record.seo_title || record.title),
    seoDescription: text(record.seo_description || record.excerpt || record.title),
    socialTitle: text(record.social_title || record.seo_title || record.title),
    socialDescription: text(record.social_description || record.seo_description || record.excerpt || record.title),
    shareAlt: record.social_image_alt || record.title,
    indexable: record.allow_indexing !== false,
    publishedAt: record.published_at ?? undefined,
    updatedAt: record.updated_at ?? undefined,
  };
}

const htmlEntities: Record<string, string> = {
  "&": "&amp;", "<": "&lt;", ">": "&gt;", "\"": "&quot;", "'": "&#39;",
};
const escapeHtml = (value: string) => value.replace(/[&<>"']/g, character => htmlEntities[character] ?? character);

function safeMediaUrl(value?: string): string | undefined {
  return safeWebUrl(value) ?? (value?.startsWith("/") && !value.startsWith("//") ? value : undefined);
}

function youtubeEmbedUrl(value?: string): string | undefined {
  if (!value) return;
  try {
    const url = new URL(value);
    let id = url.hostname === "youtu.be" ? url.pathname.slice(1) : url.searchParams.get("v") ?? "";
    if (url.pathname.startsWith("/embed/")) id = url.pathname.split("/")[2] ?? "";
    if (["youtube.com", "www.youtube.com", "m.youtube.com", "youtu.be"].includes(url.hostname) && /^[A-Za-z0-9_-]{11}$/.test(id)) {
      return `https://www.youtube-nocookie.com/embed/${id}`;
    }
  } catch {
    return;
  }
}

export function articleBodyHtml(article: BlogArticle): string {
  const blocks = (article.blocks ?? []).map(block => {
    const data = block.data ?? {};
    if (block.type === "text" || block.type === "rich_text") return normalizeLegacySiteDomain(data.html ?? "");
    if (block.type === "image") {
      const url = safeMediaUrl(data.url);
      return url ? `<figure><img src="${escapeHtml(url)}" alt="${escapeHtml(data.alt ?? "")}" loading="lazy"></figure>` : "";
    }
    if (block.type === "video") {
      const url = safeMediaUrl(data.url);
      return url ? `<video controls preload="metadata" src="${escapeHtml(url)}"></video>` : "";
    }
    if (block.type === "video_link") {
      const url = safeMediaUrl(data.url);
      return url ? `<video controls preload="metadata" src="${escapeHtml(url)}"></video>` : "";
    }
    if (block.type === "youtube") {
      const url = youtubeEmbedUrl(data.url);
      return url ? `<div class="article-video"><iframe src="${escapeHtml(url)}" title="Video kỹ thuật chanh dây" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe></div>` : "";
    }
    if (block.type === "social") {
      const url = safeWebUrl(data.url);
      return url ? `<p><a href="${escapeHtml(url)}" rel="nofollow noopener noreferrer">${escapeHtml(data.label ?? url)}</a></p>` : "";
    }
    return "";
  }).join("\n");

  return blocks.trim() ? blocks : (article.body ?? "");
}

async function request(path: string): Promise<Response> {
  return fetchCachedPublicJson(new URL(path, blogApiOrigin()), 300, 8000);
}

export async function fetchBlogPage(page = 1, perPage = 12) {
  const response = await request(`/api/bai-viet?page=${page}&per_page=${perPage}`);
  if (!response.ok) throw new Error("Article list unavailable");
  const result: Pagination<BlogRecord> = await response.json();
  return {
    articles: result.data.map(fromApi),
    lastPage: result.meta?.last_page ?? result.last_page ?? 1,
    total: result.meta?.total ?? result.total ?? result.data.length,
  };
}

export async function fetchBlogList(): Promise<BlogArticle[]> {
  const first = await fetchBlogPage(1, 100);
  const remaining = await Promise.all(
    Array.from({ length: first.lastPage - 1 }, (_, index) => fetchBlogPage(index + 2, 100)),
  );
  return first.articles.concat(remaining.flatMap(page => page.articles))
    .filter(article => !consolidatedLocationArticleSet.has(article.slug) && !editorialRedirectArticleSlugSet.has(article.slug));
}

export async function fetchBlogArticle(slug: string): Promise<BlogArticle | undefined> {
  const response = await request(`/api/bai-viet/${encodeURIComponent(slug)}`);
  if (response.status === 404) return;
  if (!response.ok) throw new Error("Article unavailable");
  return fromApi(await response.json());
}
