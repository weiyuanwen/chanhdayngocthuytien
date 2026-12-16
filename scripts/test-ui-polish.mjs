import assert from "node:assert/strict";
import {spawn} from "node:child_process";
import {createRequire} from "node:module";
import {setTimeout as delay} from "node:timers/promises";
import {mkdir} from "node:fs/promises";
import path from "node:path";
import {startContentApi} from "./test-support/content-api.mjs";
import {dismissNewsletter} from "./test-support/newsletter.mjs";
const require=createRequire(new URL(process.env.CI?"../frontend/package.json":"../.qa/package.json",import.meta.url));
const {chromium,webkit,devices}=require("playwright");
const baseline=process.argv.includes("--baseline"),base="http://127.0.0.1:19896";
const api=await startContentApi();
const server=spawn(process.execPath,["node_modules/next/dist/bin/next","start","-H","127.0.0.1","-p","19896"],{cwd:path.resolve(import.meta.dirname,"../frontend"),env:{...process.env,API_BASE_URL:api.origin},stdio:"ignore"});
const dir=path.resolve(import.meta.dirname,"../.qa/ui-polish",baseline?"before":"after");await mkdir(dir,{recursive:true});
try{
 let ready=false;for(let i=0;i<100;i++){try{if((await fetch(base,{signal:AbortSignal.timeout(1000)})).ok){ready=true;break;}}catch{}await delay(200);}assert(ready);
 const routes=["/","/cua-hang","/giong-chanh-day-ntt-one","/kien-thuc","/bai-viet/cach-trong-chanh-day-dung-ky-thuat","/lien-he","/gio-hang","/thanh-toan","/video-ky-thuat","/gioi-thieu"];
 for(const [name,engine,options] of [["iphone",webkit,devices["iPhone 13"]],["small",chromium,{viewport:{width:320,height:720},hasTouch:true,isMobile:true}],["tablet",chromium,{viewport:{width:820,height:1180},hasTouch:true,isMobile:true}],["desktop",chromium,{viewport:{width:1440,height:900}}]]){
   const browser=await engine.launch({headless:true,...(engine===chromium&&!process.env.CI?{channel:"chrome"}:{})});
   try{
     const page=await browser.newPage(options);page.setDefaultTimeout(15000);const errors=[];page.on("pageerror",e=>errors.push(e.message));
     // Let Next.js RSC prefetches settle before navigating again. WebKit can
     // otherwise report a canceled same-origin prefetch as a pageerror.
     // Default-network search warmup and normal video playback have dedicated regression suites.
     await page.addInitScript(()=>Object.defineProperty(navigator,"connection",{configurable:true,value:{saveData:true,effectiveType:"4g"}}));
     await page.route("**/api/the-meta", route => route.fulfill({json: {pixelId: null}}));
     await page.route(/^https:\/\//,r=>r.abort());
     await page.route("**/api/san-pham",r=>r.fulfill({status:200,contentType:"application/json",body:JSON.stringify([{slug:"chanh-day-ntt-one",name:"Chanh dây NTT One",category:"seedlings",price:2250000,compare_price:null}])}));
     const goto=async(p)=>{await page.goto(base+p,{waitUntil:"domcontentloaded"});await page.locator('.premium-header[data-header-ready="true"]').waitFor();await page.locator('main:not(.page-skeleton-main)').first().waitFor();await dismissNewsletter(page);await page.waitForLoadState("networkidle");};
     for(const route of routes){
       await goto(route);
       if(route==="/"&&name==="small"){
         assert.equal((await page.locator("#newsletter-title").textContent())?.trim(),"Nhận tin tư vấn mua giống");
         const phoneValidity=await page.locator("#newsletter-phone").evaluate(input=>{
           input.value="0712345678";const invalid=!input.checkValidity();
           input.value="0987 358 181";const domestic=input.checkValidity();
           input.value="+84 987 358 181";const international=input.checkValidity();
           return {invalid,domestic,international};
         });
         assert.deepEqual(phoneValidity,{invalid:true,domestic:true,international:true},"Newsletter accepts valid Vietnamese mobile formats only");
         await page.locator("#video-ky-thuat").scrollIntoViewIfNeeded();
         await page.getByRole("heading",{name:"Kinh nghiệm trồng chanh dây"}).waitFor();
       }
       if(route==="/thanh-toan"||route==="/gio-hang"){await page.evaluate(()=>{localStorage.setItem("ntt-cart-v1",JSON.stringify([{slug:"giong-chanh-day-ntt-one",quantity:1}]));window.dispatchEvent(new Event("ntt-cart-change"));});await page.locator(".store-cart-line").first().waitFor();}
       const report=await page.evaluate(()=>{
         const vis=el=>el.getClientRects().length&&getComputedStyle(el).visibility!=="hidden";
         const fields=[...document.querySelectorAll('main input:not([type=checkbox]):not([type=radio]):not([type=hidden]),main select,main textarea')].filter(vis).map(el=>({name:el.getAttribute("name")||el.getAttribute("placeholder")||el.tagName,font:parseFloat(getComputedStyle(el).fontSize),type:el.getAttribute("type"),height:Math.round(el.getBoundingClientRect().height)}));
         return {overflow:document.documentElement.scrollWidth-document.documentElement.clientWidth,fields,footer:!!document.querySelector("footer"),header:Math.round(document.querySelector(".premium-nav").getBoundingClientRect().width)};
       });
       console.log(JSON.stringify({name,route,...report}));
       if(!baseline){assert(report.overflow<=1,name+" "+route+" overflow");if(name!=="desktop")assert(report.fields.every(f=>f.font>=16),name+" "+route+" input font under 16px");assert(report.fields.every(f=>f.type!=="search"),"Native search decoration");}
       if(!process.env.CI&&["/","/cua-hang","/giong-chanh-day-ntt-one","/kien-thuc","/lien-he"].includes(route)&&["iphone","desktop"].includes(name))await page.screenshot({path:path.join(dir,name+"-"+(route.slice(1)||"home")+".jpg"),type:"jpeg",quality:65,animations:"disabled"});
     }
     if(!baseline){
       await goto("/giong-chanh-day-ntt-one");const gallery=page.locator(".store-gallery");const thumbs=gallery.locator(".store-thumbnails button");assert(await thumbs.count()>1);
       const rail=gallery.locator(".store-gallery-main");
       if ((options.viewport?.width ?? 0) >= 768) {
         await page.waitForFunction(() => {
           const image = document.querySelector(".store-gallery-main [data-full-image=true] img");
           return image?.complete && image.naturalWidth >= 1000
             && /\/images\/migrated\/[a-f0-9]+\.webp$/.test(image.currentSrc);
         });
       }
       const waitActive=async(n)=>{await page.waitForFunction(n=>document.querySelectorAll(".store-thumbnails button")[n]?.getAttribute("aria-pressed")==="true",n);await page.waitForFunction(n=>{const e=document.querySelector(".store-gallery-main");return Math.abs(e.scrollLeft-e.clientWidth*n)<2;},n);};
       assert.equal(await rail.locator('[data-full-image="true"]').count(),1,"Only the first full-size gallery image should be requested initially");
       await thumbs.nth(1).click();await waitActive(1);
       assert.equal(await rail.locator('[data-full-image="true"]').count(),2,"Load full resolution when selected");
       await rail.focus();await page.keyboard.press("ArrowLeft");await waitActive(0);
       await gallery.getByRole("button",{name:"Ảnh tiếp theo",exact:true}).click();await waitActive(1);
       await rail.evaluate(el=>el.scrollTo({left:0,behavior:"instant"}));await waitActive(0);
       if(name==="small"){
         const box=await rail.boundingBox(),cdp=await page.context().newCDPSession(page);
         const x=box.x+box.width*.8,y=box.y+box.height*.5;
         await cdp.send("Input.dispatchTouchEvent",{type:"touchStart",touchPoints:[{x,y}]});
         for(let i=1;i<=12;i++){await cdp.send("Input.dispatchTouchEvent",{type:"touchMove",touchPoints:[{x:x-box.width*.65*i/12,y}]});await delay(16);}
         await cdp.send("Input.dispatchTouchEvent",{type:"touchEnd",touchPoints:[]});
         await waitActive(1);await cdp.detach();
       }
       await page.emulateMedia({reducedMotion:"reduce"});
       await thumbs.first().click();await waitActive(0);
       assert.equal(await rail.evaluate(el=>getComputedStyle(el).scrollSnapType),"x mandatory");
       for(const route of ["/","/cua-hang","/kien-thuc"]){await goto(route);const input=page.locator("main [role=searchbox]").first();await input.fill("zzzz-nothing");const clear=page.getByRole("button",{name:"Xóa từ khóa",exact:true});await clear.click();assert.equal(await input.inputValue(),"");}
       await page.emulateMedia({reducedMotion:"no-preference"});
       await goto("/video-ky-thuat");
       const videoRail=page.locator(".technical-rail"),next=page.getByRole("button",{name:"Video tiếp theo"});
       await videoRail.scrollIntoViewIfNeeded();
       await next.evaluate(el=>{el.click();el.click();});
       await page.waitForFunction(()=>Number(document.querySelector(".technical-controls span")?.textContent?.split("/")[0])>=3);
       await goto("/lien-he");
       await page.evaluate(()=>window.scrollTo({top:document.documentElement.scrollHeight,behavior:"instant"}));
       const footerLink=page.locator(".footer-bottom a").last();
       await footerLink.waitFor({state:"visible"});
       assert(await footerLink.evaluate(el=>{const r=el.getBoundingClientRect();const at=document.elementFromPoint(r.left+r.width/2,r.top+r.height/2);return at===el||el.contains(at);}),"Footer link obstructed by dock");
       if(name!=="desktop"){
         assert(await page.locator(".footer-group > a").evaluateAll(els=>els.every(el=>el.getBoundingClientRect().height>=32)),"Footer touch area too small");
       }
       const hub=page.locator(".contact-hub-trigger");
       await hub.click();await page.locator(".contact-hub-panel.is-open").waitFor({state:"visible"});
       await page.waitForFunction(()=>document.activeElement?.closest(".contact-hub-panel")!==null);
       await page.keyboard.press("Escape");await page.waitForFunction(()=>document.querySelector(".contact-hub-panel")?.inert);
       if(!process.env.CI&&["iphone","desktop"].includes(name))await page.screenshot({path:path.join(dir,name+"-footer.jpg"),type:"jpeg",quality:65,animations:"disabled"});
       if(name==="small"){
         const constrained=await browser.newPage(options);
         await constrained.addInitScript(()=>Object.defineProperty(navigator,"connection",{configurable:true,value:{saveData:true,effectiveType:"2g"}}));
         const videoRequests=[];
         await constrained.route("**/videos/*.mp4",route=>{videoRequests.push(route.request().url());return route.abort();});
         await constrained.route(/^https:\/\//,r=>r.abort());
         await constrained.goto(base,{waitUntil:"domcontentloaded"});await constrained.locator('.premium-header[data-header-ready="true"]').waitFor();
         await dismissNewsletter(constrained);
         await constrained.locator("#hanh-trinh-cay-giong").scrollIntoViewIfNeeded();await delay(1800);
         assert.equal(videoRequests.length,0,"Save-Data must not download decorative videos");
         assert(await constrained.locator(".hero-background-video").evaluateAll(els=>els.every(el=>!el.getAttribute("src")&&el.paused)));
         await constrained.close();
       }
     }
     assert.deepEqual(errors,[]);console.log(JSON.stringify({name,result:"PASS",routes:routes.length}));
   }finally{await browser.close();}
 }
}finally{server.kill();await api.close();}
