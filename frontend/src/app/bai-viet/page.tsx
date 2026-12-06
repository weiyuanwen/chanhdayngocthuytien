import { Breadcrumb } from "@/components/breadcrumb";
import type { Metadata } from "next";
import { connection } from "next/server";
import Image from "next/image";
import Link from "next/link";
import { notFound } from "next/navigation";
import { PremiumHeader } from "@/components/premium-header";
import { fetchBlogPage } from "@/data/blog-api";

const ARTICLES_PER_PAGE = 12;
type SearchParams = Promise<{ page?: string | string[] }>;

function pageHref(page: number) {
  return page === 1 ? "/bai-viet" : `/bai-viet?page=${page}`;
}

function requestedPage(value?: string | string[]) {
  if (value === undefined) return 1;
  if (typeof value !== "string" || !/^[1-9]\d*$/.test(value)) notFound();
  return Number(value);
}

export async function generateMetadata({ searchParams }: { searchParams: SearchParams }): Promise<Metadata> {
  const page = requestedPage((await searchParams).page);
  return {
    title: page === 1 ? "Bài viết" : `Bài viết · Trang ${page}`,
    alternates: { canonical: pageHref(page) },
  };
}

export default async function BlogPage({ searchParams }: { searchParams: SearchParams }) {
  await connection();
  const page = requestedPage((await searchParams).page);
  const result = await fetchBlogPage(page, ARTICLES_PER_PAGE);
  if (page > result.lastPage) notFound();

  return <>
    <PremiumHeader home={false} />
    <main className="journal section-pad article-index">
      <div className="container">
        <Breadcrumb current="Kiến thức nhà vườn" />
        <div className="section-head"><h1>Bài viết</h1></div>
        {!result.total ? <p>Chưa có bài viết được xuất bản.</p> : <>
          <div className="article-grid article-index-grid">
            {result.articles.map(article => <Link href={`/bai-viet/${article.slug}`} className="article-card" key={article.slug}>
              <div className="article-image">
                <Image src={article.image} alt={article.image ? article.title : ""} width={900} height={500} unoptimized
                  sizes="(max-width: 640px) 100vw, (max-width: 1199px) 50vw, (max-width: 1344px) 25vw, 320px" />
              </div>
              <div className="article-meta">{article.category || "Kiến thức nhà vườn"}</div>
              <h3>{article.title}</h3>
              <p className="article-summary">{article.summary.slice(0, 220)}</p>
              <span className="article-link">Đọc bài viết</span>
            </Link>)}
          </div>
          {result.lastPage > 1 && <nav className="article-pagination" aria-label="Phân trang bài viết">
            {page > 1 && <Link href={pageHref(page - 1)} rel="prev">Trang trước</Link>}
            <span>Trang {page} / {result.lastPage} · {result.total} bài</span>
            {page < result.lastPage && <Link href={pageHref(page + 1)} rel="next">Trang sau</Link>}
          </nav>}
        </>}
      </div>
    </main>
  </>;
}
