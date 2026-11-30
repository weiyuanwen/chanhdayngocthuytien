import {chromium,firefox,webkit,devices} from './.qa/node_modules/playwright/index.mjs';
import fs from 'node:fs/promises';
import {createRequire} from 'node:module';
const require=createRequire(new URL('./.qa/package.json', import.meta.url));
const {AxeBuilder}=require('@axe-core/playwright');
const axeCore=require('axe-core');
const axeTags=['wcag2a','wcag2aa','wcag21a','wcag21aa'];
async function scanAxe(page){
  // WebKit on Windows sometimes closes the new helper page created by AxeBuilder.
  // These scans have no player/map iframe; use the same axe engine in the page.
  if(suite==='webkit'){
    await page.addScriptTag({content:axeCore.source});
    return page.evaluate(tags=>window.axe.run(document,{runOnly:{type:'tag',values:tags}}),axeTags);
  }
  return new AxeBuilder({page}).withTags(axeTags).analyze();
}
const base=process.env.MIGRATION_BASE||'http://127.0.0.1:8878';
const suite=process.argv[2]||'chrome';
const configs={chrome:[chromium,{channel:'chrome'}],edge:[chromium,{channel:'msedge'}],firefox:[firefox,{}],webkit:[webkit,{}]};
const [engine,options]=configs[suite];
const report={engine:suite,version:'',cases:[],failures:[],frames:[],accessibility:[],errors:[]};
const assert=(v,m)=>{if(!v)throw Error(m)};
const browser=await engine.launch({...options,headless:true});
report.version=browser.version();
const shots='.qa/motion-'+suite;
await fs.mkdir(shots,{recursive:true});
let activeCase='setup';
async function check(name,fn){if(process.env.QA_CASE&&!name.includes(process.env.QA_CASE))return;activeCase=name;try{await fn();report.cases.push({name,pass:true});console.log('PASS',suite,name);}catch(e){report.failures.push({name,error:String(e).slice(0,650)});console.log('FAIL',suite,name,String(e).slice(0,300));}}
async function pageFor(config={}){
 const context=await browser.newContext(config);
 // Deterministic interaction tests; third-party playback/maps are verified separately.
 await context.route(/^https:\/\//,route=>route.abort());
 await context.route(/^https:\/\/www\.google\.com\/maps\/embed\?/,route=>route.fulfill({status:200,contentType:'text/html',body:'<!doctype html><html lang="vi"><title>Map fixture</title><body>Map fixture</body></html>'}));
 await context.route(/^https:\/\/www\.youtube-nocookie\.com\/embed\//,route=>route.fulfill({status:200,contentType:'text/html',body:'<!doctype html><html lang="vi"><title>Video fixture</title><body>Video fixture</body></html>'}));
 const page=await context.newPage();page.setDefaultTimeout(8500);page.setDefaultNavigationTimeout(12000);
 page.on('pageerror',e=>report.errors.push({case:activeCase,message:e.message,url:page.url(),stack:e.stack?.slice(0,1000)}));
 return {context,page};
}
async function home(page){await page.goto(base+'/',{waitUntil:'domcontentloaded'});await ready(page);}
async function ready(page){await page.waitForFunction(()=>document.querySelector('.buy-button')?.textContent==='Đặt hàng'&&performance.getEntriesByType('resource').some(r=>r.name.endsWith('/api/products')&&r.responseEnd>0),null,{timeout:12000});}
async function shot(page,name){await page.screenshot({path:shots+'/'+name+'.png',animations:'allow',timeout:10000});}
async function metrics(page){return page.evaluate(async()=>{await Promise.race([Promise.all([...document.images].map(i=>{i.loading='eager';return i.decode().catch(()=>{})})),new Promise(r=>setTimeout(r,5000))]);return {width:document.documentElement.clientWidth,scrollWidth:document.documentElement.scrollWidth,images:[...document.images].map(i=>({src:i.getAttribute('src'),ok:i.naturalWidth>0})),iframeCount:document.querySelectorAll('iframe').length}})}
async function menuFrames(page,mobile){
 return page.evaluate(async(mobile)=>{
   const b=document.querySelector(mobile?'.premium-menu-toggle':'.premium-nav-links button');
   const panel=document.querySelector(mobile?'#premium-mobile-nav':'#premium-mega');
   const start=performance.now(),rows=[];
   b.click();
   let closed=false,reopened=false;
   let closeAt=0;await new Promise(resolve=>{function frame(t){const ms=t-start;if(ms>125&&!closed){b.click();closed=true;closeAt=ms;}if(closed&&ms>closeAt+125&&!reopened){b.click();reopened=true;}
     rows.push({ms:Math.round(ms),height:Math.round(panel.getBoundingClientRect().height*10)/10,clip:getComputedStyle(panel).clipPath,opacity:Number(getComputedStyle(panel).opacity),expanded:b.getAttribute('aria-expanded'),content:panel.querySelector('.premium-mega-clip')?.children.length});
     if(!reopened||ms<closeAt+650)requestAnimationFrame(frame);else resolve();
   }requestAnimationFrame(frame);});
   return {rows,finalExpanded:b.getAttribute('aria-expanded'),finalHeight:panel.getBoundingClientRect().height,contents:panel.querySelector('.premium-mega-clip')?.children.length};
 },mobile);
}
const desktop=await pageFor({viewport:{width:1440,height:900},deviceScaleFactor:1});
const p=desktop.page;
try{
 await check('desktop load / images / no preloaded video iframe',async()=>{await p.goto(base+'/',{waitUntil:'domcontentloaded'});await ready(p);const m=await metrics(p);assert(m.scrollWidth<=m.width+1,'horizontal overflow');assert(m.images.every(i=>i.ok),'broken images: '+JSON.stringify(m.images.filter(i=>!i.ok)));assert(m.iframeCount===0,'iframe loaded before request');await shot(p,'desktop');});
 await check('desktop menu reversal / continuous content / Escape focus',async()=>{const r=await menuFrames(p,false);report.frames.push({case:'desktop reversal',...r});assert(r.finalExpanded==='true'&&r.finalHeight>100,'menu did not settle open');assert(r.rows.every(x=>x.content>0),'menu content unmounted');const closed=r.rows.filter(x=>x.expanded==='false'&&x.ms>125);assert(closed.some(x=>x.height>2&&x.height<r.finalHeight-2),'instant close or no intermediate opacity');await shot(p,'desktop-menu');await p.keyboard.press('Escape');await p.waitForTimeout(450);assert(await p.locator('#premium-mega').evaluate(el=>el.inert&&getComputedStyle(el).visibility==='hidden'&&el.getBoundingClientRect().height<2),'menu not closed');});
 await check('desktop hover category switch / keyboard',async()=>{await p.keyboard.press('Escape');await p.waitForTimeout(420);await p.locator('.premium-nav-links button').first().click();await p.locator('.premium-nav-links button').nth(1).hover();await p.waitForTimeout(200);assert(await p.locator('.premium-nav-links button').nth(1).getAttribute('aria-expanded')==='true','hover did not switch');await p.keyboard.press('Escape');await p.waitForTimeout(420);});
 await check('desktop journey video lazy load / offscreen pause',async()=>{const journey=p.locator('#journey'),video=journey.locator('video');await journey.scrollIntoViewIfNeeded();await p.waitForFunction(()=>document.querySelector('#journey video')?.getAttribute('src')==='/videos/tu-vuon-uom.mp4');await shot(p,'desktop-journey');await p.evaluate(()=>scrollTo(0,0));await p.waitForFunction(()=>document.querySelector('#journey video')?.paused===true);});
 await check('desktop responsive resize / menu reset',async()=>{await p.evaluate(()=>scrollTo(0,0));await p.locator('.premium-nav-links button').first().click();for(const width of [1280,1024,768,390,1920,1440]){await p.setViewportSize({width,height:850});await p.waitForTimeout(55);assert(await p.evaluate(()=>document.documentElement.scrollWidth<=document.documentElement.clientWidth+1),'overflow '+width);}assert(await p.locator('.premium-nav-links button').first().getAttribute('aria-expanded')==='false','stale desktop state');});
 await check('article navigation / shared menu / return',async()=>{await p.locator('.article-card').first().click();await p.waitForURL('**/bai-viet/**');await p.locator('#article-content').waitFor();assert(await p.locator('.premium-header:visible').count()===1,'missing shared header');await shot(p,'article-desktop');await p.locator('.store-breadcrumb a[href="/kien-thuc"]').click();await p.waitForURL('**/kien-thuc');await p.getByRole('searchbox',{name:'Tìm bài viết',exact:true}).waitFor();await p.goto(base+'/',{waitUntil:'domcontentloaded'});await ready(p);});
 // WCAG automated checks on the real local UI.
 await check('desktop axe scan',async()=>{await p.goto(base+'/',{waitUntil:'domcontentloaded'});await ready(p);const r=await scanAxe(p);report.accessibility.push({case:'home',violations:r.violations.map(x=>({id:x.id,impact:x.impact,nodes:x.nodes.map(n=>({target:n.target,summary:n.failureSummary})).slice(0,8)}))});});
}finally{await desktop.context.close();}
const mobileDevice=suite==='webkit'?devices['iPhone 15']:devices['Pixel 7'];
const mobile=await pageFor({...mobileDevice,defaultBrowserType:undefined,viewport:{width:390,height:844},hasTouch:true,isMobile:suite!=='firefox'});
const m=mobile.page;
try{
 await check('mobile widths / orientation / image layout',async()=>{await m.goto(base+'/',{waitUntil:'domcontentloaded'});await ready(m);for(const [w,h] of [[320,568],[390,844],[430,932],[768,1024],[844,390],[390,844]]){await m.setViewportSize({width:w,height:h});await m.waitForTimeout(100);const a=await metrics(m);assert(a.scrollWidth<=a.width+1,'overflow '+w+' '+JSON.stringify(a));assert(a.images.every(i=>i.ok),'broken images at '+w);assert(await m.locator('.product-photo img').evaluateAll(images=>images.length===4&&images.every(image=>getComputedStyle(image).objectFit==='contain'&&image.naturalWidth>0)),'product image cropped or missing at '+w);if(w<=520)assert(await m.locator('.product-card').first().evaluate(card=>{const photo=card.querySelector('.product-photo').getBoundingClientRect();const info=card.querySelector('.product-info').getBoundingClientRect();return photo.bottom<=info.top+1&&photo.width>=card.clientWidth-2;}),'mobile product photo not full-width');await shot(m,'mobile-'+w+'x'+h);} });
 await check('mobile menu reversal / nested nav / no background scroll',async()=>{await m.evaluate(()=>scrollTo(0,0));const r=await menuFrames(m,true);report.frames.push({case:'mobile reversal',...r});assert(r.finalExpanded==='true'&&r.finalHeight>80,'mobile menu failed');await m.locator('.premium-mobile-list button').first().tap();await m.waitForTimeout(300);assert(await m.locator('.premium-mobile-list button').first().getAttribute('aria-expanded')==='true','nested group failed');assert(await m.evaluate(()=>getComputedStyle(document.documentElement).overflowY==='hidden'),'scroll lock missing');await shot(m,'mobile-menu');await m.locator('#premium-mobile-group-0 a').nth(1).tap();await m.waitForURL('**/giong-chanh-day-ntt-gold');await m.locator('.store-product-heading').waitFor();assert(await m.locator('.premium-menu-toggle:visible').getAttribute('aria-expanded')==='false','menu still open');await m.goto(base+'/',{waitUntil:'domcontentloaded'});await ready(m);});
 await check('search accent / compare / calculator',async()=>{await m.locator('.premium-product-tools [role=searchbox]').fill('dai nong');assert(await m.locator('.product-card').count()===1,'search count');await m.locator('.premium-product-tools [role=searchbox]').fill('');await m.locator('#products').scrollIntoViewIfNeeded();await shot(m,'mobile-products');await m.locator('.premium-product-tools > button').tap();await m.waitForFunction(()=>document.querySelectorAll('.premium-compare-grid>div').length===4,null,{timeout:4000});assert(await m.locator('.premium-compare-grid>div').count()===4,'compare');assert((await m.locator('.premium-calc-result strong').innerText()).includes('1.167'),'calculator');});
 await check('video native rail / no automatic replacement / one iframe',async()=>{const rail=m.locator('.technical-rail');await rail.scrollIntoViewIfNeeded();await m.locator('.technical-controls button').last().tap();await m.waitForTimeout(550);assert(await rail.evaluate(e=>e.scrollLeft>20),'rail did not move');await shot(m,'mobile-videos');const card=rail.locator('.technical-card').nth(1);await card.locator('.technical-play').tap();assert(await rail.locator('iframe').count()===1,'iframe count');const params=new URL(await rail.locator('iframe').getAttribute('src')).searchParams;assert(params.get('autoplay')==='1'&&params.get('mute')==='1'&&params.get('playsinline')==='1','one-tap playback configuration missing');await m.waitForTimeout(850);assert(await rail.locator('iframe').count()===1,'playback removed');await rail.locator('.technical-close').tap();assert(await rail.locator('iframe').count()===0,'video not closed');});
 await check('journey video responsive / pause outside viewport',async()=>{const journey=m.locator('#journey');await journey.scrollIntoViewIfNeeded();await m.waitForFunction(()=>document.querySelector('#journey video')?.getAttribute('src')==='/videos/tu-vuon-uom.mp4');await shot(m,'mobile-journey');await m.evaluate(()=>scrollTo(0,0));await m.waitForFunction(()=>document.querySelector('#journey video')?.paused===true);});
 await check('order dialog native focus, resize, duplicate request, close restore',async()=>{
  await m.locator('.buy-button').first().tap();const dialog=m.locator('dialog[open]');await dialog.waitFor();await m.waitForTimeout(300);assert(await m.evaluate(()=>document.activeElement?.closest('dialog')!==null),'focus outside');await shot(m,'mobile-order');const axe=await scanAxe(m);report.accessibility.push({case:'order',violations:axe.violations.map(x=>({id:x.id,impact:x.impact,nodes:x.nodes.map(n=>({target:n.target,summary:n.failureSummary})).slice(0,8)}))});
  const q=dialog.locator('[name=quantity]');await q.fill('2');assert((await dialog.locator('.premium-order-total strong').innerText()).includes('4.500.000'),'total wrong');
  await m.setViewportSize({width:390,height:450});await m.waitForFunction(()=>document.querySelector('dialog[open]').getBoundingClientRect().height<=visualViewport.height+1,null,{timeout:2500});await m.setViewportSize({width:390,height:844});
  await dialog.locator('[name=customer_name]').fill('QA Motion');await dialog.locator('[name=phone]').fill('0900000000');await dialog.locator('[name=address]').fill('Test only');
  let count=0;
  await m.route('**/api/orders',async route=>{if(route.request().method()!=='POST')return route.continue();count++;await new Promise(r=>setTimeout(r,350));await route.fulfill({status:201,contentType:'application/json',body:'{"order_number":123,"status":"pending_confirmation"}',headers:{'Access-Control-Allow-Origin':base}});});
  await dialog.locator('form').evaluate(form=>{form.requestSubmit();form.requestSubmit();form.requestSubmit();});
  await dialog.locator('.success-state').waitFor({timeout:5000});assert(count===1,'duplicate POST: '+count);
  await dialog.getByRole('button',{name:'Hoàn tất'}).tap();await m.waitForTimeout(400);assert(await m.locator('dialog[open]').count()===0,'dialog stayed open');assert(await m.evaluate(()=>document.activeElement?.classList.contains('buy-button')),'focus not restored');
  await m.unroute('**/api/orders');
 });
 if(suite==='chrome'||suite==='edge')await check('emulated touch drag / native horizontal scroll',async()=>{await m.goto(base+'/',{waitUntil:'domcontentloaded'});await ready(m);const rail=m.locator('.technical-rail');await rail.evaluate(el=>el.scrollTo({left:0,behavior:'instant'}));await rail.scrollIntoViewIfNeeded();await m.waitForTimeout(250);const b=await rail.boundingBox();const c=await mobile.context.newCDPSession(m);const x=b.x+b.width*.82,y=Math.max(110,Math.min(620,b.y+80));await c.send('Input.dispatchTouchEvent',{type:'touchStart',touchPoints:[{x,y}]});for(let i=1;i<=12;i++){await c.send('Input.dispatchTouchEvent',{type:'touchMove',touchPoints:[{x:x-i*18,y}]});await m.waitForTimeout(16);}await c.send('Input.dispatchTouchEvent',{type:'touchEnd',touchPoints:[]});await m.waitForTimeout(550);assert(await rail.evaluate(el=>el.scrollLeft>30),'native touch swipe did not advance');await c.detach();});
 await check('mobile reduced-motion / menu & journey',async()=>{await m.goto(base+'/',{waitUntil:'domcontentloaded'});await ready(m);await m.emulateMedia({reducedMotion:'reduce'});await m.locator('.premium-menu-toggle').tap();assert(await m.locator('#premium-mobile-nav').evaluate(el=>parseFloat(getComputedStyle(el).transitionDuration)<0.02),'motion not disabled');await m.locator('.premium-menu-toggle').tap();await m.waitForFunction(()=>[...document.querySelectorAll('.hero-background-video')].every(v=>!v.getAttribute('src')&&v.paused));});
}finally{await mobile.context.close();}
const mobileAxe=await pageFor({...mobileDevice,defaultBrowserType:undefined,viewport:{width:390,height:844},hasTouch:true,isMobile:suite!=='firefox'});
try{
 await check('mobile axe scan',async()=>{const page=mobileAxe.page;await page.goto(base+'/',{waitUntil:'domcontentloaded'});await ready(page);const r=await scanAxe(page);report.accessibility.push({case:'mobile',violations:r.violations.map(x=>({id:x.id,impact:x.impact,nodes:x.nodes.map(n=>({target:n.target,summary:n.failureSummary})).slice(0,8)}))});});
}finally{await mobileAxe.context.close();}
if(suite==='chrome'){
 const low=await pageFor({viewport:{width:390,height:844},hasTouch:true,isMobile:true,deviceScaleFactor:2});const lp=low.page;
 try{
  await check('4x CPU / slow network / menu frame sampling',async()=>{const c=await low.context.newCDPSession(lp);await c.send('Emulation.setCPUThrottlingRate',{rate:4});await c.send('Network.enable');await c.send('Network.emulateNetworkConditions',{offline:false,latency:150,downloadThroughput:190000,uploadThroughput:75000});await lp.goto(base+'/',{waitUntil:'domcontentloaded'});await ready(lp);const r=await menuFrames(lp,true);report.frames.push({case:'CPU4x / slow network',...r});assert(r.finalExpanded==='true'&&r.finalHeight>80,'under CPU load not settled');const gaps=r.rows.slice(1).map((x,i)=>x.ms-r.rows[i].ms).sort((a,b)=>a-b);report.lowEnd={frames:r.rows.length,p95FrameGapMs:gaps[Math.floor(gaps.length*.95)],maxFrameGapMs:gaps.at(-1)};await lp.locator('.premium-menu-toggle').click();});
  await check('offline catalog fallback and reload recovery',async()=>{
   // This case checks offline degradation, not CPU throttling. Restore the
   // previous 4x/slow-network fixture so it cannot race React hydration.
   const c=await low.context.newCDPSession(lp);
   await c.send('Emulation.setCPUThrottlingRate',{rate:1});
   await c.send('Network.emulateNetworkConditions',{offline:false,latency:0,downloadThroughput:-1,uploadThroughput:-1});
   await c.detach();
   await lp.route('**/api/products',r=>r.abort());
   await lp.reload({waitUntil:'domcontentloaded'});
   // The homepage may keep fetching background media, so networkidle is not
   // a reliable hydration signal. Wait for React to own the button itself.
   await lp.waitForFunction(()=>{
    const button=document.querySelector('.buy-button');
    return !!button&&Object.keys(button).some(k=>k.startsWith('__reactFiber$'));
   },null,{timeout:12000});
   await lp.locator('.buy-button').first().click();
   await lp.locator('dialog[open]').waitFor();
   await lp.locator('dialog .modal-close').click();
   await lp.unroute('**/api/products');
   await lp.reload({waitUntil:'domcontentloaded'});
   await ready(lp);
  });
 }finally{await low.context.close();}
}
// Regression: a hard reload of the homepage starts at the hero, without
// disabling deliberate scrolling, deep links or browser history navigation.
for(const width of [1440,390]){
 await check('home reload scroll / anchors / history '+width,async()=>{
  const {context,page}=await pageFor({viewport:{width,height:850}});
  try{
   const url=base+'/';
   const pos=()=>page.evaluate(()=>({y:scrollY,hash:location.hash,restore:history.scrollRestoration}));
   await page.goto(url,{waitUntil:'load'});
   assert((await pos()).y<2,'fresh homepage not at top');
   await page.evaluate(()=>scrollTo(0,document.documentElement.scrollHeight));
   await page.waitForTimeout(150);
   await page.reload({waitUntil:'load'});
   await page.waitForTimeout(1300);
   assert((await pos()).y<2,'footer position restored on reload');
   await page.goto(url+'#contact',{waitUntil:'load'});
   await page.waitForTimeout(300);
   assert((await pos()).y>100,'deep link did not scroll');
   await page.reload({waitUntil:'load'});
   await page.waitForTimeout(1300);
   const current=await pos();
   assert(current.y<2&&!current.hash&&current.restore==='auto','stale anchor restored on reload');
   await page.reload({waitUntil:'load'});
   await page.keyboard.press('PageDown');
   await page.waitForTimeout(350);
   assert((await pos()).y>50,'user scrolling blocked during startup');
   await page.goto(url+'#products');
   await page.waitForTimeout(200);
   assert((await pos()).y>50,'product anchor broken');
   await page.goto(url+'#contact');
   await page.waitForTimeout(200);
   await page.goBack();await page.waitForTimeout(300);
   const back=await pos();
   assert(back.hash==='#products'&&back.y>50,'back navigation broken');
   await page.goForward();await page.waitForTimeout(300);
   const forward=await pos();
   assert(forward.hash==='#contact'&&forward.y>100,'forward navigation broken');
  }finally{await context.close();}
 });
}
// Contact and location UX: auto lazy maps; direct mobile actions; accessible disclosure.
for(const width of [1440,390]){
 await check('contact hub and automatic map '+width,async()=>{
  const {context,page}=await pageFor({viewport:{width,height:850},hasTouch:width<768});
  try {
   let mapRequests=0;
   await context.route('https://www.google.com/maps/embed?**',route=>{mapRequests++;return route.fulfill({status:200,contentType:'text/html',body:'<!doctype html><html lang="vi"><title>Map fixture</title><body>Map fixture</body></html>'});});
   await page.goto(base+'/',{waitUntil:'domcontentloaded'});await ready(page);
   const hub=page.locator('.contact-hub'),trigger=hub.locator('.contact-hub-trigger'),panel=hub.locator('.contact-hub-panel');
   assert(await page.locator('.nursery-location-map iframe').count()===0&&mapRequests===0,'map eager loaded');
   assert(await hub.isVisible(),'contact hidden');
   assert(await panel.evaluate(e=>e.inert),'closed panel focusable');
   if(width<768){
    assert(await hub.locator('.contact-hub-phone').isVisible()&&await hub.locator('.contact-hub-zalo').isVisible(),'mobile direct action missing');
    assert(await hub.locator('.contact-hub-phone').getAttribute('href')==='tel:0987358181','wrong phone');
    assert(await hub.locator('.contact-hub-zalo').getAttribute('href')==='https://zalo.me/0987358181','wrong Zalo');
    await page.locator('.premium-product-tools [role=searchbox]').focus();
    assert(await hub.evaluate(e=>getComputedStyle(e).visibility)==='hidden','dock covers editing');
    await page.locator('.premium-product-tools [role=searchbox]').blur();
   }
   await trigger.click();await page.waitForFunction(()=>document.querySelector('.contact-hub-panel')?.classList.contains('is-open'));
   assert(await panel.evaluate(e=>!e.inert),'open panel inert');
   await page.waitForTimeout(300);
   assert(await panel.locator('a:visible').count()===(width<768?3:5),'wrong channels');
   assert(await panel.evaluate(e=>{const b=e.getBoundingClientRect();return b.left>=0&&b.right<=innerWidth+1&&b.top>=0&&b.bottom<=innerHeight+1;}),'panel outside viewport');
   await shot(page,'contact-panel-'+width);
   await page.keyboard.press('Escape');
   assert(await trigger.getAttribute('aria-expanded')==='false','escape did not close');
   assert(await trigger.evaluate(e=>e===document.activeElement),'focus not restored');
   await trigger.click();await trigger.click();await trigger.click();
   assert(await trigger.getAttribute('aria-expanded')==='true','rapid reversal failed');
   await panel.locator('.contact-hub-close').click();
   assert(await panel.evaluate(e=>e.inert),'closed panel active');
   await page.locator('.nursery-location-map').scrollIntoViewIfNeeded();
   await page.locator('.nursery-location-map iframe.is-loaded').waitFor();
   assert(mapRequests===1,'unexpected map request count '+mapRequests);
   assert(await page.locator('.nursery-directions').getAttribute('href').then(x=>x.includes('/maps/dir/')),'directions missing');
   assert(await page.evaluate(()=>document.documentElement.scrollWidth<=document.documentElement.clientWidth+1),'overflow');
   await shot(page,'map-auto-'+width);
  }finally{await context.close();}
 });
}
// Fullscreen menu coverage: portrait, tablet, and constrained landscape.
await check('fullscreen menu geometry / focus / landscape / resize',async()=>{
 const {context,page}=await pageFor({viewport:{width:390,height:844},hasTouch:true});
 try{
  await page.goto(base+'/',{waitUntil:'domcontentloaded'});await ready(page);
  const toggle=page.locator('.premium-menu-toggle'),panel=page.locator('#premium-mobile-nav'),list=page.locator('.premium-mobile-list');
  for(const [width,height] of [[320,568],[390,844],[768,1024],[844,390],[1194,834]]){
   await page.setViewportSize({width,height});
   await toggle.click();await page.waitForTimeout(460);
   const geometry=await panel.evaluate(el=>{const b=el.getBoundingClientRect();const h=el.closest('header').getBoundingClientRect();return {bottom:b.bottom,top:b.top,headerBottom:h.bottom,left:b.left,right:b.right,viewport:innerHeight,width:document.documentElement.clientWidth,clip:getComputedStyle(el).clipPath,background:!!document.querySelector('#home')?.closest('[inert]')};});
   assert(Math.abs(geometry.bottom-height)<=1&&Math.abs(geometry.top-geometry.headerBottom)<=2,'menu not full viewport '+JSON.stringify(geometry));
   assert(geometry.background,'background not inert');
   assert(geometry.clip==='inset(0px)','menu not fully revealed');
   await page.locator('.menu-discovery-tools>a').last().focus();await page.keyboard.press('Tab');
   assert(await page.evaluate(()=>document.activeElement?.classList.contains('premium-brand')),'focus escaped menu');
   const group=page.locator('.premium-mobile-list button').first();if(await group.getAttribute('aria-expanded')!=='true')await group.click();await page.waitForTimeout(300);
   if(height<500){
    assert(await list.evaluate(el=>el.scrollHeight>el.clientHeight),'landscape menu does not scroll');
    await list.evaluate(el=>el.scrollTop=el.scrollHeight);assert(await list.evaluate(el=>el.scrollTop>0),'landscape scroll blocked');
   }
   await shot(page,'fullscreen-'+width+'x'+height);
   await page.keyboard.press('Escape');await page.waitForTimeout(450);
   assert(await toggle.getAttribute('aria-expanded')==='false','escape failed');
   assert(await page.evaluate(()=>!document.querySelector('#home')?.closest('[inert]')&&document.activeElement?.classList.contains('premium-menu-toggle')),'background or focus not restored');
  }
  await page.setViewportSize({width:768,height:1024});await toggle.click();await page.setViewportSize({width:1440,height:900});await page.waitForTimeout(450);
  assert(await page.evaluate(()=>!document.querySelector('#home')?.closest('[inert]')&&!document.querySelector('.premium-header').classList.contains('is-mobile-open')),'resize left menu locked');
 }finally{await context.close();}
});
// Discovery content uses existing navigation and one direct consultation action.
await check('menu discovery imagery / links / responsive layout',async()=>{
 const {context,page}=await pageFor({viewport:{width:820,height:1180},hasTouch:true});
 try{
  await page.goto(base+'/',{waitUntil:'load'});
  await page.waitForFunction(()=>getComputedStyle(document.querySelector('.premium-header')).position==='sticky');
  const visibleHeader=page.locator('.premium-header:visible');const toggle=visibleHeader.locator('.premium-menu-toggle'),feature=visibleHeader.locator('.menu-discovery-feature'),tools=visibleHeader.locator('.menu-discovery-tools>a');
  assert(await feature.locator('img').count()===0,'menu photo mounted before first open');
  for(const [width,height] of [[820,1180],[390,844],[320,568],[844,390]]){
   await page.setViewportSize({width,height});await toggle.click();await page.waitForTimeout(450);
   await feature.scrollIntoViewIfNeeded();
   await page.waitForFunction(()=>document.querySelector('.menu-discovery-photo img')?.naturalWidth>0,null,{timeout:8000});
   assert(await feature.locator('img').evaluate(img=>img.naturalWidth>0),'discovery photo missing');
   assert(await tools.count()===2,'missing shortcuts');
   assert(await tools.last().getAttribute('href')==='tel:0987358181','consultation phone mismatch');
   assert(await page.locator('.menu-discovery').evaluate(el=>el.scrollWidth<=el.clientWidth+1),'discovery overflow');
   await shot(page,'menu-discovery-'+width+'x'+height);
   if(width===390){const result=await scanAxe(page);report.accessibility.push({case:'menu discovery open',violations:result.violations});}
   await toggle.click();await page.waitForTimeout(440);
  }
  await page.setViewportSize({width:390,height:844});await toggle.click();await feature.click();
  await page.waitForURL('**/cua-hang');await page.locator('.store-products:visible').waitFor();assert(await page.locator('.store-product-card:visible').count()===4,'product listing missing');assert(await visibleHeader.count()===1,'multiple visible headers after route navigation');
  await toggle.click();await tools.first().click();
  await page.waitForFunction(()=>location.pathname==='/'&&location.hash==='#calculator'&&[...document.querySelectorAll('.premium-header')].filter(el=>el.getClientRects().length).every(el=>!el.classList.contains('is-mobile-open')));
  await page.locator('#calculator:visible').waitFor();assert(await visibleHeader.count()===1,'multiple visible headers after home navigation');assert(await page.locator('#calculator:visible').evaluate(el=>Math.abs(el.getBoundingClientRect().top)<150),'calculator link did not scroll');
 }finally{await context.close();}
});
await browser.close();
await fs.writeFile(shots+'/report.json',JSON.stringify(report,null,2));
console.log(JSON.stringify({engine:report.engine,version:report.version,passed:report.cases.length,failures:report.failures,errors:report.errors,accessibility:report.accessibility.map(x=>({case:x.case,violations:x.violations.map(y=>({id:y.id,impact:y.impact,nodes:y.nodes.length}))})),lowEnd:report.lowEnd}));
if(report.failures.length||report.errors.length||report.accessibility.some(x=>x.violations.length))process.exitCode=1;
