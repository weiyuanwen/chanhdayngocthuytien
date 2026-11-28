export async function GET(request: Request) {
  const { searchParams } = new URL(request.url);
  const province = searchParams.get("province");
  const district = searchParams.get("district");
  if ((province && !/^\d{2}$/.test(province)) || (district && !/^\d{3}$/.test(district))) {
    return new Response(null, { status: 400 });
  }
  const base = process.env.API_BASE_URL ?? process.env.NEXT_PUBLIC_API_URL ?? (process.env.VERCEL ? undefined : "http://127.0.0.1:8000");
  if (!base) return new Response(null, { status: 503 });

  try {
    const origin = new URL(base);
    if (origin.origin === new URL(request.url).origin ||
        (process.env.VERCEL && (origin.protocol !== "https:" || ["localhost", "127.0.0.1", "[::1]"].includes(origin.hostname)))) {
      return new Response(null, { status: 503 });
    }
    const upstream = new URL("/api/addresses", origin);
    if (province) upstream.searchParams.set("province", province);
    if (district) upstream.searchParams.set("district", district);
    for (const key of ["page", "per_page"]) {
      const value = searchParams.get(key);
      if (value !== null) upstream.searchParams.set(key, value);
    }
    const response = await fetch(upstream, {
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
