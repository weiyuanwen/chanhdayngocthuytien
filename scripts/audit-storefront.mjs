import fs from 'node:fs/promises';
import {publicAssetPath,verifyAssetAliases} from './asset-resolver.mjs';
import {createRequire} from 'node:module';
import {dismissNewsletter} from './test-support/newsletter.mjs';
const require=createRequire(new URL('../.qa/package.json',import.meta.url));
const {chromium,firefox,webkit}=require('playwright');
const {AxeBuilder}=require('@axe-core/playwright');
const data=JSON.parse(await fs.readFile('frontend/src/data/migrated-content.json','utf8'));
const legacyArticles=JSON.parse(await fs.readFile('backend/database/data/legacy-articles.json','utf8'));
const inventory=JSON.parse(await fs.readFile('migration-inventory.json','utf8'));
const base=process.env.MIGRATION_BASE||'http://127.0.0.1:8878';
const urls=[...new Set(['/', '/kien-thuc','/khu-vuc', ...data.records.map(r=>'/'+r.slug),...legacyArticles.categories.map(c=>'/danh-muc/'+c.slug),...legacyArticles.articles.map(r=>'/bai-viet/'+r.slug),...Object.keys(inventory.redirects)])];
const report={http:[],assets:[],errors:[],browser:[]};
const assert=(v,m)=>{if(!v)throw Error(m)};
if(!process.argv.includes('--browser-only')){
 let next=0;
 await Promise.all(Array.from({length:6},async()=>{while(next<urls.length){const p=urls[next++];try{const res=await fetch(base+p,{signal:AbortSignal.timeout(18000)});const html=await res.text();const old=[...html.matchAll(/(?:href|src)="https?:\/\/(?:www\.)?chanhdayngocthuytien\.com(?=[/:"?#]|$)[^"]*"/gi)].map(x=>x[0]);assert(res.status===200,'HTTP '+res.status);assert(!old.length,'legacy link '+old.slice(0,2));assert(html.includes('premium-header'),'no shared header');report.http.push({url:p,status:res.status,final:new URL(res.url).pathname});}catch(e){report.errors.push({url:p,error:e.message});}}}));
 const refs=new Set(data.records.flatMap(r=>[r.image,...r.gallery.map(x=>x.url),...r.extraImages,...[...r.html.matchAll(/src="([^"]+)"/g)].map(m=>m[1])]).filter(Boolean));
 await verifyAssetAliases();
 for(const p of refs)try{await fs.access(publicAssetPath(p));report.assets.push(p);}catch(e){report.errors.push({asset:p,error:e.message});}
 console.log('HTTP',report.http.length,'/',urls.length,'assets',report.assets.length,'errors',report.errors.length);
}
const engines={chrome:[chromium,{channel:'chrome'}],edge:[chromium,{channel:'msedge'}],firefox:[firefox,{}],webkit:[webkit,{}]};
const selection=process.argv.includes('--http-only')?[]:process.env.MIGRATION_ENGINE?[process.env.MIGRATION_ENGINE]:Object.keys(engines);
for(const engine of selection){
 const [browserType,opts]=engines[engine];const browser=await browserType.launch(opts);
 try{for(const width of [390,1440]){
  const ctx=await browser.newContext({viewport:{width,height:850},hasTouch:width===390});
  await ctx.route(/^https:\/\//,r=>r.abort());
  await ctx.route(/^https:\/\/www\.google\.com\/maps\/embed/,r=>r.fulfill({status:200,contentType:'text/html',body:'<html lang="vi"><title>Map</title><body>Map fixture</body></html>'}));
  const page=await ctx.newPage();page.setDefaultTimeout(12000);
  page.on('pageerror',e=>report.errors.push({engine,width,error:e.message,stack:e.stack?.slice(0,1500),url:page.url()}));
  const view=async(p)=>{await page.goto(base+p,{waitUntil:'domcontentloaded'});await page.locator('.premium-header:visible').waitFor();await page.locator('main:not(.page-skeleton-main)').first().waitFor();await dismissNewsletter(page);await page.waitForFunction(()=>document.querySelector('main h1'));await page.evaluate(()=>document.fonts.ready);if(await page.locator('.store-purchase,.shop-catalog').count())await page.waitForFunction(()=>[...document.querySelectorAll('.store-purchase,.shop-catalog')].every(el=>el.getAttribute('data-catalog-state')!=='loading'));await page.evaluate(async()=>{const images=[...document.images].filter(i=>{const r=i.getBoundingClientRect();return r.top<innerHeight&&r.bottom>0;});await Promise.race([Promise.all(images.map(i=>i.decode().catch(()=>{}))),new Promise(r=>setTimeout(r,6000))]);});assert(await page.evaluate(()=>document.documentElement.scrollWidth<=document.documentElement.clientWidth+1),'horizontal overflow '+p);assert(await page.locator('a[href*="chanhdayngocthuytien.vn"]').count()===0,'old domain '+p);const broken=await page.evaluate(()=>[...document.images].filter(i=>{const r=i.getBoundingClientRect();return r.top<innerHeight&&r.bottom>0&&i.complete&&!i.naturalWidth;}).map(i=>i.src));assert(!broken.length,'visible image broken '+broken.join(','));};
  for(const p of ['/cua-hang','/san-pham/chanh-day-ntt-one','/san-pham/chanh-day-ntt-gold','/san-pham/chanh-day-dai-nong-1','/san-pham/chanh-day-summit','/kien-thuc',...legacyArticles.categories.map(c=>'/danh-muc/'+c.slug),'/bai-viet/'+legacyArticles.articles[0].slug,'/gioi-thieu','/khu-vuc','/giong-chanh-day-gia-lai','/chinh-sach-doi-tra-hang','/lien-he','/video-ky-thuat']){
   await view(p);
   if(engine==='chrome'&&['/cua-hang','/san-pham/chanh-day-ntt-one','/kien-thuc','/gioi-thieu','/lien-he'].includes(p))await page.screenshot({path:'.qa/migration'+p.replaceAll('/','-')+'-'+width+'.png',timeout:15000});
   if(['/cua-hang','/san-pham/chanh-day-ntt-one','/kien-thuc','/chinh-sach-doi-tra-hang','/lien-he'].includes(p)&&engine==='chrome'){
    const a=await new AxeBuilder({page}).withTags(['wcag2a','wcag2aa','wcag21a','wcag21aa']).analyze();if(a.violations.length)report.errors.push({engine,width,url:p,axe:a.violations.map(v=>({id:v.id,nodes:v.nodes.map(n=>n.target).slice(0,3)}))});
   }
   report.browser.push({engine,width,route:p,pass:true});
  }
  console.log('QA shop controls',engine,width);await view('/cua-hang');
  await page.locator('.shop-toolbar input').fill('dai nong');await page.waitForFunction(()=>document.querySelectorAll('.store-product-card').length===1);await page.locator('.shop-toolbar input').fill('');
  await page.waitForFunction(()=>document.querySelectorAll('.store-product-card').length===4);
  await page.locator('.shop-compare-check input').nth(0).check();await page.locator('.shop-compare-check input').nth(1).check();assert(await page.locator('.shop-comparison-grid>div').count()===2,'compare selection');await page.locator('.shop-comparison-head button').click();
  await page.locator('.shop-sort select').selectOption('asc');await page.waitForFunction(()=>{const p=[...document.querySelectorAll('.store-list-price strong')].map(x=>Number(x.textContent.replace(/[^0-9]/g,'')));return p.every((x,i)=>!i||p[i-1]<=x);});await page.locator('.shop-sort select').selectOption('default');
  console.log('QA shop navigation',engine,width);await page.locator('.store-product-card .store-card-link').first().click();await page.waitForURL('**/san-pham/chanh-day-ntt-one');await page.locator('.store-product-heading').waitFor();await page.waitForFunction(()=>document.querySelector('.store-purchase')?.getAttribute('data-catalog-state')!=='loading');await page.locator('.store-breadcrumb a[href="/cua-hang"]').click();await page.waitForURL('**/cua-hang');await page.locator('.store-products').waitFor();await page.waitForFunction(()=>document.querySelector('.shop-catalog')?.getAttribute('data-catalog-state')!=='loading');
  console.log('QA journal',engine,width);await view('/kien-thuc');await page.getByRole('link',{name:'Trang sau'}).click();assert(await page.locator('.store-pagination [aria-current=page]').innerText()==='2','pagination');assert(new URL(page.url()).searchParams.get('page')==='2','pagination URL');await page.reload({waitUntil:'domcontentloaded'});await page.waitForFunction(()=>document.querySelector('.store-pagination [aria-current=page]')?.textContent==='2');await page.locator('.store-search input').fill('khong-co-bai-viet-xyz');assert(await page.locator('.store-empty').waitFor().then(()=>true),'search empty');
  console.log('QA cart',engine,width);await view('/san-pham/chanh-day-ntt-one');await page.getByRole('button',{name:'Thêm vào giỏ hàng'}).click();await page.getByRole('link',{name:'Giỏ hàng, 1 thùng'}).waitFor();await page.goto(base+'/san-pham/chanh-day-ntt-gold',{waitUntil:'domcontentloaded'});await page.getByRole('button',{name:'Thêm vào giỏ hàng'}).click();await view('/gio-hang');await page.waitForFunction(()=>document.querySelectorAll('.store-cart-line').length===2);await page.locator('.store-cart-line').first().locator('input').fill('2');await page.locator('.store-cart-line').first().locator('input').blur();
  console.log('QA checkout',engine,width);await page.route('**/api/dia-chi**',r=>r.fulfill({status:503,contentType:'application/json',body:'{}'}));await view('/thanh-toan');
  // Deterministic request interception: never create a real order.
  await page.route('**/api/san-pham',r=>r.fulfill({status:200,contentType:'application/json',body:JSON.stringify(data.records.filter(x=>x.kind==='product').map(x=>({slug:x.slug.replace(/^giong-/,''),
    name:x.title,price:x.price,compare_price:x.regularPrice})))}));
  await page.reload({waitUntil:'domcontentloaded'});
  let orderCount=0,requestId;await page.route('**/api/don-hang',async r=>{orderCount++;const p=r.request().postDataJSON();assert(p.items.length===2,'cart payload');assert(p.items[0].quantity===2,'quantity not preserved');assert(typeof p.request_id==='string','request id missing');if(orderCount===1){requestId=p.request_id;return r.fulfill({status:503,contentType:'application/json',body:'{"message":"unavailable"}'});}assert(p.request_id===requestId,'retry changed id');return r.fulfill({status:201,contentType:'application/json',body:'{"order_number":123,"status":"pending_confirmation"}'});});
  await page.locator('input[name=customer_name]').fill('QA Test');await page.locator('input[name=phone]').fill('0900000000');await page.locator('input[name=address]').waitFor();await page.locator('input[name=address]').fill('Test address, Gia Lai');await page.getByRole('button',{name:'Gửi yêu cầu đặt hàng'}).click();await page.locator('.store-checkout [role=alert]').waitFor();assert(await page.evaluate(()=>{const stored=sessionStorage.getItem('ntt-order-attempts-v2');return !!stored&&!stored.includes('QA Test')&&!stored.includes('0900000000')&&!stored.includes('Test address');}),'retry storage privacy');await page.reload({waitUntil:'domcontentloaded'});await page.locator('input[name=customer_name]').fill('QA Test');await page.locator('input[name=phone]').fill('0900000000');await page.locator('input[name=address]').waitFor();await page.locator('input[name=address]').fill('Test address, Gia Lai');await page.getByRole('button',{name:'Gửi yêu cầu đặt hàng'}).click();await page.getByRole('heading',{name:'Đã nhận yêu cầu đặt hàng'}).waitFor();assert(orderCount===2,'order request count');await page.waitForFunction(()=>!document.querySelector('.header-cart-count'));
  console.log('QA consultation',engine,width);await view('/lien-he');let consultCount=0;await page.route('**/api/yeu-cau-tu-van',r=>{consultCount++;return r.fulfill({status:201,contentType:'application/json',body:'{"request_number":123}'});});await page.locator('input[name=customer_name]').fill('QA Test');await page.locator('input[name=phone]').fill('0900000000');await page.locator('textarea[name=message]').fill('Test only');await page.locator('.store-consent input').check();await page.getByRole('button',{name:'Gửi yêu cầu tư vấn'}).click();await page.getByRole('heading',{name:'Đã nhận yêu cầu tư vấn'}).waitFor();assert(consultCount===1,'consultation count');
  await page.goto(base+'/#calculator',{waitUntil:'domcontentloaded'});await dismissNewsletter(page);const planLink=page.getByRole('link',{name:'Gửi kế hoạch để nhận tư vấn'});await planLink.click();await page.waitForURL('**/lien-he?plan=1*');await page.waitForFunction(()=>document.querySelector('textarea[name=message]')?.value.includes('1.167 cây'));assert((await page.locator('textarea[name=message]').inputValue()).includes('5%'),'garden reserve');await page.goto(base+'/lien-he?plan=1&area=-1&unit=ha&row=3&plant=3&reserve=5',{waitUntil:'domcontentloaded'});await page.locator('textarea[name=message]').waitFor();assert(!(await page.locator('textarea[name=message]').inputValue()),'invalid garden plan accepted');
  report.browser.push({engine,width,route:'search, pagination, cart, checkout, consultation and garden plan',pass:true});await ctx.close();console.log('PASS',engine,width);
 }}catch(e){report.errors.push({engine,error:e.message,stack:e.stack?.slice(-1800)});}finally{await browser.close();}
}
await fs.writeFile('.qa/storefront-migration-report'+(process.env.MIGRATION_ENGINE?'-'+process.env.MIGRATION_ENGINE:'')+'.json',JSON.stringify(report,null,2));
console.log(JSON.stringify({http:report.http.length,assets:report.assets.length,browser:report.browser.length,errors:report.errors},null,2));
if(report.errors.length)process.exitCode=1;
