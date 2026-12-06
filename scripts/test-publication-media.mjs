#!/usr/bin/env node
// Local-only media release regression. Restores the original snapshot in finally.
import fs from "node:fs/promises";
import crypto from "node:crypto";
import path from "node:path";
import {spawnSync} from "node:child_process";

const root=path.resolve(import.meta.dirname,"..");
const current=path.join(root,"frontend/src/data/migrated-content.json");
const privateDir=path.join(root,"backend/storage/app/private/storefront-releases");
const media=Buffer.from("iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVQIHWP4z8DwHwAFgAI/ScLytQAAAABJRU5ErkJggg==","base64");
const sha=b=>crypto.createHash("sha256").update(b).digest("hex");
const digest=sha(media),relative="editorial/"+digest.slice(0,2)+"/"+digest.slice(0,12)+".png";
const url="/images/"+relative,source=path.join(root,"backend/storage/app/public",relative);
const target=path.join(root,"frontend/public/images",relative);
const candidate=path.join(privateDir,"qa-asset-release-candidate.json");
const broken=path.join(privateDir,"qa-asset-release-broken.json");
const original=await fs.readFile(current);
const originalPublic=await fs.readFile(target).catch(e=>{if(e.code==="ENOENT")return null;throw e;});
const originalSource=await fs.readFile(source).catch(e=>{if(e.code==="ENOENT")return null;throw e;});
const previousBackups=new Set((await fs.readdir(privateDir).catch(()=>[])).filter(x=>x.startsWith("backup-")));
const command=(args,shouldPass=true)=>{
  const result=spawnSync(process.execPath,["scripts/storefront-release.mjs",...args],{cwd:root,encoding:"utf8",timeout:110000});
  if((result.status===0)!==shouldPass)throw Error("Command expectation mismatch "+args.join(" ")+
    "\nstdout: "+result.stdout.slice(-1000)+"\nstderr: "+result.stderr.slice(-1000));
  return result;
};
try{
  await fs.mkdir(path.dirname(source),{recursive:true});
  await fs.writeFile(source,media);
  const data=JSON.parse(original.toString("utf8"));
  const record=data.records.find(x=>x.kind==="page"||x.kind==="product");
  if(!record)throw Error("Expected existing storefront record fixture");
  record.image=url;
  record.html+="<p><img src=\""+url+"\" alt=\"QA release media\"></p>";
  data.media=[{source:url,sha256:digest,size:media.byteLength}];
  await fs.mkdir(privateDir,{recursive:true});
  await fs.writeFile(candidate,JSON.stringify(data));
  command(["preview",candidate]);
  const invalid=structuredClone(data);
  invalid.media[0].sha256="0".repeat(64);
  await fs.writeFile(broken,JSON.stringify(invalid));
  command(["preview",broken],false);
  const hash=sha(await fs.readFile(candidate));
  command(["apply",candidate,"--approve="+hash]);
  const staged=await fs.readFile(target);
  if(sha(staged)!==digest)throw Error("Approved media wasn't copied into Next public assets");
  const applied=JSON.parse(await fs.readFile(current,"utf8"));
  if(applied.records.find(x=>x.kind===record.kind&&x.slug===record.slug)?.image!==url || applied.media?.[0]?.sha256!==digest)
    throw Error("Approved snapshot was not safely published");
  console.log("PASS media stage/checksum, corrupt SHA rejected, apply and automatic test cleanup");
}finally{
  await fs.writeFile(current,original);
  if(originalPublic)await fs.writeFile(target,originalPublic);
  else await fs.rm(target,{force:true});
  if(originalSource)await fs.writeFile(source,originalSource);
  else await fs.rm(source,{force:true});
  await fs.rm(candidate,{force:true});
  await fs.rm(broken,{force:true});
  for(const name of (await fs.readdir(privateDir).catch(()=>[])).filter(x=>x.startsWith("backup-")&&!previousBackups.has(x))){
    const file=path.join(privateDir,name);
    if(sha(await fs.readFile(file))===sha(original))await fs.rm(file,{force:true});
  }
  if(sha(await fs.readFile(current))!==sha(original))throw Error("Original snapshot cleanup failed");
}
