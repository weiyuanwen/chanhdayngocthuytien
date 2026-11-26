#!/usr/bin/env node
import assert from "node:assert/strict";
import {spawn} from "node:child_process";
import {setTimeout as delay} from "node:timers/promises";
import {mkdir} from "node:fs/promises";
import path from "node:path";
import {createRequire} from "node:module";
const requirePlaywright=createRequire(new URL(process.env.CI?"../frontend/package.json":"../.qa/package.json",import.meta.url));
const {chromium,webkit}=requirePlaywright("playwright");
const base="http://127.0.0.1:19883";
const server=spawn(process.platform==="win32"?"node.exe":"node",["node_modules/next/dist/bin/next","start","-H","127.0.0.1","-p","19883"],{cwd:path.resolve(import.meta.dirname,"../frontend"),stdio:"ignore"});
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
        const errors=[];
        page.on("pageerror",e=>errors.push(e.message));
        page.setDefaultTimeout(15000);
        console.log(JSON.stringify({name,width,height,phase:"desktop-start"}));
        await page.goto(base,{waitUntil:"domcontentloaded",timeout:15000});
        // Analytics, images and media need not finish to test a hydrated header.
        await page.locator('.premium-header[data-header-ready="true"]').waitFor({state:"visible"});
        const menu=page.locator("#premium-mega");
        const buttons=page.locator(".premium-nav-links button");
        await buttons.first().hover();
        await page.waitForFunction(()=>document.querySelector("#premium-mega")?.classList.contains("is-expanded"));
        await page.waitForTimeout(450);
        const link=menu.locator("a").first();
        await link.hover();
        assert.equal(await buttons.first().getAttribute("aria-expanded"),"true","Moving into panel should keep it open");
        for(let i=1;i<4;i++){
          await buttons.nth(i).hover();
          await page.waitForFunction(i=>document.querySelectorAll(".premium-nav-links button")[i]?.getAttribute("aria-expanded")==="true",i);
        }
        await page.waitForTimeout(450);
        await page.mouse.move(5,height-5);
        await page.waitForFunction(()=>!document.querySelector("#premium-mega")?.classList.contains("is-expanded"));
        await page.waitForTimeout(450);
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
        for(const locator of [page.getByPlaceholder("Tìm tên giống",{exact:true}),page.locator("#calculator input").first(),page.locator("#calculator select").first()]){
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
}finally{server.kill();}
