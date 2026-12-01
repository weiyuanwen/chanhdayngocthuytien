import type { NextConfig } from "next";
import assetAliases from "./asset-aliases.json";
import content from "./src/data/migrated-content.json";

const categorySlugs = content.categories
  .map(({ slug }) => slug.replace(/[.*+?^${}()|[\]\\]/g, "\\$&"))
  .join("|");

const nextConfig: NextConfig = {
  // Vercel expects Next.js output in `.next`; keep the separate local cache dir.
  distDir: process.env.VERCEL ? ".next" : ".next-local",
  allowedDevOrigins: ["127.0.0.1", "localhost"],
  images: { qualities: [65, 75], remotePatterns: [{ protocol: "https", hostname: "chanhdayngocthuytien.vn", pathname: "/wp-content/uploads/**" }] },
  // Bound prerender workers for the full migrated content catalog.
  experimental: { cpus: 2 },
  async redirects() { return [
    {source: '/bai-viet', destination: '/kien-thuc', permanent: true},
    {source: '/trang/ntt-one-2', destination: '/ntt-one-2', permanent: true},
    {source: '/trang/uu-dai-ntt-one', destination: '/uu-dai-ntt-one', permanent: true},
    ...content.records.filter(record => record.kind === 'product').map(({ slug }) => ({
      source: '/san-pham/' + slug,
      destination: '/' + slug,
      permanent: true,
    })),
    {source: '/danh-muc-san-pham/san-pham', destination: '/cua-hang', permanent: true},
    {source: '/blocks/header', destination: '/', permanent: true},
    {source: '/blocks/footer', destination: '/lien-he', permanent: true},
    ...((content as {redirects?: Array<{source:string;destination:string}>}).redirects ?? []).map(({source,destination}) => ({source,destination,permanent:true})),
  ]; },
  // Preserve every previously published image URL when its bytes are identical
  // to a canonical file. Rewrites avoid a redirect and keep next/image working.
  async rewrites() {
    return {
      // Reject unknown archive slugs before the request-time results start streaming.
      beforeFiles: [{
        source: `/category/:slug((?!(?:${categorySlugs})(?:/|$))[^/]+)`,
        destination: "/404",
      }],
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
    ];
  },
  cacheComponents: true,
  partialPrefetching: true,
  turbopack: { root: process.cwd() },
};

export default nextConfig;
