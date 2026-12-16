#!/usr/bin/env node
// Header/Menu alignment and color regression on current storefront and article templates.
// Pure presentation change: no edits to product discovery or navigation route logic.
import assert from "node:assert/strict";
import { spawn } from "node:child_process";
import { setTimeout as delay } from "node:timers/promises";
import path from "node:path";
import { createRequire } from "node:module";
import { startContentApi } from "./test-support/content-api.mjs";
import { seedNewsletterDismissal } from "./test-support/newsletter.mjs";
const requirePlaywright = createRequire(new URL(process.env.CI ? "../frontend/package.json" : "../.qa/package.json", import.meta.url));
const { chromium } = requirePlaywright("playwright");
const port = "19849";
const base = "http://127.0.0.1:" + port;
const frontendDir = path.resolve(import.meta.dirname, "../frontend");
const api = await startContentApi();
const server = spawn(process.platform === "win32" ? "node.exe" : "node", ["node_modules/next/dist/bin/next", "start", "-H", "127.0.0.1", "-p", port], { cwd: frontendDir, env: { ...process.env, API_BASE_URL: api.origin }, stdio: "ignore" });
server.on("error", error => console.error("Header regression server failed to start:", error));
let browser;
try {
  let ready = false;
  for (let i = 0; i < 75; i++) {
    if (server.exitCode !== null) throw Error("Next server exited");
    try { if ((await fetch(base + "/", { signal: AbortSignal.timeout(1000) })).ok) { ready = true; break; } } catch {}
    await delay(200);
  }
  assert(ready, "Next production server is not ready");
  browser = await chromium.launch({ headless: true, ...(process.env.CI ? {} : { channel: "chrome" }) });
  const routes = ["/", "/bai-viet/cach-trong-chanh-day-dung-ky-thuat", "/cua-hang"];
  const widths = [320, 360, 375, 390, 430, 640, 767, 768, 1024, 1200, 1201, 1440, 1920];
  let passed = 0;
  for (const width of widths) {
    for (const route of routes) {
      const page = await browser.newPage({ viewport: { width, height: 850 } });
      await seedNewsletterDismissal(page);
      await page.goto(base + route, { waitUntil: "domcontentloaded" });
      const geometry = await page.evaluate(() => {
        const bounds = selector => document.querySelector(selector)?.getBoundingClientRect();
        const nav = bounds(".premium-nav"), content = bounds(".store-wrap");
        return {
          navLeft: Math.round(nav.left), navRight: Math.round(nav.right),
          contentLeft: content ? Math.round(content.left) : null,
          contentRight: content ? Math.round(content.right) : null,
          overflow: document.documentElement.scrollWidth > innerWidth
        };
      });
      if (route !== "/") {
        assert.equal(geometry.navLeft, geometry.contentLeft, "Header left edge differs from article/storefront at " + width + "px");
        assert.equal(geometry.navRight, geometry.contentRight, "Header right edge differs from article/storefront at " + width + "px");
      }
      assert(!geometry.overflow, "Horizontal overflow at " + width + "px " + route);
      if (width <= 1200) {
        await page.getByRole("button", { name: "Mở menu" }).click();
        const item = page.locator(".premium-mobile-list > div > button").first();
        const textColor = await item.evaluate(element => getComputedStyle(element).color);
        const iconColor = await item.locator("svg").evaluate(element => getComputedStyle(element).color);
        assert.equal(textColor, "rgb(25, 51, 39)", "Menu text reverted to unwanted default color");
        assert.equal(iconColor, textColor, "Menu chevron must share text color");
      }
      passed++;
      await page.close();
    }
  }
  console.log(JSON.stringify({ passed, total: widths.length * routes.length, widths, routes, result: "PASS" }));
} finally {
  if (browser) await browser.close();
  server.kill();
  await api.close();
}
