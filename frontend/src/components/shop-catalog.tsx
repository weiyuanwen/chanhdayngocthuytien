"use client";
import {useState,useSyncExternalStore} from "react";
import Link from "next/link";
import {ProductMedia} from "./product-media";
import {ArrowRight,Search,SlidersHorizontal} from "lucide-react";
import {useCatalog} from "./commerce-cart";
type Item={slug:string;title:string;image:string;sku:string;summary:string;price:number};
const money=(n:number)=>new Intl.NumberFormat("vi-VN").format(n)+" ₫";
const fold=(v:string)=>v.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g,"").replace(/đ/g,"d");
const subscribeReady=()=>()=>{};
const clientReady=()=>true;
const serverReady=()=>false;
export function ShopCatalog({products}:{products:Item[]}){
  const {rows,failed,retry}=useCatalog();
  const ready=useSyncExternalStore(subscribeReady,clientReady,serverReady);
  const [query,setQuery]=useState(""),[sort,setSort]=useState("default"),[selected,setSelected]=useState<string[]>([]);
  const items=products.map(p=>{const live=rows?.find(r=>r.slug===p.slug.replace(/^giong-/,""));return {...p,price:live?.price??p.price,available:!rows||!!live,live:!!live};});
  const visible=items.filter(p=>fold(p.title+" "+p.sku).includes(fold(query.trim()))).sort((a,b)=>sort==="asc"?a.price-b.price:sort==="desc"?b.price-a.price:0);
  const compare=items.filter(p=>selected.includes(p.slug));
  return <section aria-label="Danh mục cây giống" className="shop-catalog" data-catalog-state={rows?"ready":failed?"error":"loading"}>
    <div className="shop-toolbar"><div className="store-search"><Search size={20} aria-hidden="true"/><label><span className="sr-only">Tìm tên giống</span><input type="search" disabled={!ready} value={query} placeholder="Tìm tên giống…" onChange={e=>setQuery(e.target.value)}/></label><span role="status">{visible.length} giống</span></div><label className="shop-sort"><SlidersHorizontal size={17} aria-hidden="true"/><span className="sr-only">Sắp xếp giống</span><select disabled={!ready} value={sort} onChange={e=>setSort(e.target.value)}><option value="default">Thứ tự mặc định</option><option value="asc">Giá thấp đến cao</option><option value="desc">Giá cao đến thấp</option></select></label></div>
    <p className="shop-catalog-status">{failed?<>Chưa kết nối được giá hiện tại. Đang hiển thị giá tham khảo. <button type="button" className="premium-link" onClick={retry}>Thử lại</button></>:rows?"Giá lấy từ danh mục đang hoạt động.":"Giá tham khảo · đang kiểm tra giá hiện tại."}</p>
    <div className="store-products">{visible.map((p,index)=><article className="store-product-card" key={p.slug}><Link prefetch={false} className="store-product-photo" href={"/"+p.slug} aria-label={"Xem "+p.title}>{p.image&&<ProductMedia src={p.image} alt="" eager={index===0} sizes="(max-width:540px) 70vw,(max-width:1000px) 35vw, 230px"/>}</Link><div><small>{p.sku}</small><h2><Link prefetch={false} href={"/"+p.slug}>{p.title}</Link></h2><p>{p.summary}</p><div className="store-list-price">{p.available?<><strong>{money(p.price)}</strong><small>/ thùng{!p.live?" · tham khảo":""}</small></>:<span>Liên hệ về tình trạng giống</span>}</div><Link prefetch={false} className="store-card-link" href={"/"+p.slug}>Khám phá giống <ArrowRight size={18} aria-hidden="true"/></Link><label className="shop-compare-check"><input type="checkbox" disabled={!ready} checked={selected.includes(p.slug)} onChange={e=>setSelected(v=>e.target.checked?[...v,p.slug]:v.filter(s=>s!==p.slug))}/> So sánh giống</label></div></article>)}</div>
    {!visible.length&&<div className="store-empty"><p>Không tìm thấy giống phù hợp.</p><button className="premium-link" onClick={()=>setQuery("")}>Xem tất cả giống</button></div>}
    {compare.length>0&&<section className="shop-comparison" aria-label="So sánh giống đã chọn"><div className="shop-comparison-head"><h2>So sánh {compare.length} giống</h2><button className="premium-link" onClick={()=>setSelected([])}>Bỏ chọn</button></div>{compare.length===1&&<p>Chọn thêm một giống để đối chiếu.</p>}<div className="shop-comparison-grid">{compare.map(p=><div key={p.slug}><h3>{p.title}</h3><strong>{p.available?money(p.price)+" / thùng":"Liên hệ tư vấn"}</strong><p>{p.summary}</p><Link prefetch={false} className="premium-link" href={"/"+p.slug}>Xem đặc tính đầy đủ</Link></div>)}</div><p className="store-muted">Thông tin để tham khảo khi chọn giống. Kết quả canh tác phụ thuộc điều kiện thực tế của vườn.</p></section>}
  </section>;
}
