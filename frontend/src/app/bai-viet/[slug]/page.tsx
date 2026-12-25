import { JsonLd } from "@/components/json-ld";
import { organizationId, pageMetadata, siteUrl, toVietnamIso } from "@/lib/site-seo";
import type { Metadata } from "next";
import { connection } from "next/server";
import Image from "next/image";
import Link from "next/link";
import { notFound } from "next/navigation";
import { StorefrontShell, Breadcrumb } from "@/components/storefront-shell";
import { articleBodyHtml, fetchBlogArticle, fetchBlogList } from "@/data/blog-api";
import { topicSiblings } from "@/data/topic-clusters";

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
          publishedTime: toVietnamIso(article.publishedAt ?? article.updatedAt!),
          modifiedTime: toVietnamIso(article.updatedAt ?? article.publishedAt!),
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
  const related = (await fetchBlogList()).filter(item => item.slug !== article.slug).slice(0, 3);
  const siblings = (await Promise.all(topicSiblings(article.slug).map(slug => fetchBlogArticle(slug))))
    .filter((item): item is NonNullable<typeof item> => item !== undefined);

  return <StorefrontShell>
    <JsonLd data={{
      "@context": "https://schema.org",
      "@type": "Article",
      headline: article.title,
      description: summary,
      mainEntityOfPage: siteUrl("/bai-viet/" + slug),
      ...(publishedAt ? { datePublished: toVietnamIso(publishedAt) } : {}),
      ...(article.updatedAt ? { dateModified: toVietnamIso(article.updatedAt) } : {}),
      ...(article.image ? { image: article.image.startsWith("http") ? article.image : siteUrl(article.image) } : {}),
      author: { "@type": "Organization", "@id": organizationId, name: "Ngọc Thủy Tiên" },
      publisher: {
        "@type": "Organization", "@id": organizationId, name: "Ngọc Thủy Tiên",
        logo: { "@type": "ImageObject", url: siteUrl("/images/logo-ngoc-thuy-tien.png") },
      },
      inLanguage: "vi",
    }} />
    <div className="store-wrap">
      <Breadcrumb title={article.title} section="Kiến thức nhà vườn" href="/kien-thuc" />
      <article className="store-editorial">
        <header className="store-intro store-article-intro">
          <p className="store-kicker">{article.category || "Kiến thức nhà vườn"}</p>
          <h1>{article.title}</h1>
          {article.summary && <p>{article.summary}</p>}
          {publishedAt && <small>Ngọc Thủy Tiên · <time dateTime={toVietnamIso(publishedAt)}>{new Date(publishedAt).toLocaleDateString("vi-VN", { timeZone: "Asia/Ho_Chi_Minh" })}</time></small>}
        </header>
        {article.image && <div className="store-editorial-photo">
          <Image src={article.image} alt={article.title} fill unoptimized sizes="(max-width:900px) 92vw, 920px" priority />
        </div>}
        <div className="store-prose" dangerouslySetInnerHTML={{ __html: articleBodyHtml(article) }} />
        {siblings.length > 0 && <aside className="store-related">
          <h2>Xem thêm về chủ đề này</h2>
          {siblings.map(item => <Link prefetch={false} key={item.slug} href={`/bai-viet/${item.slug}`}>{item.title}</Link>)}
        </aside>}
        <aside className="store-callout">
          <h2>Cần tư vấn cho vườn của bạn?</h2>
          <p>Liên hệ chăm sóc khách hàng để được hướng dẫn về điều kiện canh tác thực tế.</p>
          <a href="tel:0987358181" className="premium-primary">Gọi chăm sóc khách hàng</a>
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
