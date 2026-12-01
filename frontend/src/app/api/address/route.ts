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

  const path = scheme === "current"
    ? province ? `current/provinces/${province}/wards` : "current/provinces"
    : district ? `districts/${district}/wards` : province ? `provinces/${province}/districts` : "provinces";
  const origin = backendOrigin();
  if (!origin || origin.origin === new URL(request.url).origin) return new Response(null, { status: 503 });

  try {
    const response = await fetch(new URL(`/api/address/${path}`, origin), {
      headers: { Accept: "application/json" },
      next: { revalidate: 300 },
      redirect: "error",
      signal: AbortSignal.timeout(4000),
    });
    if (response.ok && response.headers.get("content-type")?.includes("application/json")) {
      return Response.json(await response.json(), { headers: { "Cache-Control": "no-store" } });
    }
  } catch {
    // Checkout defaults to manual entry when the optional legacy list fails.
  }
  return new Response(null, { status: 503 });
}
