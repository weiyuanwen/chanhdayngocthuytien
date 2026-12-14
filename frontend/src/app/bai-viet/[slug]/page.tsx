import { JsonLd } from "@/components/json-ld";
import { organizationId, pageMetadata, siteUrl } from "@/lib/site-seo";
import type { Metadata } from "next";
import { connection } from "next/server";
import Image from "next/image";
import Link from "next/link";
import { notFound } from "next/navigation";
import { StorefrontShell, Breadcrumb } from "@/components/storefront-shell";
import { articleBodyHtml, fetchBlogArticle, fetchBlogPage } from "@/data/blog-api";

type Props = { params: Promise<{ slug: string }> };

function description(summary: string, title: string) {
  const plain = summary.replace(/<[^>]*>/g, " ").replace(/\s+/g, " ").trim() || title;
  if (plain.length <= 155) return plain;
  const end = plain.slice(0, 155).lastIndexOf(" ");
  return `${plain.slice(0, end > 0 ? end : 155)}…`;
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  await connection();
  const { slug } = await params;
  const article = await fetchBlogArticle(slug);
  if (!article) notFound();
  const summary = description(article.seoDescription || article.summary, article.title);
  return {
    ...pageMetadata({
      path: "/bai-viet/" + slug,
      title: article.seoTitle || article.title,
      description: summary,
      image: article.shareImage || article.image,
      ...(article.publishedAt || article.updatedAt ? {
        article: {
          publishedTime: article.publishedAt ?? article.updatedAt!,
          modifiedTime: article.updatedAt ?? article.publishedAt!,
        },
      } : {}),
    }),
    ...(!article.indexable ? { robots: { index: false, follow: true } } : {}),
  };
}

export default async function Page({ params }: Props) {
  await connection();
  const { slug } = await params;
  const article = await fetchBlogArticle(slug);
  if (!article) notFound();

  const summary = description(article.summary, article.title);
  const publishedAt = article.publishedAt ?? article.updatedAt ?? "";
  const related = (await fetchBlogPage(1, 12)).articles.filter(item => item.slug !== article.slug).slice(0, 3);

  return <StorefrontShell>
    <JsonLd data={{
      "@context": "https://schema.org",
      "@type": "Article",
      headline: article.title,
      description: summary,
      mainEntityOfPage: siteUrl("/bai-viet/" + slug),
      ...(publishedAt ? { datePublished: publishedAt } : {}),
      ...(article.updatedAt ? { dateModified: article.updatedAt } : {}),
      ...(article.image ? { image: article.image.startsWith("http") ? article.image : siteUrl(article.image) } : {}),
      publisher: { "@type": "Organization", "@id": organizationId, name: "Ngọc Thủy Tiên" },
      inLanguage: "vi",
    }} />
    <div className="store-wrap">
      <Breadcrumb title={article.title} section="Kiến thức nhà vườn" href="/kien-thuc" />
      <article className="store-editorial">
        <header className="store-intro store-article-intro">
          <p className="store-kicker">{article.category || "Kiến thức nhà vườn"}</p>
          <h1>{article.title}</h1>
          {article.summary && <p>{article.summary}</p>}
          {publishedAt && <small>Ngọc Thủy Tiên · <time dateTime={publishedAt}>{new Date(publishedAt).toLocaleDateString("vi-VN", { timeZone: "Asia/Ho_Chi_Minh" })}</time></small>}
        </header>
        {article.image && <div className="store-editorial-photo">
          <Image src={article.image} alt={article.title} fill unoptimized sizes="(max-width:900px) 92vw, 920px" priority />
        </div>}
        <div className="store-prose" dangerouslySetInnerHTML={{ __html: articleBodyHtml(article) }} />
        <aside className="store-callout">
          <h2>Cần tư vấn cho vườn của bạn?</h2>
          <p>Trao đổi với đội ngũ kỹ thuật Ngọc Thủy Tiên về điều kiện canh tác thực tế.</p>
          <a href="tel:0966926778" className="premium-primary">Gọi hỗ trợ kỹ thuật</a>
        </aside>
      </article>
      <section className="store-related">
        <h2>Bài viết mới</h2>
        {related.map(item => <Link prefetch={false} key={item.slug} href={`/bai-viet/${item.slug}`}>{item.title}</Link>)}
        <Link prefetch={false} href="/kien-thuc">Xem tất cả bài viết</Link>
      </section>
    </div>
  </StorefrontShell>;
}
