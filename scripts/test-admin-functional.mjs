#!/usr/bin/env node
// Browser-level Filament interactions on the isolated local SQLite QA instance only.
// ADMIN_QA_EMAIL and ADMIN_QA_PASSWORD must belong to a dedicated test account.
import {createRequire} from "node:module";
import {spawnSync} from "node:child_process";
import {createHash,randomBytes} from "node:crypto";
import {deflateSync} from "node:zlib";
import path from "node:path";

const require=createRequire(import.meta.url);
const {chromium}=require("../.qa/node_modules/playwright");
const root=path.resolve(import.meta.dirname,"..");
const base=process.env.ADMIN_QA_URL??"http://127.0.0.1:18000";
if(!/^http:\/\/(?:127\.0\.0\.1|localhost):18000$/.test(base))
  throw Error("Only the isolated Admin QA instance on port 18000 is allowed");
if(!process.env.ADMIN_QA_EMAIL || !process.env.ADMIN_QA_PASSWORD)
  throw Error("Authorized isolated QA credentials are required");

function artisan(code){
  const r=spawnSync("docker",["exec","ntt-next-local-admin-qa-1","php","artisan","tinker","--execute="+code],{
    cwd:root,encoding:"utf8",timeout:25000
  });
  if(r.status!==0)throw Error("Isolated QA Artisan failed: "+(r.stderr||r.stdout).slice(-500));
  return r.stdout.trim();
}
const assertIsolated='if (!app()->environment("qa") || config("database.default") !== "sqlite" || !str_ends_with(config("database.connections.sqlite.database"), "qa-browser.sqlite")) throw new Exception("Not isolated QA");';
artisan(assertIsolated+' echo "ISOLATED";');

function crc32(bytes){
  let crc=0xffffffff;
  for(const byte of bytes){crc^=byte;for(let j=0;j<8;j++)crc=(crc>>>1)^((crc&1)?0xedb88320:0);}
  return (crc^0xffffffff)>>>0;
}
function pngChunk(type,data){
  const marker=Buffer.from(type),length=Buffer.alloc(4),check=Buffer.alloc(4);
  length.writeUInt32BE(data.length);
  check.writeUInt32BE(crc32(Buffer.concat([marker,data])));
  return Buffer.concat([length,marker,data,check]);
}
function uniquePng(){
  // Valid PNG RGBA pixel; avoid deliberately corrupted test fixtures that
  // can trigger browser image-decode errors while still passing PHP getimagesize.
  const header=Buffer.alloc(13);
  header.writeUInt32BE(1,0);header.writeUInt32BE(1,4);
  header[8]=8;header[9]=6;
  const pixel=deflateSync(Buffer.from([0,255,0,0,255]));
  const comment=Buffer.from("Comment\\0QA-"+randomBytes(8).toString("hex"));
  return Buffer.concat([
    Buffer.from([137,80,78,71,13,10,26,10]),
    pngChunk("IHDR",header),pngChunk("IDAT",pixel),
    pngChunk("tEXt",comment),pngChunk("IEND",Buffer.alloc(0))
  ]);
}
const bytes=uniquePng();
const digest=createHash("sha256").update(bytes).digest("hex");
const filename="qa-upload-"+digest.slice(0,8)+".png";
const alt="QA browser upload "+digest.slice(0,12);
let created=false, browser;
try{
  browser=await chromium.launch({headless:true,channel:"chrome"});
  const page=await browser.newPage({viewport:{width:390,height:844}});
  const errors=[];
  page.on("pageerror",e=>errors.push(e.message));
  page.on("response",response=>{
    if(response.url().includes("livewire")&&response.status()>=400)
      errors.push("Livewire HTTP "+response.status()+" "+response.url().split("?")[0]);
  });
  page.on("requestfailed",request=>{
    if(request.url().includes("upload-file"))
      errors.push("Upload request failed: "+request.failure()?.errorText);
  });
  await page.goto(base+"/quan-tri/dang-nhap",{waitUntil:"networkidle"});
  await page.locator("input[type=email]").fill(process.env.ADMIN_QA_EMAIL);
  await page.locator("input[type=password]").fill(process.env.ADMIN_QA_PASSWORD);
  await page.locator("button[type=submit]").click();
  await page.waitForURL(u=>u.pathname==="/quan-tri"||u.pathname==="/quan-tri/",{timeout:15000});
  await page.waitForLoadState("networkidle");
  await page.keyboard.press("Tab");
  const focused=await page.evaluate(()=>document.activeElement?.tagName);
  if(!focused || focused==="BODY")throw Error("Keyboard Tab focus did not enter an interactive element");

  for(const route of ["/quan-tri/bai-viet","/quan-tri/san-pham","/quan-tri/don-hang"]){
    await page.goto(base+route,{waitUntil:"networkidle"});
    const btn=page.getByRole("button",{name:/^Lọc/}).first();
    await btn.waitFor();
    await btn.click();
    await page.waitForTimeout(120);
    const expanded=await btn.getAttribute("aria-expanded");
    if(expanded!=="true")throw Error("Admin filter did not open: "+route+" ("+expanded+")");
    await page.keyboard.press("Escape");
    console.log("PASS interactive filter",route);
  }

  await page.goto(base+"/quan-tri/thu-vien-anh/create",{waitUntil:"networkidle"});
  await page.locator('input[type="file"]').setInputFiles({name:filename,mimeType:"image/png",buffer:bytes});
  await page.locator(".filepond--file").waitFor({timeout:12000});
  await page.locator('input[id="form.alt_text"]').fill(alt);
  await page.waitForFunction(()=>
    [...document.querySelectorAll(".filepond--file-status-main")].some(el=>
      el.textContent?.includes("Tải lên thành công")
    ),null,{timeout:25000});
  await page.getByRole("button",{name:"Tạo",exact:true}).click();
  await page.waitForURL(u=>/\/quan-tri\/thu-vien-anh\/\d+\/edit$/.test(u.pathname),{timeout:18000});
  await page.waitForLoadState("networkidle",{timeout:15000});
  const location=page.url();
  const failureText=await page.locator(".fi-fo-field-wrp-error-message").allTextContents();
  if(failureText.length || !(location.includes("/quan-tri/thu-vien-anh/") || location.endsWith("/quan-tri/thu-vien-anh")))
    throw Error("Media create did not complete: "+location+" validation="+failureText.join(", "));
  const persisted=artisan(assertIsolated+' echo App\\Models\\MediaAsset::where("sha256","'+digest+'")->where("alt_text","'+alt+'")->count();');
  if(persisted!=="1")throw Error("QA image not persisted with exact SHA and alt text: "+persisted);
  created=true;
  if(errors.length)throw Error("Browser page errors: "+JSON.stringify(errors));
  console.log("PASS keyboard focus, responsive filters, genuine FilePond upload, SHA persistence and alt text");
}finally{
  await browser?.close();
  // Remove ONLY this synthetic asset, guarded by both environment and exact digest.
  artisan(assertIsolated+' $asset=App\\Models\\MediaAsset::where("sha256","'+digest+'")->first(); if($asset){$path=$asset->path; $asset->delete(); Illuminate\\Support\\Facades\\Storage::disk("public")->delete($path);}');
  console.log("QA synthetic image cleanup",created?"complete":"attempted");
}
