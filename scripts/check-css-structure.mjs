#!/usr/bin/env node
// Conservative CSS architecture gate: preserve import order, parseability,
// manageable payload, and avoid reintroducing cascade duplication.
import fs from "node:fs";
import zlib from "node:zlib";
import path from "node:path";
import {createRequire} from "node:module";
const require=createRequire(new URL("../frontend/package.json",import.meta.url));
const postcss=require("postcss");
const rootDir=path.resolve(import.meta.dirname,"..");

const names=["globals","premium","motion","contact","storefront"];
const layout=fs.readFileSync(path.join(rootDir,"frontend/src/app/layout.tsx"),"utf8");
const positions=names.map(name=>layout.indexOf('import "./'+name+'.css"'));
if(positions.some(x=>x<0)||positions.some((x,i)=>i>0&&x<positions[i-1]))
  throw Error("CSS import order changed without explicit visual review");
let rules=0,decls=0,gzipBytes=0,crossRepeats=0;
const seen=new Map();
for (const name of names) {
  const file=path.join(rootDir,"frontend/src/app/"+name+".css");
  const source=fs.readFileSync(file,"utf8");
  gzipBytes+=zlib.gzipSync(source,{level:9}).length;
  const root=postcss.parse(source,{from:file});
  root.walkAtRules("import",node=>{throw Error("Unexpected CSS import: "+node.toString())});
  root.walkRules(rule=>{
    rules++;
    const parents=[];
    for(let parent=rule.parent;parent&&parent.type!=="root";parent=parent.parent){
      if(parent.type==="atrule")parents.unshift(parent.name+" "+parent.params.replace(/\s+/g," "));
    }
    const uniqueInRule=new Set();
    rule.walkDecls(decl=>{
      decls++;
      const prop=decl.prop.trim(),value=decl.value.replace(/\s+/g," ").trim();
      const local=prop+"="+value+"="+Boolean(decl.important);
      if(uniqueInRule.has(local))throw Error("Exact duplicate in same rule: "+file+" "+rule.selector);
      uniqueInRule.add(local);
      const key=parents.join("|")+"|"+rule.selector.replace(/\s+/g," ").trim()+"|"+local;
      if(seen.has(key))crossRepeats++;
      seen.set(key,name);
    });
  });
}
if(gzipBytes>30*1024)throw Error("Stylesheets exceed 30 KiB cumulative gzip budget");
if(crossRepeats>22)throw Error("Cross-file duplicate CSS regression: "+crossRepeats+" > 22");
console.log(JSON.stringify({stylesheets:names.length,rules,decls,
  gzipKiB:+(gzipBytes/1024).toFixed(2),crossFileExactRepeats:crossRepeats,
  importOrder:names,passed:true}));
