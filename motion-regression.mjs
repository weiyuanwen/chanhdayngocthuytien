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
const base='http://127.0.0.1:8878';
const suite=process.argv[2]||'chrome';
const configs={chrome:[chromium,{channel:'chrome'}],edge:[chromium,{channel:'msedge'}],firefox:[firefox,{}],webkit:[webkit,{}]};
const [engine,options]=configs[suite];
const report={engine:suite,version:'',cases:[],failures:[],frames:[],accessibility:[],errors:[]};
const assert=(v,m)=>{if(!v)throw Error(m)};
const browser=await engine.launch({...options,headless:true});
report.version=browser.version();
const shots='.qa/motion-'+suite;
await fs.mkdir(shots,{recursive:true});
async function check(name,fn){try{await fn();report.cases.push({name,pass:true});console.log('PASS',suite,name);}catch(e){report.failures.push({name,error:String(e).slice(0,650)});console.log('FAIL',suite,name,String(e).slice(0,300));}}
async function pageFor(config={}){
 const context=await browser.newContext(config);
 // Deterministic interaction tests; third-party playback/maps are verified separately.
 await context.route(/^https:\/\//,route=>route.abort());
 const page=await context.newPage();page.setDefaultTimeout(8500);page.setDefaultNavigationTimeout(12000);
 page.on('pageerror',e=>report.errors.push(e.message));
 return {context,page};
}
async function home(page){await page.goto(base+'/',{waitUntil:'domcontentloaded'});await page.locator('.buy-button').first().waitFor();await page.locator('.buy-button').first().getByText('Đặt mua',{exact:true}).waitFor({timeout:12000}).catch(async()=>{await page.waitForFunction(()=>document.querySelector('.buy-button')?.textContent==='Đặt mua',{timeout:12000})});}
async function ready(page){await page.waitForFunction(()=>document.querySelector('.buy-button')?.textContent==='Đặt mua',null,{timeout:12000});}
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
 await check('desktop menu reversal / continuous content / Escape focus',async()=>{const r=await menuFrames(p,false);report.frames.push({case:'desktop reversal',...r});assert(r.finalExpanded==='true'&&r.finalHeight>100,'menu did not settle open');assert(r.rows.every(x=>x.content>0),'menu content unmounted');const closed=r.rows.filter(x=>x.expanded==='false'&&x.ms>125);assert(closed.some(x=>x.opacity>.02&&x.opacity<.99),'instant close or no intermediate opacity');await shot(p,'desktop-menu');await p.keyboard.press('Escape');await p.waitForTimeout(450);assert(await p.locator('#premium-mega').evaluate(el=>el.inert&&getComputedStyle(el).visibility==='hidden'&&Number(getComputedStyle(el).opacity)<.02),'menu not closed');});
 await check('desktop hover category switch / keyboard',async()=>{await p.keyboard.press('Escape');await p.waitForTimeout(420);await p.locator('.premium-nav-links button').first().click();await p.locator('.premium-nav-links button').nth(1).hover();await p.waitForTimeout(200);assert(await p.locator('.premium-nav-links button').nth(1).getAttribute('aria-expanded')==='true','hover did not switch');await p.keyboard.press('Escape');await p.waitForTimeout(420);});
 await check('desktop native scroll forward / reverse',async()=>{const journey=p.locator('#journey');await journey.scrollIntoViewIfNeeded();const positions=await journey.evaluate(el=>({start:el.getBoundingClientRect().top+scrollY-74,range:el.offsetHeight-el.querySelector('.premium-journey-stage').offsetHeight}));await p.evaluate(y=>scrollTo(0,y),positions.start+positions.range);await p.waitForTimeout(450);assert((await p.locator('.premium-chapters span').innerText()).includes('03'),'end chapter wrong');await p.evaluate(y=>scrollTo(0,y),positions.start);await p.waitForTimeout(450);assert((await p.locator('.premium-chapters span').innerText()).includes('01'),'reverse chapter wrong');await shot(p,'desktop-journey');});
 await check('desktop responsive resize / menu reset',async()=>{await p.evaluate(()=>scrollTo(0,0));await p.locator('.premium-nav-links button').first().click();for(const width of [1280,1024,768,390,1920,1440]){await p.setViewportSize({width,height:850});await p.waitForTimeout(55);assert(await p.evaluate(()=>document.documentElement.scrollWidth<=document.documentElement.clientWidth+1),'overflow '+width);}assert(await p.locator('.premium-nav-links button').first().getAttribute('aria-expanded')==='false','stale desktop state');});
 await check('article navigation / shared menu / return',async()=>{await p.locator('.article-card').first().click();await p.waitForURL('**/bai-viet/**');await p.locator('#article-content').waitFor();assert(await p.locator('.premium-header:visible').count()===1,'missing shared header');await shot(p,'article-desktop');await p.locator('.article-detail-footer a').first().click();await p.waitForURL('**/#journal');await p.locator('#journal:visible').waitFor();assert(await p.locator('#journal:visible').count()===1,'return broken');});
 // WCAG automated checks on the real local UI.
 await check('desktop axe scan',async()=>{await p.goto(base+'/',{waitUntil:'domcontentloaded'});await ready(p);const r=await scanAxe(p);report.accessibility.push({case:'home',violations:r.violations.map(x=>({id:x.id,impact:x.impact,nodes:x.nodes.map(n=>({target:n.target,summary:n.failureSummary})).slice(0,8)}))});});
}finally{await desktop.context.close();}
const mobileDevice=suite==='webkit'?devices['iPhone 15']:devices['Pixel 7'];
const mobile=await pageFor({...mobileDevice,defaultBrowserType:undefined,viewport:{width:390,height:844},hasTouch:true,isMobile:suite!=='firefox'});
const m=mobile.page;
try{
 await check('mobile widths / orientation / image layout',async()=>{await m.goto(base+'/',{waitUntil:'domcontentloaded'});await ready(m);for(const [w,h] of [[320,568],[390,844],[430,932],[768,1024],[844,390],[390,844]]){await m.setViewportSize({width:w,height:h});await m.waitForTimeout(100);const a=await metrics(m);assert(a.scrollWidth<=a.width+1,'overflow '+w+' '+JSON.stringify(a));assert(a.images.every(i=>i.ok),'broken images at '+w);assert(await m.locator('.product-photo img').evaluateAll(images=>images.length===4&&images.every(image=>getComputedStyle(image).objectFit==='contain'&&image.naturalWidth>0)),'product image cropped or missing at '+w);if(w<=520)assert(await m.locator('.product-card').first().evaluate(card=>{const photo=card.querySelector('.product-photo').getBoundingClientRect();const info=card.querySelector('.product-info').getBoundingClientRect();return photo.bottom<=info.top+1&&photo.width>=card.clientWidth-2;}),'mobile product photo not full-width');await shot(m,'mobile-'+w+'x'+h);} });
 await check('mobile menu reversal / nested nav / no background scroll',async()=>{await m.evaluate(()=>scrollTo(0,0));const r=await menuFrames(m,true);report.frames.push({case:'mobile reversal',...r});assert(r.finalExpanded==='true'&&r.finalHeight>80,'mobile menu failed');await m.locator('.premium-mobile-list button').first().tap();await m.waitForTimeout(300);assert(await m.locator('.premium-mobile-list button').first().getAttribute('aria-expanded')==='true','nested group failed');assert(await m.evaluate(()=>getComputedStyle(document.documentElement).overflowY==='hidden'),'scroll lock missing');await shot(m,'mobile-menu');await m.locator('#premium-mobile-group-0 a').nth(1).tap();await m.waitForTimeout(450);assert((await m.evaluate(()=>location.hash))==='#product-ntt-gold','wrong cultivar navigation');assert(await m.locator('.premium-menu-toggle').getAttribute('aria-expanded')==='false','menu still open');});
 await check('search accent / compare / calculator',async()=>{await m.locator('input[type=search]').fill('dai nong');assert(await m.locator('.product-card').count()===1,'search count');await m.locator('input[type=search]').fill('');await m.locator('#products').scrollIntoViewIfNeeded();await shot(m,'mobile-products');await m.locator('.premium-product-tools button').tap();assert(await m.locator('.premium-compare-grid>div').count()===4,'compare');assert((await m.locator('.premium-calc-result strong').innerText()).includes('1.167'),'calculator');});
 await check('video native rail / no automatic replacement / one iframe',async()=>{const rail=m.locator('.technical-rail');await rail.scrollIntoViewIfNeeded();await m.locator('.technical-controls button').last().tap();await m.waitForTimeout(550);assert(await rail.evaluate(e=>e.scrollLeft>20),'rail did not move');await shot(m,'mobile-videos');const card=rail.locator('.technical-card').nth(1);await card.locator('.technical-play').tap();assert(await rail.locator('iframe').count()===1,'iframe count');const params=new URL(await rail.locator('iframe').getAttribute('src')).searchParams;assert(params.get('autoplay')==='1'&&params.get('mute')==='1'&&params.get('playsinline')==='1','one-tap playback configuration missing');await m.waitForTimeout(850);assert(await rail.locator('iframe').count()===1,'playback removed');await rail.locator('.technical-close').tap();assert(await rail.locator('iframe').count()===0,'video not closed');});
 await check('journey native rail / reverse and keyboard',async()=>{const track=m.locator('.premium-journey-media');await track.scrollIntoViewIfNeeded();await m.locator('.premium-chapters button').last().tap();await m.waitForTimeout(600);assert((await m.locator('.premium-chapters span').innerText()).includes('02'),'chapter 2 missing');await track.evaluate(el=>el.scrollTo({left:0,behavior:'instant'}));await m.waitForTimeout(350);assert((await m.locator('.premium-chapters span').innerText()).includes('01'),'chapter 1 missing');await shot(m,'mobile-journey');});
 await check('order dialog native focus, resize, duplicate request, close restore',async()=>{
  await m.locator('.buy-button').first().tap();const dialog=m.locator('dialog[open]');await dialog.waitFor();await m.waitForTimeout(300);assert(await m.evaluate(()=>document.activeElement?.closest('dialog')!==null),'focus outside');await shot(m,'mobile-order');const axe=await scanAxe(m);report.accessibility.push({case:'order',violations:axe.violations.map(x=>({id:x.id,impact:x.impact,nodes:x.nodes.map(n=>({target:n.target,summary:n.failureSummary})).slice(0,8)}))});
  const q=dialog.locator('[name=quantity]');await q.fill('2');assert((await dialog.locator('.premium-order-total strong').innerText()).includes('4.500.000'),'total wrong');
  await m.setViewportSize({width:390,height:450});await m.waitForFunction(()=>document.querySelector('dialog[open]').getBoundingClientRect().height<=visualViewport.height+1,null,{timeout:2500});await m.setViewportSize({width:390,height:844});
  await dialog.locator('[name=customer_name]').fill('QA Motion');await dialog.locator('[name=phone]').fill('0900000000');await dialog.locator('[name=address]').fill('Test only');
  let count=0;
  await m.route('**/api/orders',async route=>{if(route.request().method()!=='POST')return route.continue();count++;await new Promise(r=>setTimeout(r,350));await route.fulfill({status:201,contentType:'application/json',body:'{"status":"pending_confirmation"}',headers:{'Access-Control-Allow-Origin':base}});});
  await dialog.locator('form').evaluate(form=>{form.requestSubmit();form.requestSubmit();form.requestSubmit();});
  await dialog.locator('.success-state').waitFor({timeout:5000});assert(count===1,'duplicate POST: '+count);
  await dialog.getByRole('button',{name:'Hoàn tất'}).tap();await m.waitForTimeout(400);assert(await m.locator('dialog[open]').count()===0,'dialog stayed open');assert(await m.evaluate(()=>document.activeElement?.classList.contains('buy-button')),'focus not restored');
  await m.unroute('**/api/orders');
 });
 if(suite==='chrome'||suite==='edge')await check('emulated touch drag / native horizontal scroll',async()=>{await m.goto(base+'/',{waitUntil:'domcontentloaded'});await ready(m);const rail=m.locator('.technical-rail');await rail.evaluate(el=>el.scrollTo({left:0,behavior:'instant'}));await rail.scrollIntoViewIfNeeded();await m.waitForTimeout(250);const b=await rail.boundingBox();const c=await mobile.context.newCDPSession(m);const x=b.x+b.width*.82,y=Math.max(110,Math.min(620,b.y+80));await c.send('Input.dispatchTouchEvent',{type:'touchStart',touchPoints:[{x,y}]});for(let i=1;i<=12;i++){await c.send('Input.dispatchTouchEvent',{type:'touchMove',touchPoints:[{x:x-i*18,y}]});await m.waitForTimeout(16);}await c.send('Input.dispatchTouchEvent',{type:'touchEnd',touchPoints:[]});await m.waitForTimeout(550);assert(await rail.evaluate(el=>el.scrollLeft>30),'native touch swipe did not advance');await c.detach();});
 await check('mobile reduced-motion / menu & journey',async()=>{await m.goto(base+'/',{waitUntil:'domcontentloaded'});await ready(m);await m.emulateMedia({reducedMotion:'reduce'});await m.locator('.premium-menu-toggle').tap();assert(await m.locator('#premium-mobile-nav').evaluate(el=>parseFloat(getComputedStyle(el).transitionDuration)<0.02),'motion not disabled');await m.locator('.premium-menu-toggle').tap();assert(await m.locator('.premium-journey-stage').evaluate(el=>getComputedStyle(el).position==='static'),'sticky reduced motion');});
}finally{await mobile.context.close();}
const mobileAxe=await pageFor({...mobileDevice,defaultBrowserType:undefined,viewport:{width:390,height:844},hasTouch:true,isMobile:suite!=='firefox'});
try{
 await check('mobile axe scan',async()=>{const page=mobileAxe.page;await page.goto(base+'/',{waitUntil:'domcontentloaded'});await ready(page);const r=await scanAxe(page);report.accessibility.push({case:'mobile',violations:r.violations.map(x=>({id:x.id,impact:x.impact,nodes:x.nodes.map(n=>({target:n.target,summary:n.failureSummary})).slice(0,8)}))});});
}finally{await mobileAxe.context.close();}
if(suite==='chrome'){
 const low=await pageFor({viewport:{width:390,height:844},hasTouch:true,isMobile:true,deviceScaleFactor:2});const lp=low.page;
 try{
  await check('4x CPU / slow network / menu frame sampling',async()=>{const c=await low.context.newCDPSession(lp);await c.send('Emulation.setCPUThrottlingRate',{rate:4});await c.send('Network.enable');await c.send('Network.emulateNetworkConditions',{offline:false,latency:150,downloadThroughput:190000,uploadThroughput:75000});await lp.goto(base+'/',{waitUntil:'domcontentloaded'});await ready(lp);const r=await menuFrames(lp,true);report.frames.push({case:'CPU4x / slow network',...r});assert(r.finalExpanded==='true'&&r.finalHeight>80,'under CPU load not settled');const gaps=r.rows.slice(1).map((x,i)=>x.ms-r.rows[i].ms).sort((a,b)=>a-b);report.lowEnd={frames:r.rows.length,p95FrameGapMs:gaps[Math.floor(gaps.length*.95)],maxFrameGapMs:gaps.at(-1)};await lp.locator('.premium-menu-toggle').click();});
  await check('offline catalog fallback and retry',async()=>{await lp.route('**/api/products',r=>r.abort());await lp.reload({waitUntil:'domcontentloaded'});await lp.getByRole('button',{name:'Thử lại'}).waitFor();assert(await lp.locator('.buy-button').first().textContent()==='Gọi tư vấn','fallback missing');await lp.unroute('**/api/products');await lp.getByRole('button',{name:'Thử lại'}).click();await ready(lp);});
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
await browser.close();
await fs.writeFile(shots+'/report.json',JSON.stringify(report,null,2));
console.log(JSON.stringify({engine:report.engine,version:report.version,passed:report.cases.length,failures:report.failures,errors:report.errors,accessibility:report.accessibility.map(x=>({case:x.case,violations:x.violations.map(y=>({id:y.id,impact:y.impact,nodes:y.nodes.length}))})),lowEnd:report.lowEnd}));
if(report.failures.length||report.errors.length||report.accessibility.some(x=>x.violations.length))process.exitCode=1;
