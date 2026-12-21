import { backendOrigin } from "@/lib/backend-origin";
import { fetchCachedPublicJson } from "@/lib/public-redis-cache";

export async function GET() {
  const origin = backendOrigin();
  if (!origin) return new Response(null, { status: 503 });

  try {
    const response = await fetchCachedPublicJson(new URL("/api/trang-chu", origin), 300, 4000);
    if (response.ok) return Response.json(await response.json());
  } catch {
    // The header and footer fall back to the published defaults.
  }
  return new Response(null, { status: 503 });
}
