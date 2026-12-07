// Explicit migration only; no requests to WordPress at storefront runtime.
// Run from repo root with node scripts/import-wordpress.mjs.
import fs from 'node:fs/promises';
import path from 'node:path';
import crypto from 'node:crypto';
import {createRequire} from 'node:module';
const req=createRequire(new URL('../frontend/package.json',import.meta.url));
const sharp=req('sharp');
const {chromium}=createRequire(new URL('../.qa/package.json',import.meta.url))('playwright');
const base='https://chanhdayngocthuytien.vn';
const root=path.resolve('frontend');
const dir=path.join(root,'public/images/migrated');
await fs.mkdir(dir,{recursive:true});
await fs.mkdir(path.join(root,'src/data'),{recursive:true});
async function request(url){for(let i=0;i<3;i++){try{let r=await fetch(url,{signal:AbortSignal.timeout(25000)});if(!r.ok)throw Error('HTTP '+r.status);return r;}catch(e){if(i===2)throw e;await new Promise(r=>setTimeout(r,500*(i+1)));}}}
async function collection(endpoint,fields){let out=[],total=0;for(let page=1;;page++){const r=await request(base+endpoint+'?per_page=25&page='+page+(fields?'&_embed=wp:featuredmedia&_fields='+fields:''));const items=await r.json();if(page===1)total=Number(r.headers.get('x-wp-total')||items.length);out.push(...items);if(out.length>=total)break;}if(new Set(out.map(x=>x.id)).size!==total)throw Error('Collection changed during import '+endpoint);return out;}
const fields='id,slug,title,content,excerpt,link,date,modified,categories,featured_media,_links,_embedded';
const [posts,pages,products,categories]=await Promise.all([collection('/wp-json/wp/v2/posts',fields),collection('/wp-json/wp/v2/pages',fields),collection('/wp-json/wc/store/v1/products'),collection('/wp-json/wp/v2/categories')]);
const sitemap={};for(const type of ['post','page','product','category','blocks','local']){const x=await(await request(base+'/'+type+'-sitemap.xml')).text();sitemap[type]=[...x.matchAll(/<loc>(.*?)<\/loc>/g)].map(m=>m[1]);}
const known=new Map(),ids=new Map();
const norm=x=>new URL(x,base).pathname.replace(/\/$/,'')||'/';
for(const p of posts){known.set(norm(p.link),'/bai-viet/'+p.slug);ids.set(String(p.id),'/bai-viet/'+p.slug);}
for(const p of pages){const target=['trang-chu','trang-chu-ntt-v4'].includes(p.slug)?'/':('/'+p.slug);known.set(norm(p.link),target);known.set('/'+p.slug,target);ids.set(String(p.id),target);}
for(const p of products){known.set(norm(p.permalink),'/'+p.slug);ids.set(String(p.id),'/'+p.slug);}
for(const c of categories)known.set('/category/'+c.slug,'/danh-muc/'+c.slug);
known.set('/cach-thu-phan-chanh-day-bang-tay','/bai-viet/cach-thu-phan-chanh-day-bang-tay-thoi-diem-va-cach-lam-dung');
known.set('/nhen-trang-hai-chanh-day','/bai-viet/nhen-trang-hai-chanh-day-trieu-chung-va-cach-phong-tri');
known.set('/giong-chanh-day-ntt-one-giai-phap-nang-cao-hieu-qua-canh-tac-cho-nha-vuon','/giong-chanh-day-ntt-one');
known.set('/ntt-one','/ntt-one-2');
known.set('/','/');known.set('/blocks/header','/');known.set('/blocks/footer','/lien-he');
const b=await chromium.launch({channel:'chrome'});const tab=await b.newPage();
const all=[...posts.map(p=>({kind:'post',id:p.id,slug:p.slug,url:p.link,title:p.title.rendered,summary:p.excerpt?.rendered||'',raw:p.content.rendered,date:p.date,modified:p.modified,categories:p.categories||[],image:p._embedded?.['wp:featuredmedia']?.[0]?.source_url||''})),...pages.map(p=>({kind:'page',id:p.id,slug:p.slug,url:p.link,title:p.title.rendered,summary:p.excerpt?.rendered||'',raw:p.content.rendered,date:p.date,modified:p.modified,categories:[],image:p._embedded?.['wp:featuredmedia']?.[0]?.source_url||''})),...products.map(p=>({kind:'product',id:p.id,slug:p.slug,url:p.permalink,title:p.name,summary:p.short_description,raw:p.description,date:'',modified:'',categories:[],image:p.images[0]?.src||'',gallery:p.images.map(i=>({url:i.src,alt:i.alt||p.name})),sku:p.sku,price:Number(p.prices.price),regularPrice:Number(p.prices.regular_price)}))];
const assets=new Set(),unresolved=new Set(),forms=[],videos=new Map();
const records=[];
for(const row of all){
 const clean=await tab.evaluate(({raw,title,summary})=>{
  const parse=s=>new DOMParser().parseFromString(s,'text/html').body;
  const body=parse(raw);
  // Remove internal editorial comments, not visible article text.
  const walker=body.ownerDocument.createTreeWalker(body,128);
  const comments=[];while(walker.nextNode())comments.push(walker.currentNode);comments.forEach(n=>n.remove());
  const words=body.ownerDocument.createTreeWalker(body,4);
  while(words.nextNode()){const n=words.currentNode;n.nodeValue=n.nodeValue.replace(/(?:www\.)?chanhdayngocthuytien\.com\b/gi,'chanhdayngocthuytien.vn');}
  const extraImages=[];
  // Keep background photos from original landing pages, not theme CSS.
  for(const style of body.querySelectorAll('style'))for(const m of style.textContent.matchAll(/url\(["']?(https?:\/\/[^)'"]+\.(?:jpg|jpeg|png|webp|gif|avif))["']?\)/gi))extraImages.push(m[1]);
  const formCount=body.querySelectorAll('form,.wpcf7').length;
  body.querySelectorAll('script,style,link,meta,svg,object,embed,form,input,button,select,textarea,noscript,.wpcf7,#ez-toc-container,.ez-toc-container,.social-icons').forEach(el=>el.remove());
  const videoItems=[];
  for(const f of body.querySelectorAll('iframe')){const src=f.getAttribute('src')||'';const m=src.match(/youtube(?:-nocookie)?\.com\/embed\/([\w-]{11})/);if(m){videoItems.push({id:m[1],title:f.title||'Video kỹ thuật'});const a=body.ownerDocument.createElement('a');a.href='https://www.youtube.com/watch?v='+m[1];a.textContent='Xem video: '+(f.title||'Hướng dẫn kỹ thuật');f.replaceWith(a);}else f.remove();}
  const allowed=new Set('P H1 H2 H3 H4 H5 H6 UL OL LI STRONG B EM I U S DEL BLOCKQUOTE TABLE THEAD TBODY TFOOT TR TD TH CAPTION FIGURE FIGCAPTION IMG A BR HR DIV SPAN SECTION DL DT DD SUP SUB'.split(' '));
  for(const el of [...body.querySelectorAll('*')]){
   if(!allowed.has(el.tagName)){el.replaceWith(...el.childNodes);continue;}
   const tag=el.tagName;for(const a of [...el.attributes])if(!((tag==='A'&&['href','title'].includes(a.name))||(tag==='IMG'&&['src','alt','width','height'].includes(a.name))||(['TD','TH'].includes(tag)&&['colspan','rowspan','scope'].includes(a.name))||a.name==='id'))el.removeAttribute(a.name);
   if(tag==='H1'){const h=body.ownerDocument.createElement('h2');h.innerHTML=el.innerHTML;el.replaceWith(h);}
   if(tag==='IMG'){el.setAttribute('loading','lazy');el.setAttribute('decoding','async');if(!el.hasAttribute('alt'))el.setAttribute('alt','');}
  }
  let level=1;for(const heading of [...body.querySelectorAll('h2,h3,h4,h5,h6')]){const n=Math.min(Number(heading.tagName.slice(1)),level+1);level=n;if(heading.tagName!=='H'+n){const h=body.ownerDocument.createElement('h'+n);h.innerHTML=heading.innerHTML;if(heading.id)h.id=heading.id;heading.replaceWith(h);}}
  return {title:parse(title).textContent.trim(),summary:parse(summary).textContent.trim().replace(/\s+/g,' '),html:body.innerHTML,images:[...body.querySelectorAll('img')].map(e=>e.getAttribute('src')).filter(Boolean),links:[...body.querySelectorAll('a')].map(e=>e.getAttribute('href')).filter(Boolean),extraImages,formCount,videos:videoItems};
 },row);
 const {raw,...data}=row;
 if(clean.formCount)forms.push(row.slug);
 for(const v of clean.videos)videos.set(v.id,v);
 const images=[...new Set([...clean.images,...clean.extraImages,row.image,...(row.gallery||[]).map(i=>i.url)].filter(Boolean))];
 for(const u of images)assets.add(u);
 records.push({...data,title:clean.title,summary:clean.summary,html:clean.html,extraImages:clean.extraImages,videos:clean.videos,links:clean.links});
}
console.log('Fetched',posts.length,pages.length,products.length,'unique media',assets.size);
const assetMap=new Map(),failed=[];
async function download(url){
 try{let u=new URL(url,base);if(!['chanhdayngocthuytien.vn','www.chanhdayngocthuytien.vn'].includes(u.hostname)||!u.pathname.startsWith('/wp-content/uploads/'))throw Error('not approved source media');u.protocol='https:';const filename=crypto.createHash('sha256').update(u.href).digest('hex').slice(0,20)+'.webp';const dest=path.join(dir,filename);try{await fs.access(dest);}catch{const r=await request(u.href);const bytes=Buffer.from(await r.arrayBuffer());if(bytes.length>30*1024*1024)throw Error('image too large');await sharp(bytes,{limitInputPixels:60000000}).rotate().resize({width:1440,withoutEnlargement:true}).webp({quality:78}).toFile(dest);}assetMap.set(url,'/images/migrated/'+filename);}catch(e){failed.push({url,error:e.message});}
}
const queue=[...assets];let cursor=0;await Promise.all(Array.from({length:6},async()=>{while(cursor<queue.length){let i=cursor++;await download(queue[i]);if(i%40===0)console.log('Media progress',i+1,'/',queue.length);}}));
for(const row of records){
 const rewrites={};
 for(const link of row.links){try{if(link.startsWith('#')){rewrites[link]=link;continue;}const u=new URL(link,row.url);if(['tel:','mailto:'].includes(u.protocol)){rewrites[link]=u.href;continue;}if(!['http:','https:'].includes(u.protocol)){rewrites[link]='';continue;}if(['chanhdayngocthuytien.vn','www.chanhdayngocthuytien.vn'].includes(u.hostname)){const target=ids.get(u.searchParams.get('p')||u.searchParams.get('page_id'))||known.get(norm(u.href))||assetMap.get(link);if(target)rewrites[link]=target+u.hash;else if(u.searchParams.has('s'))rewrites[link]='/kien-thuc?tim='+encodeURIComponent(u.searchParams.get('s'));else{unresolved.add(link);rewrites[link]='';}}else rewrites[link]=u.href;}catch{rewrites[link]='';}}
 row.html=await tab.evaluate(({html,rewrites,media})=>{const d=new DOMParser().parseFromString(html,'text/html');for(const a of d.querySelectorAll('a')){const h=rewrites[a.getAttribute('href')];if(h)a.setAttribute('href',h);else a.replaceWith(...a.childNodes);}for(const img of d.querySelectorAll('img')){const src=media[img.getAttribute('src')];if(src)img.setAttribute('src',src);else{const alt=img.getAttribute('alt');img.replaceWith(d.createTextNode(alt||''));}}return d.body.innerHTML;},{html:row.html,rewrites,media:Object.fromEntries(assetMap)});
 row.image=assetMap.get(row.image)||'';row.gallery=(row.gallery||[]).map(i=>({...i,url:assetMap.get(i.url)||''})).filter(i=>i.url);row.extraImages=row.extraImages.map(i=>assetMap.get(i)).filter(Boolean);delete row.links;
}
await b.close();
const manifest={importedAt:new Date().toISOString(),categories:categories.map(c=>({id:c.id,slug:c.slug,name:c.name,count:c.count})),records,videos:[...videos.values()]};
const legacyArticles={categories:manifest.categories,articles:records.filter(r=>r.kind==='post').map(post=>({
 slug:post.slug,title:post.title,summary:post.summary,image_url:post.image||null,source_url:post.url,
 published_at:post.date,updated_at:post.modified,html:post.html,categories:post.categories,videos:post.videos||[],
}))};
await fs.mkdir(path.resolve('backend/database/data'),{recursive:true});
await fs.writeFile(path.resolve('backend/database/data/legacy-articles.json'),JSON.stringify(legacyArticles));
manifest.categories=[];
manifest.records=records.filter(r=>r.kind!=='post');
await fs.writeFile(path.join(root,'src/data/migrated-content.json'),JSON.stringify(manifest));
await fs.writeFile('migration-inventory.json',JSON.stringify({importedAt:manifest.importedAt,counts:{posts:posts.length,pages:pages.length,products:products.length,media:assetMap.size,failed:failed.length},sitemap,redirects:Object.fromEntries(known),unresolved:[...unresolved],failed,forms,records:records.map(({kind,slug,url,title})=>({kind,slug,url,title}))},null,2));
console.log(JSON.stringify({posts:posts.length,pages:pages.length,products:products.length,media:assetMap.size,failed:failed.length,unresolved:unresolved.size,forms,videos:videos.size}));
