import { NextResponse, type NextRequest } from "next/server";
import { maintenanceResponse } from "@/lib/maintenance";

export async function proxy(request: NextRequest) {
  const { pathname } = request.nextUrl;
  const api = pathname === "/api" || pathname.startsWith("/api/");
  if (process.env.MAINTENANCE_MODE === "true") return maintenanceResponse(api);

  const backend = process.env.API_BASE_URL ?? process.env.NEXT_PUBLIC_API_URL
    ?? (process.env.VERCEL ? undefined : "http://127.0.0.1:8000");
  if (!backend) return NextResponse.next();

  try {
    const origin = new URL(backend);
    const loopback = ["localhost", "127.0.0.1", "[::1]"].includes(origin.hostname);
    if (!["http:", "https:"].includes(origin.protocol) || origin.username || origin.password
      || origin.origin === request.nextUrl.origin || (process.env.VERCEL && (loopback || origin.protocol !== "https:"))) {
      return NextResponse.next();
    }

    const response = await fetch(new URL("/api/website-settings", origin), {
      cache: "no-store",
      redirect: "error",
      signal: AbortSignal.timeout(1500),
    });

    if (response.ok) {
      const settings: { maintenance?: boolean; maintenance_message?: string } = await response.json();
      if (settings.maintenance === true) return maintenanceResponse(api, settings.maintenance_message);
    }
  } catch {
    // Keep the frontend reachable if the configuration endpoint is temporarily unavailable.
  }

  return NextResponse.next();
}

export const config = {
  matcher: ["/((?!_next/|images/|favicon.ico|robots.txt|sitemap.xml).*)"],
};
