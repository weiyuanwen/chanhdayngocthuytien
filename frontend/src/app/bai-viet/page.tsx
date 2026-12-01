import { Breadcrumb } from "@/components/breadcrumb";
import type { Metadata } from "next";
import Image from "next/image";
import Link from "next/link";
import { notFound } from "next/navigation";
import { Suspense } from "react";
import { PremiumHeader } from "@/components/premium-header";
import { fetchBlogPage } from "@/data/blog-api";
import { contentOrigin } from "@/lib/public-site-settings";

type SearchParams = Promise<{ page?: string | string[] }>;

function pageHref(page: number) {
  return page === 1 ? "/bai-viet" : `/bai-viet?page=${page}`;
}

function pageNumber(value?: string | string[]) {
  if (value === undefined) return 1;
  if (typeof value !== "string" || !/^[1-9]\d*$/.test(value) || !Number.isSafeInteger(Number(value))) {
    notFound();
  }
  return Number(value);
}

export async function generateMetadata({ searchParams }: { searchParams: SearchParams }): Promise<Metadata> {
  const page = pageNumber((await searchParams).page);
  return {
    title: page === 1 ? "Bài viết" : `Bài viết · Trang ${page}`,
    alternates: { canonical: pageHref(page) },
  };
}

async function ArticleList({ searchParams }: { searchParams: SearchParams }) {
  const page = pageNumber((await searchParams).page);
  const origin = contentOrigin();
  const result = origin ? await fetchBlogPage(origin, page).catch(() => null) : null;
  if (!result) return <p role="status">Chưa tải được bài viết. Vui lòng thử lại sau.</p>;

  const { articles, lastPage, total } = result;
  if (page > lastPage) notFound();
  if (!total) return <p>Chưa có bài viết được xuất bản.</p>;

  return <>
    <div className="article-grid article-index-grid">
      {articles.map(article => <Link href={`/bai-viet/${article.slug}`} className="article-card" key={article.slug}>
        <div className="article-image">
          <Image unoptimized={!article.image.startsWith("/")} src={article.image} alt={article.imageAlt}
            width={article.imageWidth} height={article.imageHeight} sizes="(max-width: 640px) 100vw, (max-width: 1199px) 50vw, (max-width: 1344px) 25vw, 320px" />
        </div>
        <div className="article-meta">{article.category}</div>
        <h3>{article.title}</h3>
        <p className="article-summary">{article.summary}</p>
        <span className="article-link">Đọc bài viết</span>
      </Link>)}
    </div>
    {lastPage > 1 && <nav className="article-pagination" aria-label="Phân trang bài viết">
      {page > 1 && <Link href={pageHref(page - 1)} rel="prev">Trang trước</Link>}
      <span>Trang {page} / {lastPage} · {total} bài</span>
      {page < lastPage && <Link href={pageHref(page + 1)} rel="next">Trang sau</Link>}
    </nav>}
  </>;
}

export default function BlogPage({ searchParams }: { searchParams: SearchParams }) {
  return <>
    <PremiumHeader home={false} />
    <main className="journal section-pad article-index">
      <div className="container">
        <Breadcrumb current="Kiến thức nhà vườn" />
        <div className="section-head"><h1>Bài viết</h1></div>
        <Suspense fallback={<p role="status">Đang tải bài viết…</p>}>
          <ArticleList searchParams={searchParams} />
        </Suspense>
      </div>
    </main>
  </>;
}
