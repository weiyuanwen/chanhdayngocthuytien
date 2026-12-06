export type SearchResult = {
  href:string;
  title:string;
  description:string;
  image:string;
  category:string;
  kind:"product"|"article"|"page";
  featured:boolean;
};

const fold=(value:string)=>value.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g,"").replace(/đ/g,"d").trim();
type PreparedResult={item:SearchResult;title:string;hay:string;baseScore:number};
let cached:PreparedResult[]|null=null;
let pending:Promise<PreparedResult[]>|null=null;

// Public static snapshot, shared by every header in this browser document.
// Keep one in-flight request even if the search panel closes or remounts.
export function getCachedSearchIndex(){return cached;}
export function loadSearchIndex():Promise<PreparedResult[]>{
  if(cached)return Promise.resolve(cached);
  if(pending)return pending;
  pending=fetch("/api/chi-muc-tim-kiem").then(async response=>{
    if(!response.ok)throw Error("Search index unavailable");
    const data:unknown=await response.json();
    if(!Array.isArray(data)||!data.every(item=>item&&typeof item==="object"&&
      ["href","title","description","image","category","kind"].every(key=>typeof item[key]==="string")&&
      typeof item.featured==="boolean"&&["product","article","page"].includes(item.kind)))
      throw Error("Invalid search index");
    cached=(data as SearchResult[]).map(item=>({
      item,title:fold(item.title),hay:fold(item.title+" "+item.description+" "+item.category),
      baseScore:(item.kind==="product"?12:0)+(item.featured?5:0)
    }));
    return cached;
  }).finally(()=>{pending=null;});
  return pending;
}

export function rankSearchIndex(index:PreparedResult[]|null,query:string):SearchResult[]{
  const words=fold(query).split(/\s+/).filter(Boolean);
  return (index??[]).filter(entry=>words.length?words.every(word=>entry.hay.includes(word)):entry.item.featured)
    .map(entry=>({item:entry.item,score:entry.baseScore+(words.length&&entry.title.startsWith(words[0])?10:0)}))
    .sort((a,b)=>b.score-a.score).slice(0,8).map(entry=>entry.item);
}
