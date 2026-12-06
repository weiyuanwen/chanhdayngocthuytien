import { NextResponse } from "next/server";
import { unstable_cache } from "next/cache";
import { backendOrigin } from "@/lib/backend-origin";

// Only proxy public catalog and order endpoints. The origin is deployment
// configuration, never supplied by a browser. No credentials or cookies forwarded.
type Context = { params: Promise<{ resource: string }> };
function unavailable() {
  return NextResponse.json({ message: "Ordering service is unavailable." }, { status: 503, headers: { "Cache-Control": "no-store" } });
}
// Catalog prices need freshness, but not a database hit on every browser visit.
// Cache only successful JSON responses for a short window. Orders always POST
// through the uncached path and validate prices against the authoritative DB.
// Next's cache is per deployment unless a shared cache handler is configured.
const readCatalog = unstable_cache(
  async (origin: string) => {
    const upstream = await fetch(new URL("/api/san-pham", origin), {
      headers: {Accept: "application/json"},
      cache: "no-store",
      redirect: "error",
      signal: AbortSignal.timeout(8000),
    });
    if (!upstream.ok || !upstream.headers.get("content-type")?.includes("application/json")) {
      throw Error("Catalog unavailable");
    }
    const payload: unknown = await upstream.json();
    // Laravel returns a paginated envelope; keep the browser's existing catalog
    // contract as a bounded array because the storefront only renders the first
    // catalog page and has no catalog pagination UI.
    const data = Array.isArray(payload)
      ? payload
      : payload && typeof payload === "object" && "data" in payload && Array.isArray(payload.data)
        ? payload.data
        : null;
    if (!data) throw Error("Catalog invalid");
    return data;
  },
  ["public-product-catalog-v1"],
  {revalidate: 20}
);

async function proxy(request: Request, context: Context, method: "GET" | "POST") {
  const { resource } = await context.params;
  const backendResources: Record<string, string> = {
    products: "san-pham",
    orders: "don-hang",
    consultations: "yeu-cau-tu-van",
    "dang-ky-nhan-tin": "dang-ky-nhan-tin",
  };
  if ((method === "GET" && !["san-pham", "products"].includes(resource)) || (method === "POST" && !["don-hang", "yeu-cau-tu-van", "dang-ky-nhan-tin", "orders", "consultations"].includes(resource))) {
    return NextResponse.json({ message: "Not found." }, { status: 404 });
  }
  const origin = backendOrigin();
  if (!origin || origin.origin === new URL(request.url).origin) return unavailable();
  if (method === "GET") {
    try {
      return NextResponse.json(await readCatalog(origin.origin), {
        // Never let a browser/CDN extend the server's 20-second cache window.
        headers: {"Cache-Control": "no-store"},
      });
    } catch { return unavailable(); }
  }
  let body: string | undefined;
  if (method === "POST") {
    if (!/^application\/json\s*(?:;|$)/i.test(request.headers.get("content-type") ?? "")) return NextResponse.json({message:"JSON required."},{status:415});
    const declaredLength = Number(request.headers.get("content-length") ?? 0);
    if (declaredLength > 16384) return NextResponse.json({message:"Request too large."},{status:413});
    const reader = request.body?.getReader();
    if (!reader) return NextResponse.json({message:"JSON required."},{status:400});
    const decoder = new TextDecoder();
    let size = 0;
    body = "";
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 5000);
    const abort = () => reader.cancel().catch(()=>{});
    controller.signal.addEventListener("abort", abort, {once: true});
    try {
      while (true) {
        if(controller.signal.aborted) return NextResponse.json({message:"Request body timeout."},{status:408});
        const {done,value} = await reader.read();
        if(done) break;
        size += value.byteLength;
        if(size > 16384) { await reader.cancel(); return NextResponse.json({message:"Request too large."},{status:413}); }
        body += decoder.decode(value,{stream:true});
      }
      if(controller.signal.aborted) return NextResponse.json({message:"Request body timeout."},{status:408});
    } catch {
      return NextResponse.json({message:"Request body timeout."},{status:408});
    } finally {
      clearTimeout(timeout);
      controller.signal.removeEventListener("abort", abort);
    }
    body += decoder.decode();
    try { JSON.parse(body); } catch { return NextResponse.json({message:"Invalid JSON."},{status:400}); }
  }
  try {
    const upstream = await fetch(new URL("/api/" + (backendResources[resource] ?? resource), origin), {
      method,
      headers: { Accept: "application/json", ...(method === "POST" ? {"Content-Type":"application/json"} : {}) },
      body,
      cache: "no-store",
      redirect: "error",
      signal: AbortSignal.timeout(8000),
    });
    if (!upstream.headers.get("content-type")?.includes("application/json")) return unavailable();
    if (upstream.status >= 500) return unavailable();
    const data = await upstream.json();
    const headers:Record<string,string>={"Cache-Control":"no-store"};
    const retryAfter=upstream.headers.get("Retry-After");
    if(upstream.status===429&&retryAfter&&/^\d{1,8}$/.test(retryAfter))headers["Retry-After"]=retryAfter;
    return NextResponse.json(data,{status:upstream.status,headers});
  } catch { return unavailable(); }
}

export async function GET(request: Request, context: Context) { return proxy(request,context,"GET"); }
export async function POST(request: Request, context: Context) { return proxy(request,context,"POST"); }
