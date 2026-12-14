import { fetchBlogArticle } from "@/data/blog-api";
import { consolidatedLocationArticleSet } from "@/data/location-articles";

type RouteContext = { params: Promise<{ slug: string }> };

export async function GET(request: Request, { params }: RouteContext): Promise<Response> {
  const { slug } = await params;

  if (consolidatedLocationArticleSet.has(slug)) {
    return Response.redirect(new URL("/khu-vuc", request.url), 308);
  }

  try {
    const article = await fetchBlogArticle(slug);
    if (!article) return new Response(null, { status: 404 });

    return Response.redirect(
      new URL(`/bai-viet/${encodeURIComponent(article.slug)}`, request.url),
      308,
    );
  } catch {
    return new Response(null, {
      status: 503,
      headers: { "Cache-Control": "no-store", "Retry-After": "60" },
    });
  }
}
