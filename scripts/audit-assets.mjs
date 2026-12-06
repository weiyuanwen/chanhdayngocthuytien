#!/usr/bin/env node
// Read-only media inventory and conservative usage/duplicate audit.
// Never delete assets by inference: generated references, CSS and editorial
// release candidates may refer to files outside the static text search.
import fs from "node:fs/promises";
import path from "node:path";
import crypto from "node:crypto";
import {assetAliases,verifyAssetAliases} from "./asset-resolver.mjs";

const root=path.resolve(import.meta.dirname,"..");
const publicDir=path.join(root,"frontend/public");
const sourceRoots=[path.join(root,"frontend/src"),publicDir,path.join(root,"scripts"),path.join(root,"backend/database/data")];
const sourceExtensions=new Set([".js",".mjs",".ts",".tsx",".json",".css",".md",".html"]);
const mediaExtensions=new Set([".webp",".png",".jpg",".jpeg",".svg",".avif",".mp4"]);
async function walk(dir){
  const files=[];
  for(const item of await fs.readdir(dir,{withFileTypes:true})){
    const full=path.join(dir,item.name);
    if(item.isDirectory())files.push(...await walk(full));
    else if(item.isFile())files.push(full);
  }
  return files;
}
const sources=(await Promise.all(sourceRoots.map(walk))).flat()
  .filter(p=>sourceExtensions.has(path.extname(p).toLowerCase()));
const [sourceText, migratedContent] = await Promise.all([
  Promise.all(sources.map(p=>fs.readFile(p,"utf8"))).then(parts=>parts.join("\n")),
  fs.readFile(path.join(root,"frontend/src/data/migrated-content.json"),"utf8").then(JSON.parse),
]);
// Video thumbnails are resolved from IDs at runtime, so their final image
// paths do not appear literally in source files.
const corpus=[sourceText,...(migratedContent.videos??[]).map(video=>`/images/videos/${video.id}.jpg`)].join("\n");
const files=(await walk(publicDir)).filter(p=>mediaExtensions.has(path.extname(p).toLowerCase()));
await verifyAssetAliases();
const bytes=new Map(), hashes=new Map();
const unreferenced=[];
for(const file of files){
  const rel="/"+path.relative(publicDir,file).split(path.sep).join("/");
  const contents=await fs.readFile(file);
  bytes.set(rel,contents.length);
  const hash=crypto.createHash("sha256").update(contents).digest("hex");
  if(!hashes.has(hash))hashes.set(hash,[]);
  hashes.get(hash).push(rel);
  if(!corpus.includes(rel))unreferenced.push(rel);
}
const duplicated=[...hashes.values()].filter(group=>group.length>1);
const totals=[...bytes.values()].reduce((a,b)=>a+b,0);
const result={
  total:files.length,totalMiB:Math.round(totals/1048576*100)/100,
  preservedUrlAliases:assetAliases.length,
  definitelyReferenced:files.length-unreferenced.length,
  notFoundInText:unreferenced.length,
  notFoundInTextMiB:Math.round(unreferenced.reduce((n,p)=>n+bytes.get(p),0)/1048576*100)/100,
  exactDuplicateGroups:duplicated.length,
  exactDuplicateMiB:Math.round(duplicated.reduce((n,g)=>n+g.slice(1).reduce((s,p)=>s+bytes.get(p),0),0)/1048576*100)/100,
  topUnreferenced:unreferenced.sort((a,b)=>bytes.get(b)-bytes.get(a)).slice(0,25).map(p=>({path:p,bytes:bytes.get(p)})),
  duplicateExamples:duplicated.slice(0,12),
};
console.log(JSON.stringify(result,null,2));
if(process.argv.includes("--budget")) {
  // Enforce the post-dedup physical asset baseline and preserve every alias.
  if(totals>80*1048576 || duplicated.length>0 || unreferenced.length>17 || assetAliases.length!==76) {
    console.error("Media budget regression: >80 MiB, duplicate physical files, >17 unresolved references or missing URL aliases");
    process.exitCode=1;
  } else console.log("Media budget PASS");
}
if(process.argv.includes("--delete")) {
  console.error("Deletion deliberately unsupported: verify dynamic references and release candidates manually.");
  process.exitCode=1;
}
