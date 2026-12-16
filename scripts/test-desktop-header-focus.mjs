#!/usr/bin/env node
import assert from "node:assert/strict";
import {spawn} from "node:child_process";
import {setTimeout as delay} from "node:timers/promises";
import {mkdir} from "node:fs/promises";
import path from "node:path";
import {createRequire} from "node:module";
import {startContentApi} from "./test-support/content-api.mjs";
import {seedNewsletterDismissal} from "./test-support/newsletter.mjs";
const requirePlaywright=createRequire(new URL(process.env.CI?"../frontend/package.json":"../.qa/package.json",import.meta.url));
const {chromium,webkit}=requirePlaywright("playwright");
const base="http://127.0.0.1:19883";
const api=await startContentApi();
const server=spawn(process.platform==="win32"?"node.exe":"node",["node_modules/next/dist/bin/next","start","-H","127.0.0.1","-p","19883"],{cwd:path.resolve(import.meta.dirname,"../frontend"),env:{...process.env,API_BASE_URL:api.origin},stdio:"ignore"});
const dir=path.resolve(import.meta.dirname,"../.qa/desktop-header");
await mkdir(dir,{recursive:true});
try{
  let ready=false;
  for(let i=0;i<75;i++){try{if((await fetch(base,{signal:AbortSignal.timeout(1000)})).ok){ready=true;break;}}catch{} await delay(200);}
  assert(ready,"Production server not ready");
  for(const [name,driver] of [["chromium",chromium],["webkit",webkit]]){
    if(process.env.CI && name==="webkit")continue;
    const browser=await driver.launch({headless:true,...(name==="chromium"&&!process.env.CI?{channel:"chrome"}:{})});
    try{
      for(const [width,height] of [[1280,720],[1440,900],[1920,1080]]){
        const page=await browser.newPage({viewport:{width,height}});
        await seedNewsletterDismissal(page);
        const errors=[];
        page.on("pageerror",e=>errors.push(e.message));
        page.setDefaultTimeout(15000);
        console.log(JSON.stringify({name,width,height,phase:"desktop-start"}));
        await page.goto(base,{waitUntil:"domcontentloaded",timeout:15000});
        // Analytics, images and media need not finish to test a hydrated header.
        await page.locator('.premium-header[data-header-ready="true"]').waitFor({state:"visible"});
        const menu=page.locator("#premium-mega");
        const buttons=page.locator(".premium-nav-links button");
        // A pointer that merely crosses the trigger must not open a panel.
        const firstBox=await buttons.first().boundingBox();
        await page.evaluate(({x,y})=>{
          const el=document.elementFromPoint(x,y);
          el.dispatchEvent(new PointerEvent("pointerover",{bubbles:true,pointerType:"mouse"}));
          el.dispatchEvent(new PointerEvent("pointerout",{bubbles:true,pointerType:"mouse",relatedTarget:document.body}));
        },{x:firstBox.x+firstBox.width/2,y:firstBox.y+firstBox.height/2});
        await page.waitForTimeout(140);
        assert.equal(await buttons.first().getAttribute("aria-expanded"),"false","Transient hover must not open menu");
        await buttons.first().hover();
        await page.waitForFunction(()=>document.querySelector("#premium-mega")?.classList.contains("is-expanded"));
        // Sample real rendered frames, not just class changes or final screenshots.
        const frames=()=>page.evaluate(async()=>{
          const panel=document.querySelector("#premium-mega"),samples=[];
          const start=performance.now();
          while(performance.now()-start<410){
            const layer=panel.querySelector('[data-mega-current="true"]');
            samples.push({height:panel.getBoundingClientRect().height,opacity:Number(getComputedStyle(layer).opacity)});
            await new Promise(requestAnimationFrame);
          }
          return samples;
        });
        const opening=await frames();
        const full=opening.at(-1).height;
        assert(full>100,"Mega menu did not expand");
        assert(opening.some(f=>f.height>2&&f.height<full-2),"Opening must interpolate actual panel height");
        assert(opening.some(f=>f.opacity>0&&f.opacity<0.99),"Opening must fade content");
        const link=menu.locator('[data-mega-current="true"] a').first();
        await link.hover();
        assert.equal(await buttons.first().getAttribute("aria-expanded"),"true","Moving into panel should keep it open");
        await buttons.nth(1).hover();
        await page.waitForFunction(()=>document.querySelectorAll(".premium-nav-links button")[1]?.getAttribute("aria-expanded")==="true");
        const switching=await frames(),nextHeight=switching.at(-1).height;
        assert(nextHeight<full-20,"Nursery panel should be shorter");
        assert(switching.some(f=>f.height>nextHeight+2&&f.height<full-2),"Switch must interpolate height instead of snapping");
        assert(switching.some(f=>f.opacity>0&&f.opacity<0.99),"Incoming group must fade");
        assert.equal(await menu.locator(".premium-mega-layer:not([inert])").count(),1,"Only current group may be interactive");
        for(const i of [2,0,3]){
          await buttons.nth(i).hover();
        }
        await page.waitForFunction(()=>document.querySelectorAll(".premium-nav-links button")[3]?.getAttribute("aria-expanded")==="true");
        await page.waitForTimeout(410);
        assert.equal(await menu.locator('[data-mega-current="true"] p').first().innerText(),"Khám phá kỹ thuật");
        assert.equal(await menu.locator(".premium-mega-layer:not([inert])").count(),1);
        const beforeClose=await menu.evaluate(el=>el.getBoundingClientRect().height);
        await page.mouse.move(5,height-5);
        await page.waitForFunction(()=>!document.querySelector("#premium-mega")?.classList.contains("is-expanded"));
        const closing=await frames();
        assert(closing.some(f=>f.height>2&&f.height<beforeClose-2),"Closing must interpolate height");
        assert(closing.at(-1).height<2,"Closed panel must collapse completely");
        assert.equal(await menu.locator(".premium-mega-layer:not([inert])").count(),0);
        await page.emulateMedia({reducedMotion:"reduce"});
        await buttons.first().focus();
        await page.keyboard.press("Enter");
        // The global accessibility rule uses 0.01ms rather than literal zero.
        const reduced=await menu.evaluate(el=>getComputedStyle(el).transitionDuration.split(",").map(v=>Number.parseFloat(v)));
        assert(reduced.every(v=>v<=0.001),"Reduced motion must eliminate perceptible transitions");
        await page.keyboard.press("Escape");
        await page.emulateMedia({reducedMotion:"no-preference"});
        await buttons.first().focus();
        await page.keyboard.press("Enter");
        assert.equal(await buttons.first().getAttribute("aria-expanded"),"true");
        await page.keyboard.press("Escape");
        assert.equal(await buttons.first().getAttribute("aria-expanded"),"false");
        const trigger=page.getByRole("button",{name:"Mở tìm kiếm"});
        await trigger.click();
        const input=page.getByRole("searchbox",{name:"Tìm cây giống, bài viết và kỹ thuật"});
        await input.waitFor();
        await page.waitForFunction(()=>document.activeElement===document.querySelector(".premium-search-field input"));
        await page.locator(".premium-search-result").first().waitFor();
        await page.waitForTimeout(450);
        const layout=await page.evaluate(()=>{
          const panel=document.querySelector("#premium-search-panel"),clip=panel.querySelector(".premium-mega-clip"),field=panel.querySelector("input"),nav=document.querySelector(".premium-nav");
          const rect=panel.getBoundingClientRect(),n=nav.getBoundingClientRect(),content=panel.querySelector(".premium-search-content").getBoundingClientRect();
          return {bottom:rect.bottom,top:rect.top,viewport:innerHeight,width:rect.width,docWidth:document.documentElement.clientWidth,clip:clip.clientHeight,scroll:clip.scrollHeight,offset:content.left-n.left,outline:getComputedStyle(field).outlineStyle,shadow:getComputedStyle(field).boxShadow,wrapperShadow:getComputedStyle(field.parentElement).boxShadow,locked:getComputedStyle(document.documentElement).overflow};
        });
        assert(Math.abs(layout.bottom-height)<=2,"Search panel does not reach viewport bottom: "+JSON.stringify(layout));
        assert(layout.width>=layout.docWidth-2,"Search panel not full width: "+JSON.stringify(layout));
        assert(Math.abs(layout.offset)<=9,"Search content misaligned: "+JSON.stringify(layout));
        assert.equal(layout.outline,"none");
        assert.equal(layout.shadow,"none");
        assert.equal(layout.wrapperShadow,"none");
        assert.equal(layout.locked,"hidden");
        await page.screenshot({path:path.join(dir,name+"-"+width+"-search.png")});
        const footer=page.locator(".premium-search-foot");
        await footer.scrollIntoViewIfNeeded();
        assert((await footer.boundingBox()).y+(await footer.boundingBox()).height<=height+2,"Search footer not reachable");
        await page.keyboard.press("Escape");
        await page.waitForFunction(()=>document.querySelector(".premium-search-trigger")?.getAttribute("aria-expanded")==="false");
        for(const locator of [page.getByPlaceholder("Tìm tên giống",{exact:true}),page.locator("#tinh-so-luong-cay input").first(),page.locator("#tinh-so-luong-cay select").first()]){
          await locator.scrollIntoViewIfNeeded();await locator.focus();
          const style=await locator.evaluate(el=>({outline:getComputedStyle(el).outlineStyle,shadow:getComputedStyle(el).boxShadow}));
          assert.equal(style.outline,"none","Form outline still present");
          assert.equal(style.shadow,"none","Form shadow still present");
        }
        await page.goto(base+"/cua-hang",{waitUntil:"domcontentloaded",timeout:15000});
        await page.locator(".store-search input:enabled").waitFor({state:"visible"});
        for(const locator of [page.locator(".store-search input"),page.locator(".shop-sort select")]){
          await locator.focus();
          assert.equal(await locator.evaluate(el=>getComputedStyle(el).outlineStyle),"none");
          assert.equal(await locator.evaluate(el=>getComputedStyle(el).boxShadow),"none");
        }
        assert.deepEqual(errors,[]);
        console.log(JSON.stringify({name,width,height,result:"PASS",layout}));
        await page.close();
      }
    }finally{await browser.close();}
  }
}finally{server.kill();await api.close();}
