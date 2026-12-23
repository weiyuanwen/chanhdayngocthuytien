import type { NextConfig } from "next";
import assetAliases from "./asset-aliases.json";
import { productPath, seedlingNavigation } from "./src/data/seedling-navigation";
import content from "./src/data/migrated-content.json";
import editorialRedirects from "./src/data/editorial-redirects.json";
import {
  consolidatedLocationArticleRedirects,
  legacyLocationRedirects,
  retainedLocationArticleRedirects,
} from "./src/data/location-articles";

const nextConfig: NextConfig = {
  // Vercel expects Next.js output in `.next`; keep the separate local cache dir.
  distDir: process.env.VERCEL ? ".next" : ".next-local",
  allowedDevOrigins: ["127.0.0.1", "localhost"],
  images: {
    unoptimized: true,
    qualities: [65, 75],
    // CMS media uses versioned URLs. Cache optimized responses for one day
    // so repeat visits do not download and transform the same image again.
    minimumCacheTTL: 86400,
    remotePatterns: [
      { protocol: "https", hostname: "chanhdayngocthuytien.vn", pathname: "/images/nursery/**" },
      { protocol: "https", hostname: "api.chanhdayngocthuytien.vn", pathname: "/api/san-pham/**" },
      // Existing image URLs are still accepted during the URL migration.
      { protocol: "https", hostname: "api.chanhdayngocthuytien.vn", pathname: "/api/products/**" },
    ],
  },
  // Bound prerender workers for the full migrated content catalog.
  experimental: { cpus: 2 },
  async redirects() { return [
    {
      source: "/:path*",
      has: [{ type: "host", value: "chanhdayngocthuytien.com" }],
      destination: "https://chanhdayngocthuytien.vn/:path*",
      permanent: true,
    },
    {
      source: "/:path*",
      has: [{ type: "host", value: "www.chanhdayngocthuytien.com" }],
      destination: "https://chanhdayngocthuytien.vn/:path*",
      permanent: true,
    },
    ...seedlingNavigation.flatMap(({ slug }) => [
      { source: `/giong-${slug}`, destination: productPath(slug), permanent: true },
      { source: `/giong-${slug}/feed`, destination: productPath(slug), permanent: true },
    ]),
    { source: '/san-pham/feed', destination: '/cua-hang', permanent: true },
    { source: '/cua-hang/feed', destination: '/cua-hang', permanent: true },
    { source: '/thuong-hieu/ngoc-thuy-tien/feed', destination: '/cua-hang', permanent: true },
    { source: '/giong-chanh-day-ntt-one-sao-chep', destination: '/san-pham/chanh-day-ntt-one', permanent: true },
    { source: '/benh-thoi-re-o-cay-chanh-day', destination: '/bai-viet/benh-thoi-re-chanh-day', permanent: true },
    { source: '/benh-virus-gay-cung-trai-chanh-day', destination: '/bai-viet/phong-virus-chanh-day', permanent: true },
    { source: '/dom-nau-tren-la-chanh-day-4', destination: '/bai-viet/benh-dom-nau-tren-chanh-day-nguyen-nhan-dau-hieu-va-cach-phong-tri-hieu-qua', permanent: true },
    { source: '/thuong-hieu/ngoc-thuy-tien', destination: '/cua-hang', permanent: true },
    { source: '/uu', destination: '/uu-dai-ntt-one', permanent: true },
    { source: '/bon-npk-day-du-nhung-chanh-day-van-vang-la/feed', destination: '/bai-viet/bon-npk-day-du-nhung-chanh-day-van-vang-la', permanent: true },
    { source: '/phong-nam-cho-chanh-day/feed', destination: '/bai-viet/phong-nam-cho-chanh-day', permanent: true },
    { source: '/nhen-do-hai-chanh-day/feed', destination: '/bai-viet/nhen-do-hai-chanh-day', permanent: true },
    { source: '/phong-tru-nhen-do-tren-chanh-day/feed', destination: '/bai-viet/phong-tru-nhen-do-tren-chanh-day', permanent: true },
    { source: '/ph-dat-trong-chanh-day-bao-nhieu-la-tot-cach-xu-ly-dat-chua/feed', destination: '/bai-viet/ph-dat-trong-chanh-day-bao-nhieu-la-tot-cach-xu-ly-dat-chua', permanent: true },
    { source: '/chay-re-chanh-day/feed', destination: '/bai-viet/chay-re-chanh-day', permanent: true },
    { source: '/lam-sao-de-chanh-day-ra-hoa-dong-loat-2/feed', destination: '/bai-viet/lam-sao-de-chanh-day-ra-hoa-dong-loat', permanent: true },
    {source: '/category/:slug/page/:number', destination: '/danh-muc/:slug?page=:number', permanent: true},
    {source: '/category/:slug', destination: '/danh-muc/:slug', permanent: true},
    {source: '/landing-page-4-loai-giong', destination: '/cua-hang', permanent: true},
    {source: '/san-pham', destination: '/cua-hang', permanent: true},
    {source: '/cach-trong-chanh-day-dung-ky-thuat', destination: '/bai-viet/cach-trong-chanh-day-dung-ky-thuat', permanent: true},
    {source: '/ntt-one-2', destination: '/san-pham/chanh-day-ntt-one', permanent: true},
    {source: '/trang/:slug', destination: '/:slug', permanent: true},
    {source: '/danh-muc-san-pham/san-pham', destination: '/cua-hang', permanent: true},
    {source: '/blocks/header', destination: '/', permanent: true},
    {source: '/blocks/footer', destination: '/lien-he', permanent: true},
    ...editorialRedirects,
    ...consolidatedLocationArticleRedirects,
    ...retainedLocationArticleRedirects,
    ...legacyLocationRedirects,
    ...((content as {redirects?: Array<{source:string;destination:string}>}).redirects ?? []).map(({source,destination}) => ({source,destination,permanent:true})),
  ]; },
  // Preserve every previously published image URL when its bytes are identical
  // to a canonical file. Rewrites avoid a redirect and keep next/image working.
  async rewrites() {
    return {
      afterFiles: assetAliases.map(({ source, destination }) => ({ source, destination })),
    };
  },
  async headers() {
    return [
      {
        source: "/:path*",
        headers: [
          {key: "X-Content-Type-Options", value: "nosniff"},
          {key: "Referrer-Policy", value: "strict-origin-when-cross-origin"},
          {key: "X-Frame-Options", value: "DENY"},
          {key: "Permissions-Policy", value: "camera=(), microphone=(), geolocation=()"},
        ],
      },
      // Assets here have content-derived names; safe to cache across releases.
      {
        source: "/images/migrated/:path*",
        headers: [{key: "Cache-Control", value: "public, max-age=31536000, immutable"}],
      },
      {
        source: "/images/nursery/:path*",
        headers: [{key: "Cache-Control", value: "public, max-age=86400, stale-while-revalidate=604800"}],
      },
    ];
  },
  cacheComponents: true,
  partialPrefetching: true,
  turbopack: { root: process.cwd() },
};

export default nextConfig;
