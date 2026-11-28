import type { NextConfig } from "next";

const nextConfig: NextConfig = {
  // Vercel expects Next.js output in `.next`; keep the separate local cache dir.
  distDir: process.env.VERCEL ? ".next" : ".next-local",
  allowedDevOrigins: ["127.0.0.1", "localhost"],
  images: { qualities: [65, 75], remotePatterns: [{ protocol: "https", hostname: "chanhdayngocthuytien.vn", pathname: "/wp-content/uploads/**" }] },
  /* config options here */
  async redirects() {
    return [{ source: "/trang/lien-he", destination: "/lien-he", permanent: true }];
  },
  cacheComponents: true,
  partialPrefetching: true,
  turbopack: {
    root: process.cwd(),
    rules: {
      "*.css": {
        loaders: ["@tailwindcss/turbopack"],
        as: "*.css",
      },
    },
  },
};

export default nextConfig;
