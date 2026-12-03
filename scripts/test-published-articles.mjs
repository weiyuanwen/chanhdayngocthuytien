import assert from "node:assert/strict";
import { spawn } from "node:child_process";
import { once } from "node:events";
import { createServer } from "node:http";
import { setTimeout as delay } from "node:timers/promises";
import { parse } from "../frontend/node_modules/parse5/dist/index.js";

const api = createServer((request, response) => {
  response.setHeader("Content-Type", "application/json");
  if (request.url?.startsWith("/api/articles?")) {
    response.end(JSON.stringify({ data: [], last_page: 1, total: 0 }));
  } else if (request.url === "/api/static-pages/gioi-thieu") {
    response.end(JSON.stringify({ slug: "gioi-thieu", title: "Giới thiệu", body: "<p>Nội dung nhà vườn</p>" }));
  } else {
    response.writeHead(404).end("{}");
  }
});
api.listen(0, "127.0.0.1");
await once(api, "listening");

const base = "http://127.0.0.1:19858";
const server = spawn(process.execPath, ["node_modules/next/dist/bin/next", process.argv.includes("--dev") ? "dev" : "start", "-H", "127.0.0.1", "-p", "19858"], {
  cwd: new URL("../frontend/", import.meta.url),
  env: { ...process.env, API_BASE_URL: `http://127.0.0.1:${api.address().port}` },
  stdio: "inherit",
});

function elements(node, predicate) {
  return [...(predicate(node) ? [node] : []), ...(node.childNodes ?? []).flatMap(child => elements(child, predicate))];
}

function attr(node, name) {
  return node.attrs?.find(item => item.name === name)?.value;
}

async function page(path) {
  const response = await fetch(base + path, { signal: AbortSignal.timeout(30_000) });
  assert.equal(response.status, 200, path);
  return parse(await response.text());
}

function articleLinks(document) {
  return elements(document, node => node.tagName === "a" && attr(node, "class") === "article-card")
    .map(node => attr(node, "href"));
}

try {
  let ready = false;
  for (let attempt = 0; attempt < 100; attempt++) {
    assert.equal(server.exitCode, null, "Next exited before it was ready");
    try {
      await fetch(base + "/robots.txt", { signal: AbortSignal.timeout(1000) });
      ready = true;
      break;
    } catch {
      await delay(300);
    }
  }
  assert(ready, "Next did not start");

  const first = articleLinks(await page("/bai-viet"));
  const second = articleLinks(await page("/bai-viet?page=2"));
  const about = await page("/trang/gioi-thieu");
  const issues = [];
  if (first.length !== 12 || second.length !== 12) issues.push("Published articles must appear when the API list is empty");
  if (elements(about, node => node.tagName === "footer").length !== 1) issues.push("About must have exactly one footer");
  assert.deepEqual(issues, []);
  assert(!second.some(link => first.includes(link)), "Page 2 must contain different articles");
  await page(first[0]);
  await page(second[0]);
  const invalid = await fetch(base + "/bai-viet?page=99999");
  const invalidBody = await invalid.text();
  assert(invalid.status === 404 || invalidBody.includes("NEXT_HTTP_ERROR_FALLBACK;404"));
  console.log("PASS published article lists, article links, pagination and About footer");
} finally {
  server.kill();
  api.close();
}
