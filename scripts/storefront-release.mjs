#!/usr/bin/env node
// Reviewable Filament -> static Next snapshot release. Never deploys or commits.
import fs from "node:fs/promises";
import {spawnSync} from "node:child_process";
import path from "node:path";
import crypto from "node:crypto";
import {publicAssetPath,verifyAssetAliases} from "./asset-resolver.mjs";

const root = path.resolve(import.meta.dirname, "..");
const current = path.join(root, "frontend/src/data/migrated-content.json");
const releases = path.join(root, "backend/storage/app/private/storefront-releases");
const action = process.argv[2] || "help";
const candidateArg = process.argv[3];
const sha = content => crypto.createHash("sha256").update(content).digest("hex");
const safePath = input => {
  if (!input) throw Error("Candidate path required");
  return path.resolve(root,input);
};
const load = async file => {
  const raw = await fs.readFile(file,"utf8");
  const data = JSON.parse(raw);
  if (!Array.isArray(data.records) || !Array.isArray(data.categories)) throw Error("Invalid snapshot structure");
  const ids=new Set(),slugs=new Set();
  const missing=new Set();
  const all=JSON.stringify(data);
  for(const item of data.records) {
    if (!["post","page","product"].includes(item.kind) || typeof item.title!=="string" || !item.title.trim() ||
        typeof item.slug!=="string" || !/^[a-z0-9-]+$/.test(item.slug) ||
        typeof item.html!=="string") throw Error("Invalid record");
    const key=item.kind+":"+item.slug;
    if (ids.has(key)) throw Error("Duplicate record "+key);
    ids.add(key);slugs.add(key);
    if (/<script\b|\son\w+\s*=|javascript:|<iframe\b|<form\b/i.test(item.html)) throw Error("Unsafe markup "+key);
  }
  // Only check local media URL substrings, not external links to references.
  for(const match of all.matchAll(/\/images\/(?:migrated|nursery|articles|social)\/[a-zA-Z0-9_./-]+\.(?:webp|png|jpg|jpeg|avif)/g)){
    const uri=match[0];
    if(uri.includes("..")) throw Error("Invalid media traversal");
    try{await fs.access(publicAssetPath(uri));}catch{missing.add(uri);}
  }
  if(missing.size)throw Error("Missing "+missing.size+" local assets: "+[...missing].slice(0,6).join(", "));
  return {data,raw,hash:sha(raw),keys:slugs};
};
const report = async file => {
  const existing=await load(current),next=await load(file);
  const before=new Map(existing.data.records.map(x=>[x.kind+":"+x.slug,x]));
  const after=new Map(next.data.records.map(x=>[x.kind+":"+x.slug,x]));
  const added=[...after.keys()].filter(k=>!before.has(k));
  const removed=[...before.keys()].filter(k=>!after.has(k));
  const edited=[...after.keys()].filter(k=>before.has(k)&&JSON.stringify(before.get(k))!==JSON.stringify(after.get(k)));
  return {existing,next,added,removed,edited};
};
const preview = r => {
  console.log(JSON.stringify({candidate_sha256:r.next.hash,previous_sha256:r.existing.hash,
    records_before:r.existing.keys.size,records_after:r.next.keys.size,
    added:r.added.slice(0,20),removed:r.removed.slice(0,20),edited:r.edited.slice(0,20),
    added_count:r.added.length,removed_count:r.removed.length,edited_count:r.edited.length},null,2));
};
const approved = hash => {
  const key=process.argv.find(a=>a.startsWith("--approve="))?.split("=")[1];
  if(!key || key!==hash)throw Error("Approval SHA-256 missing or mismatch; preview and pass --approve=<candidate_sha256>");
};
try {
  await verifyAssetAliases();
  if(action==="export"){
    await fs.mkdir(releases,{recursive:true});
    const input=path.join(releases,"input.json");
    await fs.copyFile(current,input);
    const name="candidate-"+new Date().toISOString().replace(/[:.]/g,"-")+".json";
    const candidate=path.join(releases,name);
    const args=["exec","ntt-next-local-api-1","php","artisan","content:export-storefront",
      "/app/storage/app/private/storefront-releases/input.json",
      "/app/storage/app/private/storefront-releases/"+name];
    const result=spawnSync("docker",args,{cwd:root,stdio:"inherit",timeout:120000});
    if(result.error || result.status!==0)throw Error("Laravel export failed "+result.error?.message);
    const next=await report(candidate);
    console.log("Candidate (never auto-applied):",candidate);
    preview(next);
  } else if(action==="preview" || action==="check"){
    const r=await report(safePath(candidateArg));
    preview(r);
  } else if(action==="apply" || action==="rollback"){
    const file=safePath(candidateArg);
    if(action==="rollback" && !file.startsWith(releases+path.sep))
      throw Error("Rollback must point to an internal release backup");
    const r=await report(file);
    preview(r);
    approved(r.next.hash);
    if(r.removed.length && !process.argv.includes("--allow-removals"))
      throw Error("Removed records require --allow-removals and an editorial sign-off");
    await fs.mkdir(releases,{recursive:true});
    const backup=path.join(releases,"backup-"+new Date().toISOString().replace(/[:.]/g,"-")+".json");
    await fs.copyFile(current,backup);
    const tmp=current+"."+process.pid+".tmp";
    await fs.writeFile(tmp,r.next.raw,"utf8");
    await fs.rename(tmp,current);
    console.log(action,"complete. Local snapshot updated only; previous backup:",backup);
    console.log("Next: run npm build, SEO/asset QA, review git diff, then commit explicitly.");
  } else {
    console.log("Usage: node scripts/storefront-release.mjs export");
    console.log("       node scripts/storefront-release.mjs preview <candidate.json>");
    console.log("       node scripts/storefront-release.mjs apply <candidate.json> --approve=<sha256> [--allow-removals]");
    console.log("       node scripts/storefront-release.mjs rollback <backup.json> --approve=<sha256> [--allow-removals]");
  }
}catch(error){console.error("Release blocked:",error.message);process.exitCode=1;}
