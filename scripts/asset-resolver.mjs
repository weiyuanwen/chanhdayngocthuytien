// Resolve public-image aliases without dropping previously published URLs.
// Only content-identical hashes are allowed in the checked-in manifest.
import fs from "node:fs/promises";
import path from "node:path";
import crypto from "node:crypto";
const root = path.resolve(import.meta.dirname,"..");
const base = path.join(root,"frontend/public");
const aliases = JSON.parse(await fs.readFile(path.join(root,"frontend/asset-aliases.json"),"utf8"));
const map = new Map();
for (const row of aliases) {
  if (!row || typeof row.source!=="string" || !/^\/images\/[a-zA-Z0-9/_.-]+$/.test(row.source) ||
      !/^\/images\/[a-zA-Z0-9/_.-]+$/.test(row.destination) ||
      row.source.includes("..") || row.destination.includes("..") ||
      row.source===row.destination || !/^[a-f0-9]{64}$/.test(row.sha256) || map.has(row.source)) {
    throw Error("Invalid image alias manifest entry");
  }
  map.set(row.source,row);
}
export const assetAliases = aliases;
export function publicAssetPath(url) {
  if (!url.startsWith("/images/") || url.includes("..")) throw Error("Unsafe public asset "+url);
  const mapped=map.get(url);
  return path.join(base,(mapped?.destination||url).slice(1));
}
export async function verifyAssetAliases() {
  for(const alias of aliases) {
    const original=path.join(base,alias.source.slice(1));
    const canonical=path.join(base,alias.destination.slice(1));
    const bytes=await fs.readFile(canonical);
    if (crypto.createHash("sha256").update(bytes).digest("hex")!==alias.sha256)
      throw Error("Alias checksum drift: "+alias.destination);
    try{await fs.access(original);throw Error("Alias has a redundant on-disk file: "+alias.source);}
    catch(e){if(e.code!=="ENOENT")throw e;}
  }
  return aliases.length;
}
