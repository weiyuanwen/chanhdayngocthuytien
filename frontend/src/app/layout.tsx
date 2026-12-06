import { SiteFooter } from "@/components/site-footer";
import { GoogleAnalytics } from "@/components/google-analytics";
import { MetaPixel } from "@/components/meta-pixel";
import { NavigationSkeleton } from "@/components/navigation-skeleton";
import { Suspense } from "react";
import { siteOrigin } from "@/lib/site-seo";
import type { Metadata, Viewport } from "next";
import "./globals.css";
import "./premium.css";
import "./motion.css";
import "./contact.css";
import "./newsletter.css";
import "./storefront.css";
import { Be_Vietnam_Pro } from "next/font/google";

const beVietnamPro = Be_Vietnam_Pro({ subsets: ["latin", "vietnamese"], weight: ["400", "700"], display: "swap", variable: "--font-be-vietnam-pro" });

export const viewport: Viewport = { width: "device-width", initialScale: 1, viewportFit: "cover", themeColor: "#f8f7f1" };

export const metadata: Metadata = {
  metadataBase: new URL(siteOrigin),
  other: {
    "facebook-domain-verification": "eve6a8cc6m1wmpx4pfd7v3abrn3kpc",
  },
  title: "Nhà vườn Ngọc Thủy Tiên | Giống chanh dây Gia Lai",
  description: "Cây giống chanh dây khỏe mạnh, tư vấn chọn giống và hỗ trợ kỹ thuật cùng nhà vườn Ngọc Thủy Tiên tại Gia Lai.",
  openGraph: {
    type: "website",
    locale: "vi_VN",
    siteName: "Ngọc Thủy Tiên",
    url: "/",
    title: "Nhà vườn Ngọc Thủy Tiên | Giống chanh dây Gia Lai",
    description: "Cây giống chanh dây khỏe mạnh, tư vấn chọn giống và hỗ trợ kỹ thuật cùng nhà vườn Ngọc Thủy Tiên tại Gia Lai.",
    images: [{
      url: "/images/social/og-home.jpg",
      width: 1200,
      height: 630,
      type: "image/jpeg",
      alt: "Vườn ươm cây giống chanh dây Ngọc Thủy Tiên",
    }],
  },
  twitter: {
    card: "summary_large_image",
    title: "Nhà vườn Ngọc Thủy Tiên | Giống chanh dây Gia Lai",
    description: "Cây giống chanh dây khỏe mạnh, tư vấn chọn giống và hỗ trợ kỹ thuật cùng nhà vườn Ngọc Thủy Tiên tại Gia Lai.",
    images: [{ url: "/images/social/og-home.jpg", alt: "Vườn ươm cây giống chanh dây Ngọc Thủy Tiên" }],
  },
};

// Keep old shared links working while exposing Vietnamese fragments in the address bar.
const normalizeLegacyPublicHashes = `(() => {
  const aliases = { home: "trang-chu", products: "san-pham", compare: "so-sanh-giong", calculator: "tinh-so-luong-cay", about: "nang-luc-vuon-uom", journey: "hanh-trinh-cay-giong", videos: "video-ky-thuat", contact: "lien-he", "article-content": "noi-dung-bai-viet" };
  const normalize = () => {
    const current = location.hash.slice(1);
    const next = aliases[current] || (current.startsWith("product-") ? "san-pham-" + current.slice(8) : "");
    if (!next) return;
    history.replaceState(history.state, "", location.pathname + location.search + "#" + next);
    requestAnimationFrame(() => document.getElementById(next)?.scrollIntoView({ block: "start" }));
  };
  normalize();
  window.addEventListener("hashchange", normalize);
})();`;

// Run before the browser restores a previous scroll position or resolves a hash.
const resetHomeScrollOnReload = `(() => {
  if (location.pathname !== "/" ||
      performance.getEntriesByType("navigation")[0]?.type !== "reload") return;
  const previous = history.scrollRestoration;
  history.scrollRestoration = "manual";
  if (location.hash) history.replaceState(history.state, "", location.pathname + location.search);
  let active = true;
  let timer;
  const cancelEvents = ["wheel", "touchstart", "pointerdown", "keydown", "popstate", "hashchange"];
  const reset = () => { if (active && (window.scrollX || window.scrollY)) window.scrollTo(0, 0); };
  const finish = () => {
    if (!active) return;
    active = false;
    clearTimeout(timer);
    history.scrollRestoration = previous;
    document.removeEventListener("DOMContentLoaded", reset);
    window.removeEventListener("scroll", reset);
    window.removeEventListener("pageshow", onShow);
    for (const event of cancelEvents) window.removeEventListener(event, finish, true);
  };
  const onShow = () => {
    reset();
    // WebKit can resolve a stale fragment after pageshow. Bound the guard to
    // startup and cancel it immediately on input or same-document navigation.
    timer = setTimeout(finish, 1000);
  };
  for (const event of cancelEvents) window.addEventListener(event, finish, { capture: true, passive: true });
  window.addEventListener("scroll", reset, { passive: true });
  document.addEventListener("DOMContentLoaded", reset, { once: true });
  window.addEventListener("pageshow", onShow, { once: true });
  reset();
})();`;

export default function RootLayout({ children }: { children: React.ReactNode }) {
  return (
    <html lang="vi" className={beVietnamPro.variable}>
      <head><script dangerouslySetInnerHTML={{ __html: normalizeLegacyPublicHashes }} /><script dangerouslySetInnerHTML={{ __html: resetHomeScrollOnReload }} /></head>
      <body>
        <Suspense fallback={null}><NavigationSkeleton /></Suspense>
        {children}
        <SiteFooter />
        <GoogleAnalytics />
        <Suspense fallback={null}><MetaPixel /></Suspense>
      </body>
    </html>
  );
}
