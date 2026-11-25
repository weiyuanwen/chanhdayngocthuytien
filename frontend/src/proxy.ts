import { NextResponse, type NextRequest } from "next/server";
import { maintenanceResponse } from "@/lib/maintenance";

export function proxy(request: NextRequest) {
  if (process.env.MAINTENANCE_MODE !== "true") return NextResponse.next();

  const { pathname } = request.nextUrl;
  return maintenanceResponse(pathname === "/api" || pathname.startsWith("/api/"));
}

export const config = {
  matcher: ["/((?!_next/|images/|favicon.ico|robots.txt|sitemap.xml).*)"],
};
