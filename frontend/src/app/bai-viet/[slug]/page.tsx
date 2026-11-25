import { JsonLd } from "@/components/json-ld";
import { organizationId, siteUrl } from "@/lib/site-seo";
import type { Metadata } from "next";
import Image from "next/image";
import Link from "next/link";
import { notFound } from "next/navigation";
import { articles, getArticle } from "@/data/articles";
import { ArrowLeft } from "lucide-react";
import { PremiumHeader } from "@/components/premium-home";
import { ContactFloat } from "@/components/contact-float";

type ArticlePageProps = {
  params: Promise<{ slug: string }>;
};

export function generateStaticParams() {
  return articles.map(({ slug }) => ({ slug }));
}

export async function generateMetadata({ params }: ArticlePageProps): Promise<Metadata> {
  const { slug } = await params;
  const article = getArticle(slug);
  if (!article) return { title: "Không tìm thấy bài viết | Ngọc Thủy Tiên" };
  return {
    title: `${article.title} | Ngọc Thủy Tiên`,
    description: article.summary,
    alternates: { canonical: `/bai-viet/${article.slug}` },
    openGraph: {
      type: "article",
      locale: "vi_VN",
      siteName: "Ngọc Thủy Tiên",
      title: article.title,
      description: article.summary,
      url: `/bai-viet/${article.slug}`,
      images: [{
        url: article.shareImage,
        width: 1200,
        height: 630,
        type: "image/jpeg",
        alt: article.imageAlt,
      }],
    },
    twitter: {
      card: "summary_large_image",
      title: article.title,
      description: article.summary,
      images: [{ url: article.shareImage, alt: article.imageAlt }],
    },
  };
}

export default async function ArticlePage({ params }: ArticlePageProps) {
  const { slug } = await params;
  const article = getArticle(slug);
  if (!article) notFound();

  return <div className="premium-home premium-article">
    <JsonLd data={{
      "@context": "https://schema.org",
      "@type": "Article",
      headline: article.title,
      description: article.summary,
      image: siteUrl(article.shareImage),
      mainEntityOfPage: siteUrl(`/bai-viet/${article.slug}`),
      publisher: { "@type": "Organization", "@id": organizationId, name: "Ngọc Thủy Tiên" },
      inLanguage: "vi",
    }} />
    <PremiumHeader home={false}/>
    <main className="article-page" id="article-content" tabIndex={-1}>
    <article className="article-detail">
      <nav className="article-breadcrumb" aria-label="Đường dẫn"><Link href="/#home">Trang chủ</Link><span>/</span><Link href="/#journal">Kiến thức nhà vườn</Link><span>/</span><span>{article.category}</span></nav>
      <div className="article-detail-heading">
        <span className="section-kicker">{article.category}</span>
        <h1>{article.title}</h1>
        <p>{article.summary}</p>
        <span className="article-reading-time">{article.readingTime} <span>·</span> Nhà vườn Ngọc Thủy Tiên</span>
      </div>

      <figure className="article-detail-figure">
        <Image src={article.image} alt={article.imageAlt} width={article.imageWidth} height={article.imageHeight} priority sizes="(max-width: 900px) calc(100vw - 38px), 920px" />
        <figcaption>Hình minh họa nội dung bài viết · Ngọc Thủy Tiên</figcaption>
      </figure>

      <div className="article-detail-body">
        <p className="article-lede">{article.summary}</p>
        {article.sections.map((section) => <section key={section.title}>
          <h2>{section.title}</h2>
          {section.paragraphs?.map((paragraph) => <p key={paragraph}>{paragraph}</p>)}
          {section.bullets && <ul>{section.bullets.map((bullet) => <li key={bullet}>{bullet}</li>)}</ul>}
        </section>)}
        <aside className="article-advice"><strong>Cần tư vấn cho vườn của bạn?</strong><p>Điều kiện đất, nước và giai đoạn sinh trưởng có thể khác nhau ở mỗi vườn. Liên hệ Ngọc Thủy Tiên để trao đổi thêm với đội ngũ kỹ thuật.</p><a href="tel:0987358181">Gọi 0987 35 81 81</a></aside>
        <p className="article-source">Bài viết tham khảo: <a href={article.sourceUrl} target="_blank" rel="noreferrer">{article.sourceUrl}</a></p>
      </div>
      <div className="article-detail-footer"><Link href="/#journal"><ArrowLeft size={17}/> Quay lại góc kiến thức</Link><Link href="/#contact">Liên hệ nhà vườn</Link></div>
    </article>
    </main>
    <ContactFloat />
  </div>;
}
