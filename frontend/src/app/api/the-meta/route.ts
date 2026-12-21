import { backendOrigin } from "@/lib/backend-origin";
import { fetchCachedPublicJson } from "@/lib/public-redis-cache";
import { connection, NextResponse } from "next/server";

export async function GET() {
  await connection();
  const origin = backendOrigin();
  if (!origin) {
    return NextResponse.json({ pixelId: null }, { headers: { "Cache-Control": "no-store" } });
  }

  try {
    // Only this public tracking endpoint uses the cache. Maintenance checks
    // continue to read the backend directly so changes take effect immediately.
    const response = await fetchCachedPublicJson(new URL("/api/cai-dat-website", origin), 60, 2000);
    if (!response.ok) throw new Error("Website settings unavailable");

    const settings: unknown = await response.json();
    const value =
      settings && typeof settings === "object" && "facebook_pixel_id" in settings
        ? settings.facebook_pixel_id
        : null;
    const pixelId = typeof value === "string" && /^\d{1,30}$/.test(value) ? value : null;

    return NextResponse.json({ pixelId }, { headers: { "Cache-Control": "no-store" } });
  } catch {
    return NextResponse.json({ pixelId: null }, { headers: { "Cache-Control": "no-store" } });
  }
}
