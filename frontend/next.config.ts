import type { NextConfig } from "next";

const nextConfig: NextConfig = {
  distDir: ".next-local",
  allowedDevOrigins: ["127.0.0.1", "localhost"],
  images: { remotePatterns: [{ protocol: "https", hostname: "chanhdayngocthuytien.vn", pathname: "/wp-content/uploads/**" }] },
  /* config options here */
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
