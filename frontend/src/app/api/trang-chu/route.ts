import { backendOrigin } from "@/lib/backend-origin";

export async function GET() {
  const origin = backendOrigin();
  if (!origin) return new Response(null, { status: 503 });

  try {
    const response = await fetch(new URL("/api/trang-chu", origin), {
      headers: { Accept: "application/json" },
      signal: AbortSignal.timeout(4000),
      next: { revalidate: 60 },
      redirect: "error",
    });
    if (response.ok) return Response.json(await response.json());
  } catch {
    // The header and footer fall back to the published defaults.
  }
  return new Response(null, { status: 503 });
}
