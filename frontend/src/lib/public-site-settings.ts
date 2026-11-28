import { cacheLife } from "next/cache";

export function contentOrigin() {
  return (process.env.API_BASE_URL ?? process.env.NEXT_PUBLIC_API_URL
    ?? (process.env.VERCEL ? "" : "http://127.0.0.1:8000")).replace(/\/$/, "");
}

export async function sitemapEnabled() {
  "use cache";
  cacheLife("minutes");
  const origin = contentOrigin();
  if (!origin) return true;
  try {
    const response = await fetch(`${origin}/api/website-settings`, { signal: AbortSignal.timeout(2000) });
    if (response.ok) return (await response.json()).sitemap_enabled !== false;
  } catch {
    // Keep sitemap discovery available if settings are temporarily unavailable.
  }
  return true;
}
