export async function GET(request: Request) {
  const { searchParams } = new URL(request.url);
  const province = searchParams.get("province");
  const district = searchParams.get("district");
  if ((province && !/^\d{2}$/.test(province)) || (district && !/^\d{3}$/.test(district))) {
    return new Response(null, { status: 400 });
  }
  const path = district ? `districts/${district}/wards` : province ? `provinces/${province}/districts` : "provinces";
  const base = process.env.API_BASE_URL ?? process.env.NEXT_PUBLIC_API_URL;
  if (!base) return new Response(null, { status: 503 });

  try {
    const origin = new URL(base);
    if (origin.origin === new URL(request.url).origin ||
        (process.env.VERCEL && (origin.protocol !== "https:" || ["localhost", "127.0.0.1", "[::1]"].includes(origin.hostname)))) {
      return new Response(null, { status: 503 });
    }
    const response = await fetch(new URL(`/api/address/${path}`, origin), {
      headers: { Accept: "application/json" },
      next: { revalidate: 300 },
      signal: AbortSignal.timeout(4000),
    });
    if (response.ok) return Response.json(await response.json());
  } catch {
    // The form offers manual entry while the backend is unavailable.
  }
  return new Response(null, { status: 503 });
}
