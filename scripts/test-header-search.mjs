#!/usr/bin/env node
import assert from "node:assert/strict";
import {spawn} from "node:child_process";
import {setTimeout as delay} from "node:timers/promises";
import path from "node:path";
import {mkdir} from "node:fs/promises";
import {createRequire} from "node:module";
import {startContentApi} from "./test-support/content-api.mjs";
import {seedNewsletterDismissal} from "./test-support/newsletter.mjs";
const requirePlaywright=createRequire(new URL(process.env.CI ? "../frontend/package.json" : "../.qa/package.json",import.meta.url));
const {chromium}=requirePlaywright("playwright");

const base="http://127.0.0.1:19797";
// On Linux GitHub Actions node binary can be resolved through the PATH after setup-node.
// Spawn via the portable executable name; avoid embedding hostedtoolcache paths.
const frontendPath=path.resolve(import.meta.dirname,"../frontend");
const api=await startContentApi();
const screenshotDir=path.resolve(import.meta.dirname,"../.qa");
await mkdir(screenshotDir,{recursive:true});
const processServer=spawn(process.platform==="win32"?"node.exe":"node",["node_modules/next/dist/bin/next","start","-H","127.0.0.1","-p","19797"],{cwd:frontendPath,env:{...process.env,API_BASE_URL:api.origin},stdio:"ignore"});
processServer.on("error",error=>{console.error("Next server spawn failed:",error);});
let browser;
try {
  let ready=false;
  for(let i=0;i<75;i++) {
    if(processServer.exitCode!==null)throw Error("Production server exited");
    try{if((await fetch(base+"/",{signal:AbortSignal.timeout(1000)})).ok){ready=true;break;}}catch{}
    await delay(200);
  }
  assert(ready,"production server did not start");
  browser=await chromium.launch({headless:true,...(process.env.CI ? {} : {channel:"chrome"})});
  const paths=["/","/san-pham/chanh-day-ntt-one"];
  let passed=0;
  for(const width of [320,390,1440]) {
    for(const pathname of paths) {
      const page=await browser.newPage({viewport:{width,height:820}});
      await seedNewsletterDismissal(page);
      await page.goto(base+pathname,{waitUntil:"domcontentloaded"});
      // Next streams part of its page tree. Wait until the layout stabilizes
      // before measuring scroll; test Search, not a late image/content shift.
      await page.locator("main:not(.page-skeleton-main)").first().waitFor();
      await page.evaluate(async()=>{await document.fonts.ready;});
      await page.evaluate(()=>window.scrollTo(0, Math.min(900,document.body.scrollHeight-innerHeight)));
      await page.waitForTimeout(150);
      const initialScroll=await page.evaluate(()=>window.scrollY);
      // Click the already-visible sticky icon without Playwright auto-scroll.
      // This isolates genuine app navigation/scroll changes from test-driver scrolling.
      await page.getByRole("button",{name:"Mở tìm kiếm"}).evaluate(element=>element.click());
      const input=page.getByRole("searchbox",{name:"Tìm cây giống, bài viết và kỹ thuật"});
      await input.waitFor({state:"visible",timeout:15000});
      assert.equal(await page.getByRole("button",{name:/^Đóng (bảng )?tìm kiếm$/}).count(),1,"Only one accessible search close button");
      assert.equal(await page.locator("#premium-search-panel .premium-search-close").count(),0,"No duplicate close button in the panel");
      const close=page.getByRole("button",{name:"Đóng tìm kiếm",exact:true});
      assert.equal(await close.getAttribute("aria-controls"),"premium-search-panel");
      assert.equal(await close.getAttribute("aria-expanded"),"true");
      await page.waitForFunction(()=>document.activeElement?.getAttribute("aria-label")==="Tìm cây giống, bài viết và kỹ thuật");
      assert.equal(await page.evaluate(()=>window.scrollY),initialScroll,"Search must not jump to product section");
      assert.equal(new URL(page.url()).pathname,pathname,"Search must not navigate when opening");
      const index=await page.evaluate(async()=>{const r=await fetch("/api/chi-muc-tim-kiem");return r.json()});
      assert.deepEqual(index.filter(item => item.kind === "article").map(item => item.href).sort(), [...api.searchableArticlePaths].sort());
      assert(index.some(item => item.href === "/lien-he") && index.some(item => item.kind === "product"));
      await input.fill("ky thuat trong");
      await page.locator(".premium-search-result").first().waitFor({timeout:7000});
      assert((await page.locator(".premium-search-result").count())>0,"Unaccented Vietnamese search must match articles");
      await input.fill("NTT ONE");
      await page.waitForFunction(() =>
        document.querySelector(".premium-search-result")?.getAttribute("href") === "/san-pham/chanh-day-ntt-one"
      );
      await page.getByRole("button",{name:"Xóa từ khóa"}).click();
      assert.equal(await input.inputValue(),"");
      assert.equal(await page.getByRole("button",{name:"Đóng tìm kiếm",exact:true}).count(),1,"Clearing query must not close the panel");
      await page.getByRole("button",{name:"Đài Nông 1"}).click();
      assert.equal(await input.inputValue(),"Đài Nông 1");
      const sizes=await page.evaluate(()=>({vw:innerWidth,scrollWidth:document.documentElement.scrollWidth,overflow:getComputedStyle(document.documentElement).overflow}));
      assert(sizes.scrollWidth<=sizes.vw+1,"Horizontal overflow "+JSON.stringify(sizes));
      if(width<=1200)assert.equal(sizes.overflow,"hidden","Mobile panel must lock background scroll");
      await page.keyboard.press("Escape");
      await page.waitForFunction(()=>document.querySelector(".premium-search-trigger")?.getAttribute("aria-expanded")==="false");
      assert.equal(await page.evaluate(()=>document.activeElement?.getAttribute("aria-label")),"Mở tìm kiếm","Escape must restore focus");
      assert.equal(await page.evaluate(()=>window.scrollY),initialScroll,"Closing must preserve scroll position");
      assert.equal(await page.locator(".premium-search-content").count(),1,"Content should remain mounted for exit animation");
      if(width<=1200) {
        await page.getByRole("button",{name:"Mở menu"}).click();
        assert.equal(await page.getByRole("button",{name:"Đóng menu"}).getAttribute("aria-expanded"),"true");
        await page.getByRole("button",{name:"Mở tìm kiếm"}).click();
        assert.equal(await page.getByRole("button",{name:"Mở menu"}).getAttribute("aria-expanded"),"false","Search should close mobile menu");
        await page.getByRole("button",{name:"Đóng tìm kiếm"}).click();
      } else {
        await page.getByRole("button",{name:"Cây giống"}).click();
        assert.equal(await page.locator("#premium-mega").getAttribute("inert"),null);
        await page.getByRole("button",{name:"Mở tìm kiếm"}).click();
        assert.notEqual(await page.locator("#premium-mega").getAttribute("inert"),null,"Search should close desktop mega menu");
        await page.getByRole("button",{name:"Đóng tìm kiếm"}).click();
      }
      if(pathname==="/"&&[390,1440].includes(width)){
        await page.getByRole("button",{name:"Mở tìm kiếm"}).click();
        const text=page.getByRole("searchbox",{name:"Tìm cây giống, bài viết và kỹ thuật"});
        await text.fill("NTT ONE");
        await page.locator(".premium-search-result").first().waitFor();
        await page.screenshot({path:path.join(screenshotDir,"search-panel-"+width+".png"),animations:"disabled"});
        await text.press("Enter");
        await page.waitForURL(/\/san-pham\/chanh-day-ntt-one/,{timeout:10000});
      }
      passed++;
      await page.close();
    }
  }
  console.log(JSON.stringify({passed,total:6,viewports:[320,390,1440],paths},null,2));
} finally {
  if(browser)await browser.close();
  processServer.kill();
  await api.close();
}
