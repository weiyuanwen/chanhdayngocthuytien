import { createServer } from "node:http";
import { readFile } from "node:fs/promises";
import path from "node:path";
import { consolidatedLocationArticleSet } from "../../frontend/src/data/location-articles.ts";

const sourcePath = path.resolve(import.meta.dirname, "../../backend/database/data/legacy-articles.json");
const editorialRedirectsPath = path.resolve(import.meta.dirname, "../../frontend/src/data/editorial-redirects.json");

export async function startContentApi({ legacyStaticPage = false } = {}) {
  const source = JSON.parse(await readFile(sourcePath, "utf8"));
  // The storefront leaves redirected articles out of its listings (editorial-redirect-slugs.ts).
  const redirectedPaths = new Set(JSON.parse(await readFile(editorialRedirectsPath, "utf8")).map(redirect => redirect.source));
  const categoriesById = new Map(source.categories.map(category => [category.id, category]));
  const articles = source.articles.map(item => {
    const categories = item.categories.map(id => categoriesById.get(id)).filter(Boolean).map(category => ({
      id: category.id,
      name: category.name,
      slug: category.slug,
    }));
    return {
      id: item.id,
      slug: item.slug,
      title: item.title,
      category: categories[0]?.name ?? null,
      categories,
      excerpt: item.summary,
      image_url: item.image_url,
      source_url: item.source_url,
      body: null,
      content_blocks: [
        { type: "rich_text", data: { html: item.html } },
        ...item.videos.map(video => ({ type: "youtube", data: { url: `https://www.youtube.com/watch?v=${video.id}` } })),
      ],
      is_published: true,
      published_at: item.published_at,
      updated_at: item.updated_at,
      seo_title: null,
      seo_description: null,
      social_title: null,
      social_description: null,
      social_image_url: null,
      social_image_alt: null,
      allow_indexing: true,
    };
  });

  const server = createServer((request, response) => {
    const url = new URL(request.url ?? "/", "http://127.0.0.1");
    response.setHeader("Content-Type", "application/json; charset=utf-8");

    if (url.pathname === "/api/bai-viet") {
      const page = Math.max(1, Number(url.searchParams.get("page") || 1));
      const perPage = Math.max(1, Math.min(100, Number(url.searchParams.get("per_page") || 12)));
      const lastPage = Math.max(1, Math.ceil(articles.length / perPage));
      const data = articles.slice((page - 1) * perPage, page * perPage).map(({ body, content_blocks, ...summary }) => summary);
      response.end(JSON.stringify({
        data,
        links: { first: null, last: null, prev: null, next: null },
        meta: { current_page: page, per_page: perPage, last_page: lastPage, total: articles.length },
      }));
      return;
    }

    const detail = url.pathname.match(/^\/api\/bai-viet\/([^/]+)$/);
    if (detail) {
      const article = articles.find(item => item.slug === decodeURIComponent(detail[1]));
      if (!article) {
        response.writeHead(404).end("{}");
        return;
      }
      response.end(JSON.stringify(article));
      return;
    }

    const staticPage = url.pathname.match(/^\/api\/trang-tinh\/([^/]+)$/);
    if (staticPage) {
      response.end(JSON.stringify({ slug: staticPage[1], title: "Giới thiệu", body: legacyStaticPage ? '<p><a href="https://www.chanhdayngocthuytien.com/lien-he">chanhdayngocthuytien.com</a><img src="https://chanhdayngocthuytien.com/images/logo-ngoc-thuy-tien.png" alt="Logo"></p>' : "<p>Nội dung nhà vườn</p>" }));
      return;
    }

    if (url.pathname === "/api/san-pham") {
      response.end("[]");
      return;
    }

    response.writeHead(404).end("{}");
  });

  await new Promise(resolve => server.listen(0, "127.0.0.1", resolve));
  const address = server.address();
  return {
    origin: `http://127.0.0.1:${address.port}`,
    searchableArticlePaths: articles.filter(article => !consolidatedLocationArticleSet.has(article.slug))
      .map(article => `/bai-viet/${article.slug}`)
      .filter(articlePath => !redirectedPaths.has(articlePath)),
    close: () => new Promise((resolve, reject) => server.close(error => error ? reject(error) : resolve())),
  };
}
