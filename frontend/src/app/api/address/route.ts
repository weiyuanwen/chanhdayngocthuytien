export async function GET(request: Request) {
  const { searchParams } = new URL(request.url);
  const province = searchParams.get("province");
  const district = searchParams.get("district");
  if ((province && !/^\d{2}$/.test(province)) || (district && !/^\d{3}$/.test(district))) {
    return new Response(null, { status: 400 });
  }
  const path = district ? `districts/${district}/wards` : province ? `provinces/${province}/districts` : "provinces";
  try {
    const data = [];
    for (let page = 1; page <= 10; page++) {
      const response = await fetch(`https://tinhthanhpho.com/api/v1/${path}?limit=100&page=${page}`, {
        headers: { Accept: "application/json" },
        next: { revalidate: 86400 },
        signal: AbortSignal.timeout(4000),
      });
      if (!response.ok) break;
      const result = await response.json();
      if (!Array.isArray(result.data) || !Number.isInteger(result.metadata?.total)) break;
      data.push(...result.data.map(({ code, name, type }: { code: string; name: string; type: string }) => ({
        code, label: name.startsWith(type + " ") ? name : `${type} ${name}`,
      })));
      if (data.length >= result.metadata.total) return Response.json(data);
      if (!result.data.length) break;
    }
  } catch {
    // The form offers manual entry if the provider is unavailable.
  }
  return new Response(null, { status: 503 });
}
