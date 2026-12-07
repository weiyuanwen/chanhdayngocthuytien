import assert from "node:assert/strict";
import { spawn } from "node:child_process";
import { setTimeout as delay } from "node:timers/promises";
import { parse } from "../frontend/node_modules/parse5/dist/index.js";
import { startContentApi } from "./test-support/content-api.mjs";

const api = await startContentApi({ legacyStaticPage: true });

const base = "http://127.0.0.1:19858";
const server = spawn(process.execPath, ["node_modules/next/dist/bin/next", process.argv.includes("--dev") ? "dev" : "start", "-H", "127.0.0.1", "-p", "19858"], {
  cwd: new URL("../frontend/", import.meta.url),
  env: { ...process.env, API_BASE_URL: api.origin, NEXT_PUBLIC_SITE_URL: "https://chanhdayngocthuytien.com" },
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

  const firstDocument = await page("/bai-viet");
  const secondDocument = await page("/bai-viet?page=2");
  const first = articleLinks(firstDocument);
  const second = articleLinks(secondDocument);
  const oldAbout = await fetch(base + "/trang/gioi-thieu", { redirect: "manual" });
  assert.equal(oldAbout.status, 308);
  assert.equal(oldAbout.headers.get("location"), "/gioi-thieu");
  const about = await page("/gioi-thieu");
  assert(elements(about, node => node.tagName === "link" && attr(node, "rel") === "canonical")
    .some(node => attr(node, "href") === "https://chanhdayngocthuytien.vn/gioi-thieu"));
  const dynamicPage = await page("/kiem-tra-ten-mien");
  assert(elements(dynamicPage, node => node.tagName === "a")
    .some(node => attr(node, "href") === "https://chanhdayngocthuytien.vn/lien-he"));
  assert(elements(dynamicPage, node => node.tagName === "img")
    .some(node => attr(node, "src") === "https://chanhdayngocthuytien.vn/images/logo-ngoc-thuy-tien.png"));
  for (const asset of ["/images/logo-ngoc-thuy-tien.png", "/images/social/og-home.jpg"]) {
    const response = await fetch(base + asset);
    assert.equal(response.status, 200);
    assert.match(response.headers.get("content-type"), /^image\//);
  }
  assert(elements(about, node => node.tagName === "link" && attr(node, "rel") === "canonical")
    .some(node => new URL(attr(node, "href"), base).pathname === "/gioi-thieu"));
  const issues = [];
  if (first.length !== 12 || second.length !== 12) issues.push("Published articles must come from the paginated backend API");
  if (elements(about, node => node.tagName === "footer").length !== 1) issues.push("About must have exactly one footer");
  assert.deepEqual(issues, []);
  assert(!second.some(link => first.includes(link)), "Page 2 must contain different articles");
  const firstArticle = await page(first[0]);
  assert(elements(firstArticle, node => attr(node, "class") === "store-prose").length === 1, "The article detail must show the backend-supplied body");
  await page(second[0]);
  const invalid = await fetch(base + "/bai-viet?page=99999");
  const invalidBody = await invalid.text();
  assert(invalid.status === 404 || invalidBody.includes("NEXT_HTTP_ERROR_FALLBACK;404"));
  console.log("PASS API-backed article lists, editable backend content, pagination and About footer");
} finally {
  server.kill();
  await api.close();
}
