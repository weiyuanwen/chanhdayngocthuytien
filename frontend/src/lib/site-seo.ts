import type { Metadata } from "next";
import { canonicalSiteOrigin, normalizeSiteUrl } from "@/lib/site-domain";

export const siteOrigin = normalizeSiteUrl(new URL(process.env.NEXT_PUBLIC_SITE_URL || canonicalSiteOrigin)).origin;

export function siteUrl(path: string) {
  return normalizeSiteUrl(new URL(path, siteOrigin)).href;
}

export const organizationId = siteUrl("/#nha-vuon");

// Vietnam has a single fixed UTC+7 offset (no DST), so dates can be shifted
// and reformatted without an Intl/timezone-database lookup.
export function toVietnamIso(isoUtc: string): string {
  const d = new Date(new Date(isoUtc).getTime() + 7 * 60 * 60 * 1000);
  const pad = (n: number) => String(n).padStart(2, "0");
  return `${d.getUTCFullYear()}-${pad(d.getUTCMonth() + 1)}-${pad(d.getUTCDate())}` +
    `T${pad(d.getUTCHours())}:${pad(d.getUTCMinutes())}:${pad(d.getUTCSeconds())}+07:00`;
}

export function pageMetadata({
  path,
  title,
  description,
  image,
  article,
}: {
  path: string;
  title: string;
  description: string;
  image?: string;
  article?: { publishedTime: string; modifiedTime: string };
}): Metadata {
  const images = image
    ? [{ url: siteUrl(image) }]
    : [{
        url: siteUrl("/images/social/og-home.jpg"),
        width: 1200,
        height: 630,
        alt: "Vườn ươm cây giống chanh dây Ngọc Thủy Tiên",
      }];
  return {
    title: `${title} | Ngọc Thủy Tiên`,
    description,
    alternates: { canonical: path },
    openGraph: {
      ...(article ? { type: "article", ...article } : { type: "website" }),
      url: siteUrl(path),
      locale: "vi_VN",
      siteName: "Ngọc Thủy Tiên",
      title,
      description,
      images,
    },
    twitter: { card: "summary_large_image", title, description, images },
  };
}
