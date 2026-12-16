#!/usr/bin/env node
import assert from "node:assert/strict";
import {spawn} from "node:child_process";
import {setTimeout as delay} from "node:timers/promises";
import {createRequire} from "node:module";
import {mkdir} from "node:fs/promises";
import path from "node:path";
import {gzipSync} from "node:zlib";
import {startContentApi} from "./test-support/content-api.mjs";
import {seedNewsletterDismissal} from "./test-support/newsletter.mjs";
const require=createRequire(new URL(process.env.CI?"../frontend/package.json":"../.qa/package.json",import.meta.url));
const {chromium,webkit,devices}=require("playwright");
const base="http://127.0.0.1:19889",baseline=process.argv.includes("--baseline");
const api=await startContentApi();
const server=spawn(process.platform==="win32"?"node.exe":"node",["node_modules/next/dist/bin/next","start","-H","127.0.0.1","-p","19889"],{cwd:path.resolve(import.meta.dirname,"../frontend"),env:{...process.env,API_BASE_URL:api.origin},stdio:"ignore"});
const dir=path.resolve(import.meta.dirname,"../.qa/search-performance");
await mkdir(dir,{recursive:true});
try {
  let ready=false;
  for(let i=0;i<75;i++){try{if((await fetch(base,{signal:AbortSignal.timeout(1000)})).ok){ready=true;break;}}catch{}await delay(200);}
  assert(ready,"Server not ready");
  const payload=await (await fetch(base+"/api/chi-muc-tim-kiem")).text();
  const records=JSON.parse(payload);
  console.log(JSON.stringify({records:records.length,bytes:Buffer.byteLength(payload),gzipBytes:gzipSync(payload).length}));
  assert.deepEqual(records.filter(item => item.kind === "article").map(item => item.href).sort(), [...api.searchableArticlePaths].sort());
  assert(gzipSync(payload).length<40*1024,"Search index exceeds 40KiB compressed budget");
  for(const [name,engine,options] of [["iphone-webkit",webkit,devices["iPhone 13"]],["android-chromium",chromium,devices["Pixel 7"]],["desktop-chromium",chromium,{viewport:{width:1440,height:900}}]]){
    if(baseline&&name!=="iphone-webkit")continue;
    const browser=await engine.launch({headless:true,...(engine===chromium&&!process.env.CI?{channel:"chrome"}:{})});
    try{
      const page=await browser.newPage(options);
      await seedNewsletterDismissal(page);
      page.setDefaultTimeout(15000);
      let requests=0,completed=0;
      await page.route("**/api/chi-muc-tim-kiem",async route=>{
        requests++;
        await delay(650);
        await route.fulfill({status:200,contentType:"application/json",body:payload});
        completed++;
      });
      await page.goto(base,{waitUntil:"domcontentloaded"});
      await page.locator('.premium-header[data-header-ready="true"]').waitFor();
      if(baseline)await delay(2600);
      else {
        for(let i=0;completed===0&&i<120;i++)await delay(100);
        assert.equal(completed,1,"Idle prefetch must complete without opening search");
        await delay(100);
      }
      const before=requests;
      const t=performance.now();
      await page.getByRole("button",{name:"Mở tìm kiếm",exact:true}).click();
      const input=page.getByRole("searchbox",{name:"Tìm cây giống, bài viết và kỹ thuật"});
      await input.fill("NTT ONE");
      await page.waitForFunction(()=>document.querySelector(".premium-search-result-heading strong")?.textContent==="Kết quả tìm kiếm"&&document.querySelector(".premium-search-result strong")?.textContent?.includes("NTT ONE"));
      const elapsed=Math.round(performance.now()-t);
      if(!baseline){
        assert.equal(before,1,"Index should already be requested before opening");
        assert.equal(requests,1,"Opening must share the prefetch");
        assert.equal(await input.getAttribute("type"),"text","Native search chrome must not be rendered");
        assert.equal(await input.getAttribute("inputmode"),"search");
        assert.equal(await input.getAttribute("enterkeyhint"),"search");
        assert.equal(await page.locator(".premium-search-field > svg").count(),1);
        assert.equal(await page.locator(".premium-search-field > button").count(),1);
        assert.equal(await page.getByRole("button",{name:"Xóa từ khóa"}).count(),1);
        await page.screenshot({path:path.join(dir,name+".png"),animations:"disabled"});
        await page.getByRole("button",{name:"Xóa từ khóa"}).click();
        assert.equal(await input.inputValue(),"");
        assert.equal(await page.locator(".premium-search-field > button").count(),0);
        await page.getByRole("button",{name:"Đóng tìm kiếm",exact:true}).click();
        await page.getByRole("button",{name:"Mở tìm kiếm",exact:true}).click();
        await input.fill("dai nong 1");
        await page.waitForFunction(()=>document.querySelector(".premium-search-result")?.getAttribute("href")==="/san-pham/chanh-day-dai-nong-1");
        assert.equal(requests,1,"Reopen must reuse index");
      }
      console.log(JSON.stringify({name,baseline,before,requests,completed,clickToResultMs:elapsed}));
      await page.close();
      if(!baseline&&name==="android-chromium"){
        const cold=await browser.newPage(options);
        await seedNewsletterDismissal(cold);
        cold.setDefaultTimeout(15000);
        await cold.addInitScript(()=>Object.defineProperty(navigator,"connection",{configurable:true,value:{saveData:true,effectiveType:"4g"}}));
        let attempts=0,allowSuccess=false;
        await cold.route("**/api/chi-muc-tim-kiem",async route=>{
          attempts++;
          await delay(300);
          if(!allowSuccess)await route.fulfill({status:503,body:"Unavailable"});
          else await route.fulfill({status:200,contentType:"application/json",body:payload});
        });
        await cold.goto(base,{waitUntil:"domcontentloaded"});
        await cold.locator('.premium-header[data-header-ready="true"]').waitFor();
        await delay(3200);
        assert.equal(attempts,0,"Save-Data must suppress speculative index downloads");
        await cold.getByRole("button",{name:"Mở tìm kiếm",exact:true}).click();
        await cold.getByRole("searchbox",{name:"Tìm cây giống, bài viết và kỹ thuật"}).fill("NTT ONE");
        await cold.getByRole("button",{name:"Thử lại",exact:true}).waitFor();
        const failedAttempts=attempts;
        assert(failedAttempts>=1&&failedAttempts<=2,"Initial intent and panel load may retry a failed prefetch once");
        allowSuccess=true;
        await cold.getByRole("button",{name:"Thử lại",exact:true}).click();
        await cold.waitForFunction(()=>document.querySelector(".premium-search-result")?.getAttribute("href")==="/san-pham/chanh-day-ntt-one");
        assert.equal(attempts,failedAttempts+1,"Explicit retry must issue exactly one request");
        console.log(JSON.stringify({name:"save-data-cold-retry",attempts,result:"PASS"}));
        await cold.close();
      }
    }finally{await browser.close();}
  }
}finally{server.kill();await api.close();}
