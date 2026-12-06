import { backendOrigin } from "@/lib/backend-origin";

export async function GET(request: Request) {
  const { searchParams } = new URL(request.url);
  const province = searchParams.get("province");
  const district = searchParams.get("district");
  const scheme = searchParams.get("scheme") || "legacy";
  if (!["current", "legacy"].includes(scheme) || (scheme === "current" && district))
    return new Response(null, { status: 400 });
  if (
    (province && !/^\d{2}$/.test(province)) ||
    (district && !/^\d{3}$/.test(district)) ||
    (province && district)
  ) return new Response(null, { status: 400 });

  const path = province ? `dia-chi/hien-hanh/tinh-thanh/${province}/xa-phuong` : "dia-chi/hien-hanh/tinh-thanh";
  const origin = backendOrigin();
  if (!origin || origin.origin === new URL(request.url).origin) return new Response(null, { status: 503 });

  try {
    const upstream = new URL(scheme === "legacy" ? "/api/dia-chi" : `/api/${path}`, origin);
    if (scheme === "legacy") {
      if (province) upstream.searchParams.set("province", province);
      if (district) upstream.searchParams.set("district", district);
      upstream.searchParams.set("per_page", "100");
    }

    const signal = AbortSignal.timeout(4000);
    const places: unknown[] = [];
    for (let page = 1; page <= 10; page++) {
      if (scheme === "legacy") upstream.searchParams.set("page", String(page));
      const response = await fetch(upstream, {
        headers: { Accept: "application/json" },
        next: { revalidate: 300 },
        redirect: "error",
        signal,
      });
      if (!response.ok || !response.headers.get("content-type")?.includes("application/json")) break;
      const data = await response.json();
      const headers = { "Cache-Control": "no-store" };
      if (scheme === "current") {
        if (Array.isArray(data)) return Response.json(data, { headers });
        break;
      }
      if (!Array.isArray(data?.data) || !Number.isInteger(data.last_page)) break;
      places.push(...data.data);
      if (page >= data.last_page) return Response.json(places, { headers });
    }
  } catch {
    // Checkout offers manual entry when the address list is unavailable.
  }
  return new Response(null, { status: 503 });
}
