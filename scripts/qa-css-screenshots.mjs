#!/usr/bin/env node
// Visual regression guard for CSS-only refactors on real Chromium.
// Capture viewport images before and after a formatting/refactoring step.
import {spawn} from "node:child_process";
import {setTimeout as sleep} from "node:timers/promises";
import {mkdir} from "node:fs/promises";
import path from "node:path";
import {createRequire} from "node:module";
const require=createRequire(new URL("../.qa/package.json",import.meta.url));
const {chromium}=require("playwright");
const mode=process.argv[2];
if(!["before","after"].includes(mode))throw Error("Usage: node scripts/qa-css-screenshots.mjs before|after");
const baseDir=path.resolve(".qa/css-regression",mode);
await mkdir(baseDir,{recursive:true});
const port=process.env.CSS_QA_PORT || "19752";
const base="http://127.0.0.1:"+port;
const server=spawn(process.execPath,["node_modules/next/dist/bin/next","start","-H","127.0.0.1","-p",port],
  {cwd:path.resolve("frontend"),stdio:"ignore"});
let browser;
try {
  let ready=false;
  for(let i=0;i<60;i++){
    if(server.exitCode!==null)throw Error("next start exited");
    try{const r=await fetch(base+"/",{signal:AbortSignal.timeout(800)});if(r.ok){ready=true;break;}}catch{}
    await sleep(200);
  }
  if(!ready)throw Error("Next server not ready");
  browser=await chromium.launch({channel:"chrome",headless:true});
  for(const width of [390,1440]) {
    const context=await browser.newContext({viewport:{width,height:850},deviceScaleFactor:1,
      reducedMotion:"reduce",colorScheme:"light"});
    await context.route(/^https:\/\//,route=>route.abort());
    for(const [slug,url] of [["home","/"],["shop","/cua-hang"],["product","/giong-chanh-day-ntt-one"]]){
      const page=await context.newPage();
      await page.goto(base+url,{waitUntil:"domcontentloaded"});
      await page.locator("main").waitFor();
      await page.evaluate(async()=>{await document.fonts.ready;
        document.querySelectorAll("video").forEach(el=>{el.pause();el.currentTime=0});
        document.querySelectorAll("input").forEach(el=>el.blur());});
      await page.addStyleTag({content:"*, *::before, *::after {animation:none !important;transition:none !important;caret-color:transparent !important;scroll-behavior:auto !important;}"});
      await page.waitForTimeout(150);
      await page.screenshot({path:path.join(baseDir,slug+"-"+width+".png"),animations:"disabled"});
      await page.close();
    }
    await context.close();
  }
  console.log("Saved 6 CSS visual baselines:",baseDir);
}finally{if(browser)await browser.close();server.kill();}
