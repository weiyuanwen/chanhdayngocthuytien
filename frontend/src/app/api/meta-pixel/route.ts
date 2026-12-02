import { backendOrigin } from "@/lib/backend-origin";
import { NextResponse } from "next/server";

export async function GET() {
  const origin = backendOrigin();
  if (!origin) {
    return NextResponse.json({ pixelId: null }, { headers: { "Cache-Control": "no-store" } });
  }

  try {
    const response = await fetch(new URL("/api/website-settings", origin), {
      headers: { Accept: "application/json" },
      cache: "no-store",
      redirect: "error",
      signal: AbortSignal.timeout(2000),
    });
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
