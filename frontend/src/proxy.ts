import { NextResponse, type NextRequest } from "next/server";
import { backendOrigin } from "@/lib/backend-origin";
import { maintenanceResponse } from "@/lib/maintenance";

async function isMaintenanceEnabled() {
  if (process.env.MAINTENANCE_MODE === "true") return true;

  const origin = backendOrigin();
  if (!origin) return false;

  try {
    const response = await fetch(new URL("/api/website-settings", origin), {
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
  if (!(await isMaintenanceEnabled())) return NextResponse.next();

  const { pathname } = request.nextUrl;
  return maintenanceResponse(pathname === "/api" || pathname.startsWith("/api/"));
}

export const config = {
  matcher: ["/((?!_next/|images/|favicon.ico|robots.txt|sitemap.xml).*)"],
};
