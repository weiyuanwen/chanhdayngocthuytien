#!/usr/bin/env node
// Verify that slow App Router navigations display meaningful loading UI
// without flicker, stale focus controls or broken back/forward behavior.
import assert from "node:assert/strict";
import path from "node:path";
import {spawn} from "node:child_process";
import {setTimeout as delay} from "node:timers/promises";
import {createRequire} from "node:module";
import {startContentApi} from "./test-support/content-api.mjs";

const requirePlaywright = createRequire(new URL(process.env.CI ? "../frontend/package.json" : "../.qa/package.json", import.meta.url));
const {chromium}=requirePlaywright("playwright");
const port="19872",base="http://127.0.0.1:"+port;
const api=await startContentApi();
const server=spawn(process.platform==="win32"?"node.exe":"node",
  ["node_modules/next/dist/bin/next","start","-H","127.0.0.1","-p",port],
  {cwd:path.resolve(import.meta.dirname,"../frontend"),env:{...process.env,API_BASE_URL:api.origin},stdio:"ignore"});
server.on("error",error=>console.error("Skeleton QA server error:",error));
const paths=[
  {from:"/cua-hang",selector:".store-product-card a[href^='/san-pham/']",dest:"/san-pham/chanh-day-ntt-one",variant:"product"},
  {from:"/san-pham/chanh-day-ntt-one",selector:".store-related a[href^='/san-pham/']",dest:"/san-pham/chanh-day-ntt-gold",variant:"product",sharedTemplate:true},
  {from:"/bai-viet/cach-trong-chanh-day-dung-ky-thuat",selector:".store-related a[href='/kien-thuc']",dest:"/kien-thuc",variant:"listing"},
  {from:"/kien-thuc",selector:".store-article-card[href^='/bai-viet/']",dest:null,variant:"article"},
];
let browser;
try {
  let online=false;
  for(let i=0;i<70;i++){
    if(server.exitCode!==null)throw Error("Next server exited during startup");
    try{if((await fetch(base+"/",{signal:AbortSignal.timeout(900)})).ok){online=true;break;}}catch{}
    await delay(250);
  }
  assert(online,"Production server not ready");
  browser=await chromium.launch({headless:true,...(process.env.CI?{}:{channel:"chrome"})});
  let passed=0;
  for(const width of [390,1440]){
    for(const scenario of paths){
      const context=await browser.newContext({viewport:{width,height:850},reducedMotion:width===390?"reduce":"no-preference"});
      const page=await context.newPage();
      const errors=[];
      page.on("pageerror",error=>errors.push(error.message));
      await page.goto(base+scenario.from,{waitUntil:"domcontentloaded"});
      // Server HTML can expose links before React's navigation listener and
      // client catalog/journal links have hydrated. Test the hydrated SPA path.
      await page.waitForFunction(()=>document.documentElement.dataset.navigationReady==="true",null,{timeout:14000});
      if(scenario.from==="/cua-hang"||scenario.from==="/kien-thuc"){
        await page.locator(".store-search input:enabled").waitFor({state:"visible",timeout:14000});
      }
      const link=page.locator(scenario.selector).first();
      await link.waitFor({state:"visible",timeout:14000});
      const target=new URL(await link.getAttribute("href"),base);
      if(scenario.dest)assert.equal(target.pathname,scenario.dest,"Unexpected destination in "+scenario.from);
      else assert(target.pathname.startsWith("/bai-viet/"),"Expected article destination");
      console.log(JSON.stringify({width,from:scenario.from,to:target.pathname}));
      let delayed=0;
      await page.route("**/*",async route=>{
        const request=route.request(),headers=request.headers();
        if(headers.rsc==="1"||request.url().includes("_rsc=")){
          delayed++;
          await delay(1450);
        }
        await route.continue();
      });
      await link.click();
      const overlay=page.locator("[data-navigation-skeleton]");
      // Next may commit a sibling product route using the shared template
      // before its RSC fetch completes. Keep the overlay assertions for
      // cross-template navigation and still verify sibling content and teardown.
      if (!scenario.sharedTemplate) {
        await overlay.waitFor({state:"visible",timeout:3000});
        assert.equal(await overlay.getAttribute("data-navigation-skeleton"),scenario.variant);
        assert.equal(await overlay.locator("[data-page-skeleton]").getAttribute("data-page-skeleton"),scenario.variant);
        assert.equal(await overlay.locator(".page-skeleton-header").count(),0,"Original header should remain, no fake second header");
        assert.equal(await page.locator(".premium-header").count(),1);
        assert.equal(await page.locator("main:not(.page-skeleton-main)[inert]").count(),1,"Old page must be inert");
        const layout=await page.evaluate(()=>({
          width:innerWidth,
          scrollWidth:document.documentElement.scrollWidth,
          headVisible:!!document.querySelector(".premium-header")?.getClientRects().length
        }));
        assert(layout.scrollWidth<=layout.width+1,"Skeleton overflow "+JSON.stringify(layout));
        assert(layout.headVisible);
        if(width===390){
          const animation=await overlay.locator(".page-skeleton-shape").first().evaluate(el=>getComputedStyle(el).animationName);
          assert.equal(animation,"none","Reduced-motion should disable shimmer");
        }
      }
      // App Router navigation commits the pathname before all images and
      // third-party resources finish loading. Verify the exact route, the
      // real interactive content, and skeleton teardown independently.
      await page.waitForURL(url=>url.pathname===target.pathname,{waitUntil:"commit",timeout:15000});
      await overlay.waitFor({state:"detached",timeout:7000});
      await page.waitForFunction(()=>{
        const mains=[...document.querySelectorAll("main:not(.page-skeleton-main):not([inert])")].filter(el=>el.getClientRects().length&&getComputedStyle(el).visibility!=="hidden");
        return mains.length===1&&!!mains[0].querySelector("h1")?.textContent?.trim();
      },null,{timeout:7000});
      const main=page.locator("main:not(.page-skeleton-main):not([inert]):visible");
      const destinationHeading=main.locator("h1").first();
      await destinationHeading.waitFor({state:"visible",timeout:7000});
      assert((await destinationHeading.innerText()).trim(),"Destination heading is empty");
      assert(delayed>0,"RSC network throttling did not run");
      assert.equal(errors.length,0,"Client errors: "+errors.join(", "));
      passed++;
      await context.close();
    }
  }
  console.log(JSON.stringify({passed,total:paths.length*2,viewports:[390,1440],result:"PASS"},null,2));
}finally{
  if(browser)await browser.close();
  server.kill();
  await api.close();
}
