#!/usr/bin/env node
// Content-identical image deduplication with exact-URL rewrites.
// A deleted alias must continue to resolve with HTTP 200 to the same bytes.
// Never change public links without keeping the rewrite contract.
import fs from "node:fs/promises";
import path from "node:path";
import crypto from "node:crypto";

const root = path.resolve(import.meta.dirname, "..");
const publicDir = path.join(root, "frontend/public");
const manifestPath = path.join(root, "frontend/asset-aliases.json");
const apply = process.argv.includes("--apply");
const sha256 = data => crypto.createHash("sha256").update(data).digest("hex");

async function list(dir) {
  const files = [];
  for (const item of await fs.readdir(dir, {withFileTypes:true})) {
    const full = path.join(dir, item.name);
    if (item.isDirectory()) files.push(...await list(full));
    else if (item.isFile() && /\.(?:webp|avif|jpg|jpeg|png)$/i.test(full)) files.push(full);
  }
  return files.sort();
}

const manifest = JSON.parse(await fs.readFile(manifestPath, "utf8").catch(() => "[]"));
if (!Array.isArray(manifest)) throw Error("Invalid alias manifest");
const seen = new Set();
for (const alias of manifest) {
  if (!alias || !/^\/images\/[\w./-]+$/.test(alias.source) ||
      !/^\/images\/[\w./-]+$/.test(alias.destination) ||
      alias.source === alias.destination ||
      !/^[0-9a-f]{64}$/.test(alias.sha256) || seen.has(alias.source)) {
    throw Error("Unsafe/duplicate alias entry");
  }
  seen.add(alias.source);
  const dest = path.join(publicDir, alias.destination.slice(1));
  const digest = sha256(await fs.readFile(dest));
  if (digest !== alias.sha256) throw Error("Canonical file hash mismatch: " + alias.destination);
  try {
    await fs.access(path.join(publicDir, alias.source.slice(1)));
    throw Error("Alias still present as a physical file: " + alias.source);
  } catch (e) {
    if (e.code !== "ENOENT") throw e;
  }
}

const groups = new Map();
for (const file of await list(publicDir)) {
  const bytes = await fs.readFile(file);
  const key = sha256(bytes);
  if (!groups.has(key)) groups.set(key, []);
  groups.get(key).push({
    url: "/" + path.relative(publicDir, file).split(path.sep).join("/"),
    size: bytes.length,
    file,
  });
}
const changes = [];
for (const [hash, files] of groups) {
  if (files.length < 2) continue;
  // All aliases in a group are identical bytes; only merge matching media types.
  const types = new Set(files.map(f=>path.extname(f.file).toLowerCase()));
  if (types.size !== 1) continue;
  // Choose deterministic lexical canonical path, which stays stable on repeat runs.
  const canonical = files[0];
  for (const duplicate of files.slice(1)) {
    changes.push({source:duplicate.url, destination:canonical.url,
      sha256:hash, bytes:duplicate.size, file:duplicate.file});
  }
}
const saving = changes.reduce((sum, item)=>sum+item.bytes, 0);
console.log(JSON.stringify({
  existingAliases: manifest.length, duplicateAliases: changes.length,
  potentialSavedMiB: +(saving/1048576).toFixed(2),
  examples: changes.slice(0,4).map(({source,destination})=>({source,destination})),
},null,2));

if (apply && changes.length) {
  // Refuse to alter an unexpected file class or an already aliased path.
  if (changes.some(x => seen.has(x.source))) throw Error("Existing alias collision");
  const next = [...manifest, ...changes.map(({source,destination,sha256}) =>
    ({source,destination,sha256}))].sort((a,b)=>a.source.localeCompare(b.source));
  // Preserve all public URLs via the committed alias table before removing files.
  await fs.writeFile(manifestPath, JSON.stringify(next,null,2)+"\n", "utf8");
  for (const change of changes) await fs.unlink(change.file);
  console.log("Removed",changes.length,"byte-identical copies; saved",+(saving/1048576).toFixed(2),"MiB");
  console.log("Required: build Next and verify EVERY old URL returns identical bytes.");
}
