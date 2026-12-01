import Link from "next/link";
import { Suspense } from "react";
import { Breadcrumb } from "./storefront-shell";
import { JournalBrowser } from "./journal-browser";
import { PageSkeleton } from "./page-skeleton";
import { articleCard, categories, posts } from "@/data/storefront";
import { journalPageSize } from "@/lib/journal-pagination";
import { pageMetadata } from "@/lib/site-seo";

const journalDescription = "Đọc hướng dẫn chọn giống, trồng và chăm sóc chanh dây từ Ngọc Thủy Tiên. Tìm bài viết về làm giàn, dinh dưỡng và quản lý nước tưới.";

const categoryDescriptions: Record<string, string> = {
  "ban-giong-chanh-day": "Đọc bài tư vấn chọn và mua giống chanh dây, tìm hiểu đặc điểm từng giống và chuẩn bị trước khi xuống cây.",
  "kinh-nghiem-trong-chanh-day": "Tìm hướng dẫn làm giàn, quản lý nước tưới, dinh dưỡng và chăm sóc chanh dây theo từng giai đoạn canh tác.",
  "tuyen-dung": "Xem thông tin tuyển dụng của nhà vườn Ngọc Thủy Tiên.",
};

function journalCategoryDescription(slug: string) {
  return categoryDescriptions[slug] ?? journalDescription;
}

export type JournalSearch = Promise<{ tim?: string | string[]; page?: string | string[] }>;

function journalPosts(categoryId?: number) {
  return categoryId === undefined ? posts : posts.filter(post => post.categories.includes(categoryId));
}

export async function journalMetadata(searchParams: JournalSearch, category?: string) {
  const list = categories.find(item => item.slug === category);
  const basePath = list ? "/category/" + list.slug : "/kien-thuc";
  const title = list?.name ?? "Kiến thức trồng và chăm sóc chanh dây";
  const description = list ? journalCategoryDescription(list.slug) : journalDescription;
  const { tim, page } = await searchParams;
  const hasQuery = typeof tim === "string" ? Boolean(tim.trim()) : Boolean(tim?.length);
  const count = journalPosts(list?.id).length;
  const pageNumber = page === undefined ? 1 : typeof page === "string" && /^[1-9]\d*$/.test(page) ? Number(page) : 0;
  const validPage = pageNumber > 0 && pageNumber <= Math.max(1, Math.ceil(count / journalPageSize));
  const numbered = validPage && !hasQuery && pageNumber > 1;
  return {
    ...pageMetadata({
      path: numbered ? basePath + "?page=" + pageNumber : basePath,
      title: numbered ? title + " – Trang " + pageNumber : title,
      description,
    }),
    ...((hasQuery || !validPage || count === 0) ? { robots: { index: false, follow: true } } : {}),
  };
}

async function Results({ category, searchParams }: { category?: string; searchParams: JournalSearch }) {
  const list = categories.find(item => item.slug === category);
  const items = journalPosts(list?.id).map(articleCard);
  const { tim, page } = await searchParams;
  const query = typeof tim === "string" ? tim : "";
  const currentPage = Math.max(1, Math.floor(Number(page) || 1));
  return <JournalBrowser key={JSON.stringify([category, query, currentPage])} items={items} initialQuery={query} initialPage={currentPage} />;
}

export function JournalPage({ category, searchParams }: { category?: string; searchParams: JournalSearch }) {
  const list = categories.find(item => item.slug === category);
  const title = list?.name ?? "Kiến thức nhà vườn";
  const newest = journalPosts(list?.id).slice(0, journalPageSize);
  return (
    <div className="store-wrap">
      <Breadcrumb title={title} section={list ? "Kiến thức nhà vườn" : undefined} href="/kien-thuc" />
      <header className="store-intro">
        <h1>{title}</h1>
        <p>{category ? journalCategoryDescription(category) : journalDescription}</p>
      </header>
      <nav className="store-tabs" aria-label="Danh mục bài viết">
        <Link prefetch={false} href="/kien-thuc" aria-current={!list ? "page" : undefined}>Tất cả</Link>
        {categories.filter(item => item.count > 0 || item.slug === category).map(item => (
          <Link prefetch={false} key={item.id} href={"/category/" + item.slug} aria-current={list?.id === item.id ? "page" : undefined}>
            {item.name}
          </Link>
        ))}
      </nav>
      <Suspense fallback={
        <div className="journal-loading">
          <PageSkeleton variant="listing" embedded />
          <noscript>
            <style>{".journal-loading .page-skeleton-root { display: none; }"}</style>
            <div className="store-prose">
              <h2>Bài viết mới</h2>
              {newest.length === 0 ? <p>Chuyên mục chưa có bài viết.</p> : (
                <ul>
                  {newest.map(post => (
                    <li key={post.slug}><Link prefetch={false} href={"/bai-viet/" + post.slug}>{post.title}</Link></li>
                  ))}
                </ul>
              )}
            </div>
          </noscript>
        </div>
      }>
        <Results category={category} searchParams={searchParams} />
      </Suspense>
    </div>
  );
}
