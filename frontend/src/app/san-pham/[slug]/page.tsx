import { ProductGallery } from "@/components/product-gallery";
import { PageLoader } from "@/components/page-loader";
import "./product.css";
import { Suspense } from "react";
import { JsonLd } from "@/components/json-ld";
import { getProduct as getPublishedProduct, description as publishedDescription } from "@/data/storefront";
import { PublishedProductDetail, publishedProductCopy } from "@/components/published-product-detail";
import { pageMetadata } from "@/lib/site-seo";
import { seedlingNavigation, productPath } from "@/data/seedling-navigation";
import { Breadcrumb } from "@/components/breadcrumb";
import type { Metadata } from "next";
import Image from "next/image";
import Link from "next/link";
import { notFound } from "next/navigation";
import { cacheLife } from "next/cache";
import { PremiumHeader } from "@/components/premium-header";
import { ContactFloat } from "@/components/contact-float";
import { externalEditorialSource, safeWebUrl } from "@/data/blog-api";
import { productShareImage } from "@/lib/product-share-image";
import { normalizeLegacySiteDomain } from "@/lib/site-domain";
import { siteUrl } from "@/lib/site-seo";
import { contentOrigin } from "@/lib/public-site-settings";

type Product = {
  slug: string;
  name: string;
  price: number;
  compare_price?: number | null;
  sku?: string | null;
  brand_name?: string | null;
  brand_url?: string | null;
  category_url?: string | null;
  details_html?: string | null;
  editorial_intro?: string | null;
  description: string | null;
  details: string | null;
  growing_notes: string | null;
  plants_per_box: number | null;
  image_url: string | null;
  social_image_url: string | null;
  image_alt: string | null;
  gallery?: { url: string; alt: string }[] | null;
  source_url: string | null;
  tag: string | null;
};

type Props = { params: Promise<{ slug: string }> };

function seedlingTitle(name: string) {
  return `Cây giống chanh dây ${name.replace(/^chanh dây\s+/i, "")}`;
}

async function getProduct(slug: string): Promise<Product | null> {
  "use cache";
  cacheLife("minutes");
  const base = contentOrigin();
  if (!base) throw new Error("Chưa cấu hình kết nối danh mục.");
  const response = await fetch(`${base.replace(/\/$/, "")}/api/san-pham/${encodeURIComponent(slug)}`, {
    signal: AbortSignal.timeout(4000),
  });
  if (response.status === 404) return null;
  if (!response.ok) throw new Error("Không tải được thông tin sản phẩm.");
  return response.json();
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { slug } = await params;
  const published = getPublishedProduct(`giong-${slug}`);
  if (published) {
    const live = await getProduct(slug).catch(() => null);
    const liveGallery = productGallery(live?.gallery);
    const publishedImage = live && liveGallery !== undefined
      ? safeWebUrl(live.social_image_url) ?? liveGallery[0]?.url
      : published.image;
    const share = productShareImage(slug, published.title);
    const metadata = pageMetadata({
      path: productPath(slug), title: published.title,
      description: publishedProductCopy[published.slug]?.description ?? publishedDescription(published),
      image: publishedImage,
    });
    return share && !(live && liveGallery !== undefined) ? {
      ...metadata,
      openGraph: { ...metadata.openGraph, images: [share] },
      twitter: { ...metadata.twitter, images: [share] },
    } : metadata;
  }
  const product = await getProduct(slug);
  if (!product) notFound();
  const title = `${seedlingNavigation.some(({ slug }) => slug === product.slug) ? seedlingTitle(product.name) : product.name} | Ngọc Thủy Tiên`;
  const description = product.description || `Xem quy cách và giá ${product.name} tại nhà vườn Ngọc Thủy Tiên. Gọi để xác nhận số lượng và lịch giao cây.`;
  const canonical = siteUrl(`/san-pham/${encodeURIComponent(product.slug)}`);
  const configuredImage = safeWebUrl(product.social_image_url);
  const fallback = { url: safeWebUrl(product.image_url) ?? "/images/social/og-home.jpg", alt: product.image_alt || product.name };
  const images = [configuredImage ? { url: configuredImage, alt: fallback.alt } : productShareImage(product.slug, product.name) ?? fallback];

  return {
    title, description, alternates: { canonical },
    openGraph: { title, description, url: canonical, images, type: "website", locale: "vi_VN" },
    twitter: { card: "summary_large_image", title, description, images },
  };
}

function productGallery(images: Product["gallery"]) {
  if (!Array.isArray(images)) return undefined;
  return images.filter(item => item && typeof item.alt === "string" && typeof item.url === "string" &&
    (safeWebUrl(item.url) || /^\/images\/migrated\/[a-f0-9]+\.webp$/.test(item.url)));
}

export default function ProductPage(props: Props) {
  return <Suspense fallback={<PageLoader />}>
    <PageContent {...props} />
  </Suspense>;
}

