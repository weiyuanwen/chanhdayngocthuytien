import type { SearchResult } from "@/lib/search-index";
import { useRouter } from "next/navigation";
import { useEffect, useState } from "react";
import Link from "next/link";
import Image from "next/image";
import { ArrowRight, Search, X, Lightbulb } from "lucide-react";

const fold=(value:string)=>value.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g,"").replace(/đ/g,"d").trim();
type Props={open:boolean;onClose:()=>void;onNavigate:()=>void;inputRef:React.RefObject<HTMLInputElement|null>};
const suggestions=["NTT ONE","Đài Nông 1","Kỹ thuật trồng","Bệnh cây chanh dây"];
export function HeaderSearch({open,onClose,onNavigate,inputRef}:Props){
  const router=useRouter();
  const [query,setQuery]=useState("");
  const [results,setResults]=useState<SearchResult[]|null>(null);
  const [error,setError]=useState(false);
  useEffect(()=>{
    if(!open)return;
    const id=requestAnimationFrame(()=>inputRef.current?.focus({preventScroll:true}));
    return ()=>cancelAnimationFrame(id);
  },[open,inputRef]);
  useEffect(()=>{
    if(!open || results!==null || error)return;
    const controller=new AbortController();
    fetch("/api/search-index",{signal:controller.signal}).then(async response=>{
      if(!response.ok)throw Error("Search index unavailable");
      const data:unknown=await response.json();
      if(!Array.isArray(data)||!data.every(item=>item&&typeof item==="object"&&typeof item.href==="string"&&typeof item.title==="string"&&typeof item.category==="string"&&typeof item.kind==="string"))
        throw Error("Invalid search index");
      setResults(data as SearchResult[]);
    }).catch(()=>{if(!controller.signal.aborted)setError(true);});
    return ()=>controller.abort();
  },[open,results,error]);
  const words=fold(query).split(/\s+/).filter(Boolean);
  const ranked=(results??[]).filter(item=>{
    if(!words.length)return item.featured;
    const hay=fold(item.title+" "+item.description+" "+item.category);
    return words.every(word=>hay.includes(word));
  }).sort((a,b)=>{
    const score=(item:SearchResult)=> (item.kind==="product"?12:0)+(item.featured?5:0)+(words.length?(fold(item.title).startsWith(words[0])?10:0):0);
    return score(b)-score(a);
  }).slice(0,8);
  const choose=(value:string)=>{setQuery(value);inputRef.current?.focus({preventScroll:true});};
  return <div className="container premium-search-content">
    <div className="premium-search-head">
      <div><p className="premium-search-kicker">TÌM KIẾM NHANH</p><h2 id="premium-search-title">Bạn đang tìm gì?</h2></div>
      <button type="button" className="premium-search-close" onClick={onClose} aria-label="Đóng bảng tìm kiếm"><X size={22}/></button>
    </div>
    <div className="premium-search-field"><Search size={22} aria-hidden="true"/>
      <input ref={inputRef} type="search" value={query} aria-label="Tìm cây giống, bài viết và kỹ thuật" autoComplete="off" placeholder="Tên giống, kỹ thuật trồng, chăm sóc…" onChange={event=>setQuery(event.target.value)} aria-controls="premium-search-results" onKeyDown={event=>{if(event.key==="Enter"&&ranked[0]){event.preventDefault();window.dispatchEvent(new CustomEvent("storefront:navigation-start",{detail:{href:ranked[0].href}}));onNavigate();router.push(ranked[0].href);}}}/>
      {query&&<button type="button" onClick={()=>choose("")} aria-label="Xóa từ khóa"><X size={18}/></button>}
    </div>
    {!query&&<div className="premium-search-suggestions"><p><Lightbulb size={15} aria-hidden="true"/> Gợi ý từ nhà vườn</p><div>{suggestions.map(item=><button type="button" key={item} onClick={()=>choose(item)}>{item}</button>)}</div></div>}
    <div className="premium-search-results" id="premium-search-results">
      <div className="premium-search-result-heading"><strong>{query?"Kết quả tìm kiếm":"Khám phá nổi bật"}</strong><span role="status" aria-live="polite">{results===null?(error?"Không khả dụng":"Đang tải…"):`${ranked.length} kết quả`}</span></div>
      {!error&&results===null&&<div className="premium-search-loading-rows" aria-hidden="true">{Array.from({length:4},(_,index)=><span className="page-skeleton-shape" key={index} style={{animationDelay:index*75+"ms"}}/>)}</div>}
      {error&&<p role="status" className="premium-search-empty">Không tải được kết quả. <button type="button" className="premium-link" onClick={()=>setError(false)}>Thử lại</button> hoặc xem <Link href="/cua-hang" onClick={onNavigate}>danh mục cây giống</Link> và <Link href="/kien-thuc" onClick={onNavigate}>bài viết</Link>.</p>}
      {results!==null&&ranked.length===0&&<p className="premium-search-empty">Chưa tìm thấy nội dung phù hợp. Hãy thử tên giống hoặc từ khóa khác.</p>}
      {ranked.length>0&&<ul className="premium-search-list">{ranked.map(item=><li key={item.href}><Link prefetch={false} href={item.href} onClick={onNavigate} className="premium-search-result">
        <span className="premium-search-result-photo">{item.image?<Image src={item.image} alt="" fill sizes="64px" loading="lazy"/>:<Search size={22} aria-hidden="true"/>}</span>
        <span className="premium-search-result-copy"><small>{item.category}</small><strong>{item.title}</strong><span>{item.description}</span></span><ArrowRight size={18} aria-hidden="true"/>
      </Link></li>)}</ul>}
    </div>
    <div className="premium-search-foot"><Link prefetch={false} href="/cua-hang" onClick={onNavigate}>Xem tất cả cây giống <ArrowRight size={16}/></Link><Link prefetch={false} href="/kien-thuc" onClick={onNavigate}>Kiến thức nhà vườn <ArrowRight size={16}/></Link></div>
  </div>;
}
