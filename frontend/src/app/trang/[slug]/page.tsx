import { Suspense } from "react";
import { externalEditorialSource } from "@/data/blog-api";
import { Breadcrumb } from "@/components/breadcrumb";
import type { Metadata } from "next";
import { cacheLife } from "next/cache";
import Image from "next/image";
import Link from "next/link";
import { notFound } from "next/navigation";
import { PremiumHeader } from "@/components/premium-header";
import { SiteFooter } from "@/components/site-footer";
import { ContactFloat } from "@/components/contact-float";
import { contentOrigin } from "@/lib/public-site-settings";
import { showsPolicySummary } from "@/lib/policy-page";
import styles from "./about-page.module.css";

type Props = { params: Promise<{ slug: string }> };
type StaticPage = { slug: string; title: string; summary?: string | null; body: string; source_url?: string | null };

async function getStaticPage(slug: string): Promise<StaticPage> {
  "use cache";
  cacheLife("minutes");
  const origin = contentOrigin();
  if (!origin) throw new Error("Chưa cấu hình kết nối nội dung.");
  const response = await fetch(`${origin}/api/static-pages/${encodeURIComponent(slug)}`, {
    headers: { Accept: "application/json" },
    signal: AbortSignal.timeout(4000),
  });
  if (response.status === 404) notFound();
  if (!response.ok) throw new Error("Không tải được trang.");
  return response.json();
}

const importedPageDescriptions: Record<string, string> = {
  "gioi-thieu": "Tìm hiểu về Công ty Ngọc Thủy Tiên, vườn ươm tại Gia Lai và các giống chanh dây dành cho nhà vườn.",
  "giong-chanh-day-ngoc-thuy-tien": "Tổng quan các giống chanh dây Ngọc Thủy Tiên, đặc điểm từng giống và thông tin hỗ trợ nhà vườn.",
  "landing-page-4-loai-giong": "So sánh bốn giống chanh dây NTT ONE, NTT GOLD, Đài Nông 1 và SUMMIT trước khi chọn cây cho vườn.",
  "lien-he": "Địa chỉ, số điện thoại và kênh liên hệ của Ngọc Thủy Tiên để hỏi về cây giống, giao hàng và hỗ trợ kỹ thuật.",
  "ntt-one-2": "Tìm hiểu giống chanh dây NTT ONE, đặc điểm cây giống và hướng dẫn liên hệ để chọn giống phù hợp.",
  "uu-dai-ntt-one": "Thông tin chương trình ưu đãi giống chanh dây NTT ONE và cách liên hệ Ngọc Thủy Tiên để xác nhận điều kiện áp dụng.",
};

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const page = await getStaticPage((await params).slug);
  const title = `${page.title} | Ngọc Thủy Tiên`;
  const description = page.summary?.trim() || importedPageDescriptions[page.slug];
  const url = `/trang/${page.slug}`;
  return {
    title, description,
    alternates: { canonical: url },
    openGraph: { title, description, url, type: "website", locale: "vi_VN" },
    twitter: { card: "summary", title, description },
  };
}

export default function StaticContentPage(props: Props) {
  return <Suspense fallback={<main className="article-page" role="status">Đang tải nội dung…</main>}>
    <PageContent {...props} />
  </Suspense>;
}

async function PageContent({ params }: Props) {
  const page = await getStaticPage((await params).slug);

  const source = externalEditorialSource(page.source_url);

  if (page.slug === "gioi-thieu") {
    return <div className="premium-home">
      <PremiumHeader home={false} />
      <main className={styles.page} id="article-content" tabIndex={-1}>
        <div className={styles.container}>
          <Breadcrumb current={page.title} />
          <article>
            <header className={styles.hero}>
              <div className={styles.intro}>
                <h1>Nhà vườn <span>Ngọc Thủy Tiên</span></h1>
                <p>{page.summary?.trim() || "Vườn ươm cây giống chanh dây tại Chư Sê, Gia Lai, đồng hành cùng bà con từ chọn giống đến chăm sóc sau trồng."}</p>
                <div className={styles.actions}>
                  <Link href="/trang/giong-chanh-day-ngoc-thuy-tien">Khám phá cây giống</Link>
                  <Link href="/#contact">Liên hệ nhà vườn</Link>
                </div>
              </div>
              <Image
                className={styles.photo}
                src="/images/nursery/nursery-800.webp"
                alt="Vườn ươm cây giống chanh dây Ngọc Thủy Tiên tại Gia Lai"
                width={800}
                height={600}
                sizes="(max-width: 760px) 100vw, 56vw"
                preload
              />
            </header>
            <div className={styles.story}>
              <div className={`article-detail-body ${styles.body}`}
                dangerouslySetInnerHTML={{ __html: page.body }} />
              {source && <a className={styles.source} href={source} rel="noreferrer">Xem thông tin nguồn</a>}
            </div>
          </article>
        </div>
      </main>
      <SiteFooter />
      <ContactFloat />
    </div>;
  }

  return <div className="premium-home premium-article">
    <PremiumHeader home={false} />
    <main className="article-page" id="article-content" tabIndex={-1}>
      <article className="article-detail">
        <Breadcrumb current={page.title} />
        <header className="article-detail-heading">
          <h1>{page.title}</h1>
          {showsPolicySummary(page.slug) && page.summary && <p>{page.summary}</p>}
        </header>
        <div className="article-detail-body static-page-body"
          dangerouslySetInnerHTML={{ __html: page.body }} />
        <div className="article-detail-footer">
          <Link href="/#contact">Liên hệ nhà vườn</Link>
          {source &&
            <a href={source} rel="noreferrer">Xem thông tin nguồn</a>}
        </div>
      </article>
    </main>
    <ContactFloat />
  </div>;
}
