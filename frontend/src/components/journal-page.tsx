import Link from "next/link";
import { connection } from "next/server";
import { notFound } from "next/navigation";
import { Breadcrumb } from "./storefront-shell";
import { JournalBrowser } from "./journal-browser";
import { fetchBlogList, type BlogArticle, type BlogCategory } from "@/data/blog-api";
import { journalPageSize } from "@/lib/journal-pagination";
import { pageMetadata } from "@/lib/site-seo";

const journalDescription = "Đọc hướng dẫn chọn giống, trồng và chăm sóc chanh dây từ Ngọc Thủy Tiên. Tìm bài viết về làm giàn, dinh dưỡng và quản lý nước tưới.";
// This category holds nearly every published article, so its paginated
// listing duplicates /kien-thuc almost page-for-page; keep it as a filter
// but out of the index until articles are split into narrower categories.
export const noindexCategorySlugs = new Set(["kinh-nghiem-trong-chanh-day"]);
export type JournalSearch = Promise<{ tim?: string | string[]; page?: string | string[] }>;
type JournalItem = { slug: string; title: string; summary: string; image: string; date: string; category: string };

function categoriesFromArticles(articles: BlogArticle[]): BlogCategory[] {
  const categories = new Map<string, BlogCategory>();
  for (const article of articles) {
    for (const category of article.categories) categories.set(category.slug, category);
  }
  return Array.from(categories.values()).sort((a, b) => a.name.localeCompare(b.name, "vi"));
}

function articlesForCategory(articles: BlogArticle[], slug?: string) {
  return slug ? articles.filter(article => article.categories.some(category => category.slug === slug)) : articles;
}

export async function journalMetadata(searchParams: JournalSearch, categorySlug?: string) {
  await connection();
  const articles = await fetchBlogList();
  const categories = categoriesFromArticles(articles);
  const category = categories.find(item => item.slug === categorySlug);
  const basePath = category ? `/danh-muc/${category.slug}` : "/kien-thuc";
  const title = category?.name ?? "Kiến thức trồng và chăm sóc chanh dây";
  const { tim, page } = await searchParams;
  const hasQuery = typeof tim === "string" ? Boolean(tim.trim()) : Boolean(tim?.length);
  const count = articlesForCategory(articles, category?.slug).length;
  const pageNumber = page === undefined ? 1 : typeof page === "string" && /^[1-9]\d*$/.test(page) ? Number(page) : 0;
  const validPage = pageNumber > 0 && pageNumber <= Math.max(1, Math.ceil(count / journalPageSize));
  const numbered = validPage && !hasQuery && pageNumber > 1;

  return {
    ...pageMetadata({
      path: numbered ? `${basePath}?page=${pageNumber}` : basePath,
      title: numbered ? `${title} – Trang ${pageNumber}` : title,
      description: journalDescription,
    }),
    ...((hasQuery || !validPage || count === 0 || (category && noindexCategorySlugs.has(category.slug)))
      ? { robots: { index: false, follow: true } } : {}),
  };
}

function card(article: BlogArticle): JournalItem {
  return {
    slug: article.slug,
    title: article.title,
    summary: article.summary.slice(0, 220),
    image: article.image,
    date: article.publishedAt ?? "",
    category: article.category || "Kiến thức nhà vườn",
  };
}

export async function JournalPage({ category, searchParams }: { category?: string; searchParams: JournalSearch }) {
  await connection();
  const allArticles = await fetchBlogList();
  const categories = categoriesFromArticles(allArticles);
  const selected = categories.find(item => item.slug === category);
  if (category && !selected) notFound();

  const articles = articlesForCategory(allArticles, selected?.slug);
  const { tim, page } = await searchParams;
  const query = typeof tim === "string" ? tim : "";
  const currentPage = Math.max(1, Math.floor(Number(page) || 1));
  const title = selected?.name ?? "Kiến thức nhà vườn";
  const newest = articles.slice(0, journalPageSize);

  return <div className="store-wrap">
    <Breadcrumb title={title} section={selected ? "Kiến thức nhà vườn" : undefined} href="/kien-thuc" />
    <header className="store-intro">
      <h1>{title}</h1>
      <p>{journalDescription}</p>
    </header>
    <nav className="store-tabs" aria-label="Danh mục bài viết">
      <Link prefetch={false} href="/kien-thuc" aria-current={!selected ? "page" : undefined}>Tất cả</Link>
      {categories.map(item => <Link prefetch={false} key={item.id} href={`/danh-muc/${item.slug}`} aria-current={selected?.id === item.id ? "page" : undefined}>
        {item.name}
      </Link>)}
    </nav>
    {newest.length === 0 ? <p>Chưa có bài viết được xuất bản.</p> : <>
      <noscript>
        <div className="store-prose">
          <h2>Bài viết mới</h2>
          <ul>{newest.map(post => <li key={post.slug}><Link prefetch={false} href={`/bai-viet/${post.slug}`}>{post.title}</Link></li>)}</ul>
        </div>
      </noscript>
      <JournalBrowser items={articles.map(card)} initialQuery={query} initialPage={currentPage} />
    </>}
  </div>;
}
