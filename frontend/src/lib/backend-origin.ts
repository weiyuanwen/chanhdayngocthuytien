import "server-only";

// Shared, configuration-only upstream allowlist for all Next server proxies.
// Browser input must never influence the backend URL or forwarded credentials.
export function backendOrigin(): URL | null {
  const value = process.env.API_BASE_URL ?? process.env.NEXT_PUBLIC_API_URL;
  if (!value) return null;
  try {
    const origin = new URL(value);
    const loopback = ["localhost", "127.0.0.1", "[::1]"].includes(origin.hostname);
    // Local production builds can use HTTP; Vercel deployments must use HTTPS.
    if (process.env.VERCEL && (loopback || origin.protocol !== "https:")) return null;
    if (
      !["http:", "https:"].includes(origin.protocol) ||
      origin.username || origin.password || origin.pathname !== "/" ||
      origin.search || origin.hash
    ) return null;
    return origin;
  } catch {
    return null;
  }
}
