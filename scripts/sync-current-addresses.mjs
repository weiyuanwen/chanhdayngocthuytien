#!/usr/bin/env node
// Explicit, reviewed 2025+ two-tier address snapshot refresh.
// Public CC BY 4.0 source: https://diachiviet.com/du-lieu-mo/
// This command never writes to the database. Run import-current separately.
import https from "node:https";
import fs from "node:fs/promises";
import path from "node:path";

const root = path.resolve(import.meta.dirname, "..");
const output = path.join(root, "backend/database/data-current-addresses.json");
const write = process.argv.includes("--write");
const source = "https://diachiviet.com";
const getJson = url => new Promise((resolve, reject) => {
  https.get(url, {timeout: 12000, headers: {"User-Agent": "NTT-Address-Snapshot/1.0"}}, res => {
    if (res.statusCode !== 200) {res.resume();return reject(new Error(`Source HTTP ${res.statusCode}`));}
    const chunks=[];let size=0;
    res.on("data", chunk => {
      size+=chunk.length;
      if(size>3*1024*1024)res.destroy(new Error("Source response too large"));
      else chunks.push(chunk);
    });
    res.on("end", () => {try{resolve(JSON.parse(Buffer.concat(chunks).toString("utf8")))}catch(e){reject(e)}});
  }).on("timeout",function(){this.destroy(new Error("Source timeout"))}).on("error",reject);
});
const rows = value => {
  if (value?.giay_phep !== "CC BY 4.0" || !Array.isArray(value.dong) || !value.nguon)
    throw Error("Unexpected source shape or license");
  return value.dong;
};
const provincesRaw = await getJson(source+"/api/v1/tinh.json");
const provinces = rows(provincesRaw).map(p => ({
  code: p.ma_tinh, label: p.ten_day_du,
  slug: new URL(p.url).pathname.split("/").filter(Boolean).at(-1),
  expected: p.so_don_vi_cap_xa,
}));
if (provinces.length !== 34 || new Set(provinces.map(p=>p.code)).size !== 34)
  throw Error("Province count/uniqueness mismatch");
if (provinces.some(p=>!/^\d{2}$/.test(p.code)||!/^[-a-z0-9]+$/.test(p.slug)||!Number.isInteger(p.expected)))
  throw Error("Invalid province schema");
const wards = [];
for (const province of provinces) {
  const data = await getJson(source+`/api/v1/xa/${province.slug}.json`);
  if (data.du_lieu_den !== provincesRaw.du_lieu_den) throw Error("Source vintages differ");
  const unit = rows(data).map(x=>({code:x.ma_xa,province_code:x.ma_tinh,label:x.ten}));
  if(unit.length!==province.expected || unit.some(x=>x.province_code!==province.code || !/^\d{5}$/.test(x.code) || typeof x.label!=="string" || !x.label.trim()))
    throw Error("Province ward count/shape mismatch: "+province.slug);
  wards.push(...unit);
}
if(wards.length!==3321 || new Set(wards.map(x=>x.code)).size!==wards.length)
  throw Error("Expected 3321 unique wards, got "+wards.length);
const snapshot = {
  version: "2026-09-20", source: "https://diachiviet.com/du-lieu-mo/",
  license: "CC BY 4.0", published_at: provincesRaw.ngay,
  data_as_of: provincesRaw.du_lieu_den,
  provinces: provinces.map(({code,label})=>({code,label})), wards,
};
const content = JSON.stringify(snapshot)+"\n";
if (write) {await fs.writeFile(output,content,"utf8");console.log("Saved",output);}
else console.log("Validated (dry run; pass --write to write)");
console.log(JSON.stringify({provinces:provinces.length,wards:wards.length,asOf:snapshot.data_as_of,bytes:Buffer.byteLength(content)}));
