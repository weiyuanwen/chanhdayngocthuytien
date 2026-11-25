// Generate small static variants for the product catalog and gallery.
import fs from "node:fs/promises";
import path from "node:path";
import {createRequire} from "node:module";
const require=createRequire(new URL("../frontend/package.json",import.meta.url));
const sharp=require("sharp");
const snapshot=JSON.parse(await fs.readFile("frontend/src/data/migrated-content.json","utf8"));
const products=snapshot.records.filter(r=>r.kind==="product");
const editorialUrls=new Set(products.flatMap(r=>[...r.html.matchAll(/<img\b[^>]*?\ssrc="(\/images\/migrated\/[a-f0-9]+\.webp)"/gi)].map(m=>m[1])));
const urls=new Set([...products.flatMap(r=>[r.image,...r.gallery.map(i=>i.url)]),...editorialUrls].filter(Boolean));
const manifest={};
for(const url of urls){
  if(!/^\/images\/migrated\/[a-f0-9]+\.webp$/.test(url))continue;
  const file=path.join("frontend/public",url.slice(1));
  const meta=await sharp(file).metadata();
  const variants=[];
  const widths=editorialUrls.has(url)?[128,384,640,768,1000]:[128,384,640,1000];
  for(const width of widths.filter(w=>w<meta.width)){
    const dest=url.replace(".webp","-"+width+".webp");
    await sharp(file).resize({width,withoutEnlargement:true}).webp({quality:72}).toFile(path.join("frontend/public",dest.slice(1)));
    variants.push({url:dest,width});
  }
  variants.push({url,width:meta.width});
  manifest[url]={width:meta.width,height:meta.height,variants};
}
await fs.writeFile("frontend/src/data/product-media.json",JSON.stringify(manifest,null,2)+"\n");
console.log(Object.keys(manifest).length,"product images prepared");
