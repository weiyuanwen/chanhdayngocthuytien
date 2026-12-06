"use client";
import Link from "next/link";
import Image from "next/image";
import { useState, useMemo, useEffect, useSyncExternalStore } from "react";
import { ArrowLeft, ArrowRight } from "lucide-react";
import { StoreSearchField } from "./store-search-field";
import { journalPageSize } from "@/lib/journal-pagination";
type Item={slug:string;title:string;summary:string;image:string;date:string;category:string};
const fold=(s:string)=>s.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g,"").replace(/đ/g,"d");
const subscribeReady=()=>()=>{};
const clientReady=()=>true;
const serverReady=()=>false;
function urlFor(query:string,page:number){
  const p=new URLSearchParams();
  if(query.trim())p.set("tim",query.trim());
  if(page>1)p.set("page",String(page));
  return p.size?"?"+p.toString():"?";
}
export function JournalBrowser({items,initialQuery="",initialPage=1}:{items:Item[];initialQuery?:string;initialPage?:number}){
 const [query,setQuery]=useState(initialQuery),[page,setPage]=useState(initialPage);
 const ready=useSyncExternalStore(subscribeReady,clientReady,serverReady);
 const matches=useMemo(()=>items.filter(i=>fold(i.title+" "+i.summary).includes(fold(query.trim()))),[items,query]);
 const max=Math.max(1,Math.ceil(matches.length/journalPageSize)),current=Math.min(page,max);
 useEffect(()=>{
   const path=location.pathname;
   function restore(){if(location.pathname!==path)return;const params=new URLSearchParams(location.search);setQuery(params.get("tim")||"");setPage(Math.max(1,Math.floor(Number(params.get("page"))||1)));}
   window.addEventListener("popstate",restore);return()=>window.removeEventListener("popstate",restore);
 },[]);
 function updateQuery(value:string){setQuery(value);setPage(1);history.replaceState(null,"",urlFor(value,1));}
 function change(n:number){setPage(n);history.pushState(null,"",urlFor(query,n));requestAnimationFrame(()=>{const results=document.getElementById("journal-results");results?.focus({preventScroll:true});results?.scrollIntoView({block:"start",behavior:"auto"});});}
 function paginate(e:React.MouseEvent<HTMLAnchorElement>,n:number){if(!ready||e.button!==0||e.ctrlKey||e.metaKey||e.shiftKey||e.altKey)return;e.preventDefault();change(n);}
 return <><StoreSearchField label="Tìm bài viết" placeholder="Tìm kiến thức theo chủ đề…" value={query} onChange={updateQuery} disabled={!ready} count={matches.length+" bài viết"}/>
 <div className="store-articles" id="journal-results" tabIndex={-1} aria-label={"Kết quả bài viết, trang "+current}>{matches.slice((current-1)*journalPageSize,current*journalPageSize).map(i=><Link prefetch={false} className="store-article-card" href={"/bai-viet/"+i.slug} key={i.slug}><div className="store-article-photo"><Image src={i.image||"/images/nursery/nursery-800.webp"} alt="" fill unoptimized sizes="(max-width:540px) 92vw,(max-width:1000px) 46vw, 360px"/></div><div className="store-article-copy"><small>{i.category}</small><h2>{i.title}</h2><p>{i.summary}</p><span>Đọc bài viết <ArrowRight size={16} aria-hidden="true"/></span></div></Link>)}</div>
 {!matches.length&&<div className="store-empty"><p>Không tìm thấy bài viết. Hãy thử từ khóa khác.</p><button className="premium-link" onClick={()=>updateQuery("")}>Xóa bộ lọc</button></div>}
 {max>1&&<nav className="store-pagination" aria-label="Phân trang bài viết">{current===1?<button type="button" disabled aria-label="Trang trước"><ArrowLeft size={18}/></button>:<a href={urlFor(query,current-1)} onClick={e=>paginate(e,current-1)} aria-label="Trang trước"><ArrowLeft size={18}/></a>}{Array.from({length:max},(_,i)=>i+1).filter(n=>n===1||n===max||Math.abs(n-current)<=2).map(n=><a href={urlFor(query,n)} key={n} aria-current={n===current?"page":undefined} onClick={e=>paginate(e,n)}>{n}</a>)}{current===max?<button type="button" disabled aria-label="Trang sau"><ArrowRight size={18}/></button>:<a href={urlFor(query,current+1)} onClick={e=>paginate(e,current+1)} aria-label="Trang sau"><ArrowRight size={18}/></a>}</nav>}
 </>;
}
