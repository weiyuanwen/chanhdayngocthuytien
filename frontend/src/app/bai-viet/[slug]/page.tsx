import { Breadcrumb } from "@/components/breadcrumb";
import { JsonLd } from "@/components/json-ld";
import { organizationId, siteUrl } from "@/lib/site-seo";
import type { Metadata } from "next";
import Image from "next/image";
import Link from "next/link";
import { notFound } from "next/navigation";
import { articles } from "@/data/articles";
import { fetchBlogArticle, safeWebUrl } from "@/data/blog-api";
import { YouTubeLiteEmbed } from "@/components/youtube-lite-embed";
import { cacheLife } from "next/cache";
import { ArrowLeft } from "lucide-react";
import { PremiumHeader } from "@/components/premium-home";
import { ContactFloat } from "@/components/contact-float";

type ArticlePageProps = {
  params: Promise<{ slug: string }>;
};

export function generateStaticParams() {
  return articles.map(({ slug }) => ({ slug }));
}

async function getArticle(slug: string) {
  "use cache";
  cacheLife("minutes");
  const backend = process.env.API_BASE_URL ?? process.env.NEXT_PUBLIC_API_URL ?? (process.env.VERCEL ? undefined : "http://127.0.0.1:8000");
  if (!backend) throw new Error("Chưa cấu hình kết nối nội dung.");
  return fetchBlogArticle(backend.replace(/\/$/, ""), slug);
}

function getYouTubeId(value: string) {
  const url = new URL(value);
  const id = url.hostname === "youtu.be" ? url.pathname.split("/")[1]
    : ["youtube.com", "www.youtube.com", "m.youtube.com"].includes(url.hostname)
      ? (url.searchParams.get("v") ?? url.pathname.match(/^\/(?:shorts|embed|live)\/([^/]+)/)?.[1])
      : null;
  return id && /^[\w-]{11}$/.test(id) ? id : null;
}

export async function generateMetadata({ params }: ArticlePageProps): Promise<Metadata> {
  const { slug } = await params;
  const article = await getArticle(slug);
  if (!article) return { title: "Không tìm thấy bài viết | Ngọc Thủy Tiên" };
  return {
    title: article.seoTitle,
    description: article.seoDescription,
    robots: { index: article.indexable, follow: true },
    alternates: { canonical: `/bai-viet/${article.slug}` },
    openGraph: {
      type: "article",
      publishedTime: article.publishedAt,
      locale: "vi_VN",
      siteName: "Ngọc Thủy Tiên",
      title: article.socialTitle,
      description: article.socialDescription,
      url: `/bai-viet/${article.slug}`,
      images: [{
        url: article.shareImage,
        alt: article.shareAlt,
      }],
    },
    twitter: {
      card: "summary_large_image",
      title: article.socialTitle,
      description: article.socialDescription,
      images: [{ url: article.shareImage, alt: article.imageAlt }],
    },
  };
}

export default async function ArticlePage({ params }: ArticlePageProps) {
  const { slug } = await params;
  const article = await getArticle(slug);
  if (!article) notFound();

  return <div className="premium-home premium-article">
    <JsonLd data={{
      "@context": "https://schema.org",
      "@type": "Article",
      headline: article.title,
      description: article.seoDescription,
      datePublished: article.publishedAt,
      image: siteUrl(article.shareImage),
      mainEntityOfPage: siteUrl(`/bai-viet/${article.slug}`),
      publisher: { "@type": "Organization", "@id": organizationId, name: "Ngọc Thủy Tiên" },
      inLanguage: "vi",
    }} />
    <PremiumHeader home={false}/>
    <main className="article-page" id="article-content" tabIndex={-1}>
    <article className="article-detail">
      <Breadcrumb current={article.title} parents={[{ href: "/bai-viet", label: "Kiến thức nhà vườn" }]} />
      <div className="article-detail-heading">
        <span className="section-kicker">{article.category}</span>
        <h1>{article.title}</h1>
        <p>{article.summary}</p>
        <span className="article-reading-time">{article.readingTime} <span>·</span> Nhà vườn Ngọc Thủy Tiên</span>
      </div>

      <figure className="article-detail-figure">
        <Image unoptimized={!article.image.startsWith("/")} src={article.image} alt={article.imageAlt} width={article.imageWidth} height={article.imageHeight} priority sizes="(max-width: 900px) calc(100vw - 38px), 920px" />
        <figcaption>Hình minh họa nội dung bài viết · Ngọc Thủy Tiên</figcaption>
      </figure>

      <div className="article-detail-body">
        {article.body && !article.blocks?.length && <p style={{ whiteSpace: "pre-wrap" }}>{article.body}</p>}
        {article.blocks?.map((block, index) => {
          const url = safeWebUrl(block.data.url);
          switch (block.type) {
            case "text":
            case "rich_text":
              return <section key={index} dangerouslySetInnerHTML={{ __html: block.data.html ?? "" }} />;
            case "image":
              return url && <Image key={index} src={url} alt={block.data.alt ?? ""} width={900} height={500} unoptimized />;
            case "video":
            case "video_link":
              return url && <video key={index} src={url} controls preload="metadata" style={{ maxWidth: "100%" }} />;
            case "youtube": {
              const id = url && getYouTubeId(url);
              return id && <div key={index} className="video-frame"><YouTubeLiteEmbed videoId={id} title={article.title} /></div>;
            }
            case "social":
              return url && <p key={index}><a href={url} target="_blank" rel="noopener noreferrer">{block.data.label || url}</a></p>;
          }
        })}
        {article.sections.map((section) => <section key={section.title}>
          <h2>{section.title}</h2>
          {section.paragraphs?.map((paragraph) => <p key={paragraph}>{paragraph}</p>)}
          {section.bullets && <ul>{section.bullets.map((bullet) => <li key={bullet}>{bullet}</li>)}</ul>}
        </section>)}
        <aside className="article-advice"><strong>Cần tư vấn cho vườn của bạn?</strong><p>Điều kiện đất, nước và giai đoạn sinh trưởng có thể khác nhau ở mỗi vườn. Liên hệ Ngọc Thủy Tiên để trao đổi thêm với đội ngũ kỹ thuật.</p><a href="tel:0987358181">Gọi 0987 35 81 81</a></aside>
        {article.sourceUrl && <p className="article-source">Bài viết tham khảo: <a href={article.sourceUrl} target="_blank" rel="noreferrer">{article.sourceUrl}</a></p>}
      </div>
      <div className="article-detail-footer"><Link href="/bai-viet"><ArrowLeft size={17}/> Quay lại góc kiến thức</Link><Link href="/#contact">Liên hệ nhà vườn</Link></div>
    </article>
    </main>
    <ContactFloat />
  </div>;
}
