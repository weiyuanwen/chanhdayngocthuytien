#!/usr/bin/env node
// Verify every deleted image URL still serves exactly the original bytes.
// Run against a freshly built Next production server, no external services.
import crypto from "node:crypto";
import {spawn} from "node:child_process";
import {setTimeout as sleep} from "node:timers/promises";
import {assetAliases,verifyAssetAliases} from "./asset-resolver.mjs";
import {startContentApi} from "./test-support/content-api.mjs";

const port=process.env.IMAGE_QA_PORT || "19743";
const base="http://127.0.0.1:"+port;
const api=await startContentApi();
const server=spawn(process.execPath,["node_modules/next/dist/bin/next","start","-H","127.0.0.1","-p",port],
  {cwd:new URL("../frontend/",import.meta.url).pathname.replace(/^\/(?=[A-Za-z]:\/)/,""),env:{...process.env,API_BASE_URL:api.origin},stdio:"ignore"});
let done=0,failures=[];
try {
  await verifyAssetAliases();
  let ready=false;
  for(let i=0;i<60;i++){
    if(server.exitCode!==null)throw Error("Next exited during startup");
    try{const r=await fetch(base+"/",{signal:AbortSignal.timeout(1000)});if(r.ok){ready=true;break;}}
    catch{}
    await sleep(250);
  }
  if(!ready)throw Error("Next production server never became ready");
  let index=0;
  await Promise.all(Array.from({length:6},async()=>{
    while(index<assetAliases.length){
      const item=assetAliases[index++];
      try {
        const response=await fetch(base+item.source,{redirect:"manual",signal:AbortSignal.timeout(12000)});
        if(response.status!==200)throw Error("status "+response.status);
        const buffer=Buffer.from(await response.arrayBuffer());
        const digest=crypto.createHash("sha256").update(buffer).digest("hex");
        if(digest!==item.sha256)throw Error("original-byte checksum mismatch");
        if(!response.headers.get("content-type")?.startsWith("image/"))throw Error("incorrect MIME");
        done++;
      }catch(error){failures.push({url:item.source,error:error.message});}
    }
  }));
  // next/image must also be able to optimize an existing public alias.
  const first=assetAliases[0];
  const optimized=await fetch(base+"/_next/image?url="+encodeURIComponent(first.source)+"&w=640&q=75",
    {signal:AbortSignal.timeout(20000)});
  const optimizedContentType=optimized.headers.get("content-type")||"";
  if(optimized.status!==200 || !optimizedContentType.startsWith("image/"))
    failures.push({url:"/_next/image",error:"image optimization "+optimized.status+" "+optimizedContentType});
  else await optimized.arrayBuffer();
  console.log(JSON.stringify({aliasesVerified:done,total:assetAliases.length,
    imageOptimizerStatus:optimized.status,failures},null,2));
  if(failures.length)process.exitCode=1;
}finally{server.kill();await api.close();}
