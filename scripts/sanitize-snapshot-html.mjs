import {parseFragment,serialize} from "../frontend/node_modules/parse5/dist/index.js";

// Only review/approve trustworthy content via this schema-driven HTML sanitizer.
// Do not use regex for HTML security: encoded and malformed attributes may bypass it.
const elements=new Set(["p","br","strong","b","em","i","u","s","h1","h2","h3","h4","h5","h6","blockquote","ul","ol","li","a","img","figure","figcaption","span","div","section","table","thead","tbody","tr","th","td","code","pre","hr","sup","sub","del"]);
const attrs=new Map([
  ["a",new Set(["href","title","target","rel"])],
  ["img",new Set(["src","alt","width","height","loading","decoding"])],
  ["span",new Set(["id","class"])],
  ["div",new Set(["id","class"])],
  ["section",new Set(["id","class"])],
  ["figure",new Set(["id","class"])],
  ["figcaption",new Set(["id","class"])],
  ["h1",new Set(["id"])],["h2",new Set(["id"])],["h3",new Set(["id"])],
  ["h4",new Set(["id"])],["h5",new Set(["id"])],["h6",new Set(["id"])],
  ["th",new Set(["scope","colspan","rowspan"])],
  ["td",new Set(["colspan","rowspan"])],
]);
const badTags=new Set(["script","style","iframe","object","embed","form","input","button","select","textarea","svg","math","template","base","meta","link","noscript","video","audio","source","canvas"]);
const validId=id=>/^[A-Za-z][\w:-]{0,127}$/.test(id);
const safeHref=v=>/^(?:\/(?!\/)[^\\\x00-\x1F]*|#(?:[A-Za-z][\w:-]{0,127})?|https?:\/\/[^\s\\<>]+|mailto:[^\s<>]+|tel:\+?[0-9 ()-]+)$/i.test(v);
const safeSrc=v=>/^\/images\/(?:migrated|nursery|articles|social|editorial)\/[a-zA-Z0-9_./-]+\.(?:png|jpg|jpeg|webp|avif)$/i.test(v) && !v.includes("..");
const mapAttrs=node=>{
 const allowed=attrs.get(node.tagName)??new Set();
 let modified=false;
 const next=[];
 for(const attr of node.attrs??[]){
  const k=attr.name.toLowerCase(),v=String(attr.value??"").trim();
  if(!allowed.has(k)) {modified=true;continue;}
  if(k==="href"&&!safeHref(v))throw Error("Unsafe link protocol: "+v.slice(0,120));
  if(k==="src"&&!safeSrc(v))throw Error("Unsafe media URL: "+v.slice(0,120));
  if(k==="id"&&!validId(v)) {modified=true;continue;}
  if(k==="class"&&!/^[a-zA-Z0-9_ -]{1,120}$/.test(v)){modified=true;continue;}
  if(["width","height","colspan","rowspan"].includes(k) && !/^[0-9]{1,4}$/.test(v)){modified=true;continue;}
  if(k==="target" && v!=="_blank" && v!=="_self"){modified=true;continue;}
  if(k==="rel"&&!/^[a-z ]{1,60}$/.test(v)){modified=true;continue;}
  if(k==="loading"&&!["lazy","eager"].includes(v)){modified=true;continue;}
  if(k==="decoding"&&!["async","sync","auto"].includes(v)){modified=true;continue;}
  next.push({...attr,name:k,value:v});
 }
 if(node.tagName==="a"&&next.some(x=>x.name==="target"&&x.value==="_blank")){
  const rel=next.find(x=>x.name==="rel");
  if(rel){rel.value="noopener noreferrer";}else{next.push({name:"rel",value:"noopener noreferrer"});}
 }
 if(next.length!==(node.attrs??[]).length)modified=true;
 node.attrs=next;
 return modified;
};
export function sanitizeSnapshotHtml(input){
 if(typeof input!=="string"||input.length>1000000)throw Error("Invalid HTML length");
 const fragment=parseFragment(input);
 let changed=false;
 const clean=(parent)=>{
  for(const node of [...(parent.childNodes??[])]){
   if(node.nodeName==="#comment"||node.nodeName==="#documentType"){
    parent.childNodes.splice(parent.childNodes.indexOf(node),1);changed=true;continue;
   }
   if(node.tagName){
    if(badTags.has(node.tagName))throw Error("Disallowed HTML element: "+node.tagName);
    if(!elements.has(node.tagName))throw Error("Unexpected HTML element: "+node.tagName);
    if(mapAttrs(node))changed=true;
   }
   clean(node);
  }
 };
 clean(fragment);
 return {html:serialize(fragment),changed};
}