async function PageContent({ params }: Props) {
  const { slug } = await params;
  const published = getPublishedProduct(`giong-${slug}`);
  if (published) {
    const live = await getProduct(slug).catch(() => null);
    const gallery = productGallery(live?.gallery);
    // A non-null API gallery is the admin's saved choice, including [] when
    // the user intentionally removed every original image. Only use the
    // published snapshot when no live gallery state is available.
    const images = live && gallery !== undefined ? gallery : published.gallery;
    return <PublishedProductDetail showCart={false} product={{
      ...published,
      price: typeof live?.price === "number" && Number.isSafeInteger(live.price) && live.price >= 0
        ? live.price : published.price,
      image: images[0]?.url ?? (live && gallery !== undefined ? "" : published.image),
      ...(slug === 'chanh-day-ntt-one' ? {
        summary: live?.editorial_intro?.trim() || published.summary,
        html: live?.details_html ? normalizeLegacySiteDomain(live.details_html) : published.html,
      } : {}),
      gallery: images,
    }} />;
  }
  const product = await getProduct(slug);
  if (!product) notFound();
  const gallery = productGallery(product.gallery);
  const image = safeWebUrl(product.image_url);
  const source = externalEditorialSource(product.source_url);
  const money = new Intl.NumberFormat("vi-VN", { style: "currency", currency: "VND" });
  const comparePrice = product.compare_price && product.compare_price > product.price ? product.compare_price : null;
  const canonical = siteUrl(`/san-pham/${encodeURIComponent(product.slug)}`);
  const isSeedling = seedlingNavigation.some(({ slug }) => slug === product.slug);
  const brandUrl = "/gioi-thieu";

  return <div className="premium-home premium-article">
    <JsonLd data={{
      "@context": "https://schema.org",
      "@type": "Product",
      name: product.name,
      url: canonical,
      description: product.description || undefined,
      image: image || undefined,
      sku: product.sku || undefined,
      brand: product.brand_name ? { "@type": "Brand", name: product.brand_name } : undefined,
      offers: Number(product.price) > 0 ? {
        "@type": "Offer", url: canonical, price: Number(product.price), priceCurrency: "VND",
      } : undefined,
    }} />
    <PremiumHeader home={false} />
    <main className="article-page">
    <article className="article-detail seedling-detail">
      <Breadcrumb current={product.name} parents={[{ href: "/#san-pham", label: "Cây giống" }]} />
      <div className={`seedling-hero${image || gallery?.length ? " seedling-hero-with-photo" : ""}`}>
        <div className="seedling-summary">
          <h1>{isSeedling ? seedlingTitle(product.name) : product.name}</h1>
          {product.description && <p className="seedling-description">{product.description}</p>}
          <div className="seedling-price">
            <strong>{money.format(product.price)}</strong><span>/ thùng</span>
            {comparePrice && <del aria-label={`Giá gốc ${money.format(comparePrice)}`}>{money.format(comparePrice)}</del>}
          </div>
          <dl className="seedling-facts">
            {product.plants_per_box && <div><dt>Quy cách</dt><dd>{product.plants_per_box}&nbsp;cây/thùng</dd></div>}
            {product.sku && <div><dt>Mã giống</dt><dd>{product.sku}</dd></div>}
            {product.brand_name && <div><dt>Thương hiệu</dt><dd><Link href={brandUrl}>{product.brand_name}</Link></dd></div>}
          </dl>
          <a className="premium-primary" href="tel:0987358181">Gọi tư vấn giống này</a>
          <p className="seedling-help">Nhà vườn xác nhận giá, số lượng và lịch giao khi tư vấn.</p>
        </div>
        {gallery?.length ? <ProductGallery images={gallery} title={product.name} /> : image && <figure className="seedling-photo">
          <Image src={image} alt={product.image_alt || product.name} width={1024} height={1024}
            sizes="(max-width: 740px) calc(100vw - 32px), (max-width: 1240px) 48vw, 560px"
            fetchPriority="high" />
        </figure>}
      </div>
      <div className="article-detail-body">
        {product.details_html ? <section aria-labelledby="product-description-title">
          <h2 id="product-description-title">Thông tin chi tiết</h2>
          <div className="static-page-body" dangerouslySetInnerHTML={{ __html: normalizeLegacySiteDomain(product.details_html) }} />
        </section> : product.details && <section>
          <h2>Thông tin chi tiết</h2><p style={{ whiteSpace: "pre-line" }}>{product.details}</p>
        </section>}
        {product.growing_notes && <section><h2>Lưu ý cho nhà vườn</h2><p style={{ whiteSpace: "pre-line" }}>{product.growing_notes}</p></section>}
        {isSeedling && <section>
          <h2>Khi nhận cây giống</h2>
          <ul>
            <li>Đối chiếu tên giống và số lượng cây với thông tin đã xác nhận.</li>
            <li>Kiểm tra thân, lá và bầu cây khi mở thùng. Nếu thấy cây hư hại, chụp ảnh và liên hệ nhà vườn.</li>
            <li>Trao đổi với kỹ thuật viên về thời điểm xuống giống phù hợp với đất và nguồn nước tại vườn.</li>
          </ul>
          <p><Link href="/video-ky-thuat">Xem video kỹ thuật trồng chanh dây</Link></p>
        </section>}
        <aside className="article-advice">
          <strong>Cần tư vấn chọn giống?</strong>
          <p>Trao đổi với nhà vườn về điều kiện trồng, số lượng cây và lịch giao.</p>
          <a href="tel:0987358181">Gọi 0987 35 81 81</a>
        </aside>
        {isSeedling && <section>
          <h2>Các giống chanh dây khác</h2>
          <ul className="seedling-related">{seedlingNavigation.filter(({ slug }) => slug !== product.slug).map(({ name, slug }) =>
            <li key={slug}><Link href={`/san-pham/${slug}`}>Cây giống chanh dây {name}</Link></li>
          )}</ul>
        </section>}
        {source && <p className="article-source"><a href={source} rel="noreferrer">Xem bài giới thiệu gốc</a></p>}
      </div>
    </article>
    </main>
    <ContactFloat />
  </div>;
}
