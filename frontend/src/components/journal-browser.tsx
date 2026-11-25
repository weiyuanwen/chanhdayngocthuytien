"use client";
import Link from "next/link";
import Image from "next/image";
import { useState, useMemo } from "react";
import { Search, ArrowLeft, ArrowRight } from "lucide-react";
type Item={slug:string;title:string;summary:string;image:string;date:string;category:string};
const fold=(s:string)=>s.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g,"").replace(/đ/g,"d");
export function JournalBrowser({items,initialQuery="",initialPage=1}:{items:Item[];initialQuery?:string;initialPage?:number}){
 const [query,setQuery]=useState(initialQuery);const [page,setPage]=useState(initialPage);
 const matches=useMemo(()=>items.filter(i=>fold(i.title+" "+i.summary).includes(fold(query.trim()))),[items,query]);
 const max=Math.max(1,Math.ceil(matches.length/12)),current=Math.min(page,max);
 function change(n:number){setPage(n);document.getElementById("journal-results")?.scrollIntoView({block:"start"});}
 return <><div className="store-search"><Search size={20} aria-hidden/><label><span className="sr-only">Tìm bài viết</span><input value={query} type="search" placeholder="Tìm kiến thức theo chủ đề…" onChange={e=>{setQuery(e.target.value);setPage(1);}}/></label><span role="status">{matches.length} bài viết</span></div>
 <div className="store-articles" id="journal-results">{matches.slice((current-1)*12,current*12).map(i=><Link prefetch={false} className="store-article-card" href={"/bai-viet/"+i.slug} key={i.slug}><div className="store-article-photo"><Image src={i.image||"/images/nursery/nursery-800.webp"} alt="" fill sizes="(max-width:640px) 92vw,(max-width:1000px) 46vw, 360px"/></div><div className="store-article-copy"><small>{i.category}</small><h2>{i.title}</h2><p>{i.summary}</p><span>Đọc bài viết <ArrowRight size={16}/></span></div></Link>)}</div>
 {!matches.length&&<p className="store-empty">Không tìm thấy bài viết. Hãy thử từ khóa khác.</p>}
 {max>1&&<nav className="store-pagination" aria-label="Phân trang bài viết"><button onClick={()=>change(current-1)} disabled={current===1} aria-label="Trang trước"><ArrowLeft size={18}/></button>{Array.from({length:max},(_,i)=>i+1).filter(n=>n===1||n===max||Math.abs(n-current)<=2).map(n=><button key={n} aria-current={n===current?"page":undefined} onClick={()=>change(n)}>{n}</button>)}<button onClick={()=>change(current+1)} disabled={current===max} aria-label="Trang sau"><ArrowRight size={18}/></button></nav>}
 </>;
}
