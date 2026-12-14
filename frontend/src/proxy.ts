import { NextResponse, type NextRequest } from "next/server";
import { backendOrigin } from "@/lib/backend-origin";
import { maintenanceResponse } from "@/lib/maintenance";

async function isMaintenanceEnabled() {
  if (process.env.MAINTENANCE_MODE === "true") return true;

  const origin = backendOrigin();
  if (!origin) return false;

  try {
    const response = await fetch(new URL("/api/cai-dat-website", origin), {
      cache: "no-store",
      redirect: "error",
      signal: AbortSignal.timeout(2000),
    });
    if (!response.ok) return false;

    const settings = await response.json();
    return settings?.maintenance === true;
  } catch {
    return false;
  }
}

export async function proxy(request: NextRequest) {
  const { pathname } = request.nextUrl;
  if (!(await isMaintenanceEnabled())) {
    // Old WordPress preview URLs currently render the homepage because the
    // frontend does not serve draft posts by numeric ID. Collapse those query
    // variants to the homepage canonical instead of leaving duplicate 200s.
    const previewPostId = request.nextUrl.searchParams.get("p");
    if (
      pathname === "/" &&
      request.nextUrl.searchParams.get("preview") === "true" &&
      previewPostId &&
      /^\d+$/.test(previewPostId)
    ) {
      const destination = request.nextUrl.clone();
      destination.searchParams.delete("p");
      destination.searchParams.delete("preview");
      return NextResponse.redirect(destination, 308);
    }

    // The root loading boundary can start streaming before the article page
    // discovers a missing slug, which leaves Next.js with a 200 status. Check
    // article slugs at the routing layer so genuine missing pages return 404.
    const articleMatch = pathname.match(/^\/bai-viet\/([a-z0-9-]+)\/?$/);
    const origin = articleMatch ? backendOrigin() : null;
    if (articleMatch && origin) {
      try {
        const articleResponse = await fetch(
          new URL(`/api/bai-viet/${encodeURIComponent(articleMatch[1])}`, origin),
          {
            cache: "no-store",
            headers: { Accept: "application/json" },
            signal: AbortSignal.timeout(2000),
          },
        );
        if (articleResponse.status === 404) {
          return new NextResponse(
            '<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="robots" content="noindex"><title>Không tìm thấy bài viết</title></head><body><main><h1>Không tìm thấy bài viết</h1><p>Bài viết này không tồn tại hoặc đã được gỡ.</p><a href="/kien-thuc">Xem kiến thức nhà vườn</a></main></body></html>',
            {
              status: 404,
              headers: {
                "Content-Type": "text/html; charset=utf-8",
                "Cache-Control": "no-store",
              },
            },
          );
        }
      } catch {
        // Let the page handle transient API failures; only an explicit API 404
        // is enough to mark the requested URL as missing.
      }
    }

    return NextResponse.next();
  }

  return maintenanceResponse(pathname === "/api" || pathname.startsWith("/api/"));
}

export const config = {
  matcher: ["/((?!_next/|images/|favicon.ico|robots.txt|sitemap.xml).*)"],
};
