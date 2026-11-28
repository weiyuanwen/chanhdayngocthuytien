import { NextResponse } from "next/server";

// Only proxy public catalog and order endpoints. The origin is deployment
// configuration, never supplied by a browser. No credentials or cookies forwarded.
type Context = { params: Promise<{ resource: string }> };
function unavailable() {
  return NextResponse.json({ message: "Ordering service is unavailable." }, { status: 503, headers: { "Cache-Control": "no-store" } });
}
function backendOrigin(): URL | null {
  const value = process.env.API_BASE_URL ?? process.env.NEXT_PUBLIC_API_URL ?? (process.env.VERCEL ? undefined : "http://127.0.0.1:8000");
  if (!value) return null;
  try {
    const origin = new URL(value);
    const loopback = ["localhost", "127.0.0.1", "[::1]"].includes(origin.hostname);
    // The local production build uses .env.local; hosted production must use HTTPS.
    if (process.env.VERCEL && (loopback || origin.protocol !== "https:")) return null;
    if (!["http:", "https:"].includes(origin.protocol) || origin.username || origin.password || origin.pathname !== "/" || origin.search || origin.hash) return null;
    return origin;
  } catch { return null; }
}

async function proxy(request: Request, context: Context, method: "GET" | "POST") {
  const { resource } = await context.params;
  if ((method === "GET" && !["products", "homepage", "articles"].includes(resource)) || (method === "POST" && !["orders", "consultations"].includes(resource))) {
    return NextResponse.json({ message: "Not found." }, { status: 404 });
  }
  const origin = backendOrigin();
  if (!origin || origin.origin === new URL(request.url).origin) return unavailable();
  let body: string | undefined;
  if (method === "POST") {
    if (!request.headers.get("content-type")?.includes("application/json")) return NextResponse.json({message:"JSON required."},{status:415});
    const declaredLength = Number(request.headers.get("content-length") ?? 0);
    if (declaredLength > 16384) return NextResponse.json({message:"Request too large."},{status:413});
    const reader = request.body?.getReader();
    if (!reader) return NextResponse.json({message:"JSON required."},{status:400});
    const decoder = new TextDecoder();
    let size = 0;
    body = "";
    while (true) {
      const {done,value} = await reader.read();
      if(done) break;
      size += value.byteLength;
      if(size > 16384) { await reader.cancel(); return NextResponse.json({message:"Request too large."},{status:413}); }
      body += decoder.decode(value,{stream:true});
    }
    body += decoder.decode();
    try { JSON.parse(body); } catch { return NextResponse.json({message:"Invalid JSON."},{status:400}); }
  }
  try {
    const url = new URL("/api/" + resource, origin);
    const query = new URL(request.url).searchParams;
    for (const key of ["page", "per_page"]) {
      const value = query.get(key);
      if (method === "GET" && value !== null) url.searchParams.set(key, value);
    }
    const upstream = await fetch(url, {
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
    return NextResponse.json(data,{status:upstream.status,headers:{"Cache-Control":"no-store"}});
  } catch { return unavailable(); }
}

export async function GET(request: Request, context: Context) { return proxy(request,context,"GET"); }
export async function POST(request: Request, context: Context) { return proxy(request,context,"POST"); }
