#!/usr/bin/env node
// Local, opt-in publication worker. --once checks once; --watch continuously polls.
// It never commits, pushes, merges, or deploys a production environment.
import {spawnSync} from "node:child_process";
import path from "node:path";

const root=path.resolve(import.meta.dirname,"..");
const watch=process.argv.includes("--watch");
const lastFailure=new Map();

function getApproved(){
  const r=spawnSync("docker",["exec","ntt-next-local-api-1","php","artisan",
    "content:publication-job","--list-approved"],{cwd:root,encoding:"utf8",timeout:30000});
  if(r.status!==0)throw Error("Unable to list approved publication jobs");
  const result=JSON.parse(r.stdout.trim());
  if(!Array.isArray(result.approved_ids)||result.approved_ids.some(x=>!Number.isSafeInteger(x)||x<1))
    throw Error("Invalid approved publication list");
  return result.approved_ids;
}

function publish(id){
  const r=spawnSync(process.execPath,["scripts/storefront-release.mjs","publish-approved",String(id)],{
    cwd:root,stdio:"inherit",timeout:480000});
  if(r.status!==0)throw Error("Failed to build approved job #"+id);
}

async function poll(){
  const jobs=getApproved();
  if(!jobs.length)console.log("No approved publication jobs");
  let failed=false;
  for(const id of jobs){
    if((Date.now()-(lastFailure.get(id)??0))<300000)continue;
    try{console.log("Processing approved publication job",id);publish(id);lastFailure.delete(id);}
    catch(e){failed=true;lastFailure.set(id,Date.now());console.error(e.message);}
  }
  if(failed && !watch)throw Error("One or more approved publication jobs failed");
}
if(watch){
  console.log("Local publication worker watching every 30 seconds; Ctrl+C to exit");
  for(;;){try{await poll();}catch(e){console.error(e.message);}
    await new Promise(resolve=>setTimeout(resolve,30000));
  }
}else{
  try{await poll();}catch(e){console.error(e.message);process.exitCode=1;}
}
