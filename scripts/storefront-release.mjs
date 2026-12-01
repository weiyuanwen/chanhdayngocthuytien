#!/usr/bin/env node
// Reviewable Filament -> static Next snapshot release. Never deploys or commits.
import fs from "node:fs/promises";
import {spawnSync} from "node:child_process";
import path from "node:path";
import crypto from "node:crypto";
import {publicAssetPath,verifyAssetAliases} from "./asset-resolver.mjs";
import {sanitizeSnapshotHtml} from "./sanitize-snapshot-html.mjs";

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
const mediaSource = uri => path.join(root,"backend/storage/app/public",uri.slice("/images/".length));
const targetMedia = uri => path.join(root,"frontend/public",uri.slice(1));
const validMedia = uri => /^\/images\/editorial\/[a-f0-9]{2}\/(?:[a-f0-9]{12}|[a-f0-9]{64})\.(jpg|png|webp|avif)$/.test(uri);
const load = async file => {
  const raw = await fs.readFile(file,"utf8");
  const data = JSON.parse(raw);
  if (!Array.isArray(data.records) || !Array.isArray(data.categories)) throw Error("Invalid snapshot structure");
  const manifest=new Map();
  for(const item of data.media ?? []) {
    if(!validMedia(item.source) || !/^[a-f0-9]{64}$/.test(item.sha256) ||
      !Number.isSafeInteger(item.size) || item.size<1 || item.size>8*1024*1024 || manifest.has(item.source))
      throw Error("Invalid media manifest entry");
    const content=await fs.readFile(mediaSource(item.source));
    if(content.byteLength!==item.size || sha(content)!==item.sha256)
      throw Error("Media checksum mismatch: "+item.source);
    manifest.set(item.source,item);
  }
  if(data.redirects!==undefined) {
    if(!Array.isArray(data.redirects))throw Error("Invalid redirects manifest");
    const used=new Set();
    for(const rule of data.redirects){
      const check=x=>typeof x==="string" && /^\/[a-z0-9/-]+$/.test(x) && !x.includes("//") && !x.includes("..") && x.length<=255;
      if(!check(rule.source)||!check(rule.destination)||rule.source===rule.destination||used.has(rule.source))throw Error("Invalid redirect rule");
      used.add(rule.source);
    }
  }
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
    try { sanitizeSnapshotHtml(item.html); }
    catch(error){throw Error("Unsafe markup "+key+": "+error.message);}
    if(item.html.includes("/storage/editorial/"))throw Error("Unpackaged CMS media in "+key);
  }
  // Only check local media URL substrings, not external links to references.
  for(const match of all.matchAll(/\/images\/(?:migrated|nursery|articles|social|editorial)\/[a-zA-Z0-9_./-]+\.(?:webp|png|jpg|jpeg|avif)/g)){
    const uri=match[0];
    if(uri.includes("..")) throw Error("Invalid media traversal");
    if(uri.startsWith("/images/editorial/")) {
      if(!manifest.has(uri))throw Error("Editorial asset missing from media manifest: "+uri);
    }else{
      try{await fs.access(publicAssetPath(uri));}catch{missing.add(uri);}
    }
  }
  if(missing.size)throw Error("Missing "+missing.size+" local assets: "+[...missing].slice(0,6).join(", "));
  // Canonicalize every content fragment after parsing, *before* the approved
  // snapshot is written. Old editorial attributes may be stripped, but scripts,
  // unsafe URI protocols and active content elements always reject the release.
  // Security never relies on preserving the original raw HTML.
  const sanitized=structuredClone(data);
  for(const item of sanitized.records)item.html=sanitizeSnapshotHtml(item.html).html;
  return {data:sanitized,raw,hash:sha(raw),keys:slugs};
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
const publicationJob = id => {
  const result=spawnSync("docker",["exec","ntt-next-local-api-1","php","artisan","content:publication-job",String(id)],
    {cwd:root,encoding:"utf8",timeout:25000});
  if(result.status!==0)throw Error("Publication job not approved or unavailable: "+id);
  const job=JSON.parse(result.stdout.trim());
  if(job.status!=="approved" || String(job.id)!==String(id) ||
    !/^storefront-releases\/candidate-admin-[0-9]+-[a-f0-9-]{36}\.json$/.test(job.candidate_path) ||
    !/^[a-f0-9]{64}$/.test(job.candidate_sha256) || !/^[a-f0-9]{64}$/.test(job.previous_sha256))
    throw Error("Invalid approved publication job");
  return job;
};
const runProductionBuild = () => {
  const args=process.platform==="win32" ? ["/d","/s","/c","npm run build"] : ["run","build"];
  const program=process.platform==="win32" ? "cmd.exe" : "npm";
  const build=spawnSync(program,args,{cwd:path.join(root,"frontend"),stdio:"inherit",timeout:300000});
  if(build.error || build.status!==0)throw Error("Next.js build failed: "+(build.error?.message??build.status));
  const audit=spawnSync(process.execPath,["scripts/audit-assets.mjs","--budget"],{cwd:root,stdio:"inherit",timeout:60000});
  if(audit.error || audit.status!==0)throw Error("Media asset audit failed");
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
  } else if(action==="apply" || action==="rollback" || action==="publish-approved"){
    const isApproved=action==="publish-approved";
    if(isApproved && !/^[1-9][0-9]*$/.test(candidateArg??""))throw Error("A numeric approved job ID is required");
    const job=isApproved?publicationJob(candidateArg):null;
    const file=isApproved?path.join(root,"backend/storage/app/private",job.candidate_path):safePath(candidateArg);
    if(action==="rollback" && !file.startsWith(releases+path.sep))
      throw Error("Rollback must point to an internal release backup");
    const r=await report(file);
    preview(r);
    if(isApproved){
      if(r.next.hash!==job.candidate_sha256 || r.existing.hash!==job.previous_sha256)
        throw Error("Approved candidate or published baseline has changed. Create a new approval.");
    }else approved(r.next.hash);
    if(r.removed.length && !(isApproved?job.allow_removals:process.argv.includes("--allow-removals")))
      throw Error("Removed records require explicit editorial sign-off");
    // Media are immutable by content digest. Stage reviewed assets before mutating the snapshot.
    for(const item of r.next.data.media ?? []) {
      const dst=targetMedia(item.source);
      await fs.mkdir(path.dirname(dst),{recursive:true});
      try {
        const existing=await fs.readFile(dst);
        if(sha(existing)!==item.sha256)throw Error("Existing published media checksum drift: "+item.source);
      } catch(error) {
        if(error.code!=="ENOENT")throw error;
        await fs.copyFile(mediaSource(item.source),dst);
        if(sha(await fs.readFile(dst))!==item.sha256)throw Error("Staged media checksum mismatch: "+item.source);
      }
    }
    await fs.mkdir(releases,{recursive:true});
    const backup=path.join(releases,"backup-"+new Date().toISOString().replace(/[:.]/g,"-")+".json");
    await fs.copyFile(current,backup);
    const tmp=current+"."+process.pid+".tmp";
    await fs.writeFile(tmp,JSON.stringify(r.next.data),"utf8");
    await fs.rename(tmp,current);
    if(isApproved){
      try{
        runProductionBuild();
        const finished=spawnSync("docker",["exec","ntt-next-local-api-1","php","artisan",
          "content:publication-job",String(job.id),"--mark-built="+job.candidate_sha256],
          {cwd:root,encoding:"utf8",timeout:30000});
        if(finished.status!==0)throw Error("Failed to record successful local build: "+finished.stderr);
      }catch(error){
        await fs.copyFile(backup,current);
        console.error("Previous content restored after failed promotion:",backup);
        throw error;
      }
    }
    console.log(action,"complete. Local snapshot updated only; previous backup:",backup);
    console.log(isApproved?"Approved candidate passed local build; commit/deploy requires a separate reviewed release.":
      "Next: run npm build, SEO/asset QA, review git diff, then commit explicitly.");
  } else {
    console.log("Usage: node scripts/storefront-release.mjs export");
    console.log("       node scripts/storefront-release.mjs preview <candidate.json>");
    console.log("       node scripts/storefront-release.mjs apply <candidate.json> --approve=<sha256> [--allow-removals]");
    console.log("       node scripts/storefront-release.mjs rollback <backup.json> --approve=<sha256> [--allow-removals]");
    console.log("       node scripts/storefront-release.mjs publish-approved <job_id>  # checks admin approval and builds local only");
  }
}catch(error){console.error("Release blocked:",error.message);process.exitCode=1;}
