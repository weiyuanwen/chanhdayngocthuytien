import editorialRedirects from "@/data/editorial-redirects.json";

/**
 * The backend article records behind these /bai-viet/ redirects are still
 * returned by the API, so the sitemap and listing pages must exclude them
 * the same way location-articles.ts excludes consolidated location slugs.
 */
export const editorialRedirectArticleSlugSet = new Set(
  (editorialRedirects as Array<{ source: string }>)
    .map(({ source }) => source.match(/^\/bai-viet\/([^/]+)$/)?.[1])
    .filter((slug): slug is string => Boolean(slug)),
);
