"use client";
import { estimateGarden,gardenPlanHref } from "@/lib/garden-plan";
import Link from "next/link";
import { useEffect,useRef,useState } from "react";
import { MapPin,Navigation } from "lucide-react";

export function PlantCalculator({onConsult}:{onConsult:()=>void}) {
  const [area,setArea]=useState("1");
  const [unit,setUnit]=useState("ha");
  const [row,setRow]=useState("3");
  const [plant,setPlant]=useState("3");
  const [reserve,setReserve]=useState("5");
  const plan={area,unit,row,plant,reserve};
  const estimate=estimateGarden(plan);
  const result=estimate?.total??0;
  const canConsult=!!estimate;
  return <section className="premium-calculator container" id="tinh-so-luong-cay"><div><p className="premium-kicker">LẬP KẾ HOẠCH VƯỜN</p><h2>Vườn bạn cần bao nhiêu cây?</h2><p>Tính số lượng dự kiến trước khi trao đổi với đội ngũ kỹ thuật. Khoảng cách trồng cần được xác nhận phù hợp từng vùng.</p></div><div className="premium-calc-form"><div className="premium-calc-grid"><label>Diện tích<input type="number" min=".01" value={area} onChange={e=>setArea(e.target.value)}/></label><label>Đơn vị<select value={unit} onChange={e=>setUnit(e.target.value)}><option value="ha">Hecta</option><option value="m2">m²</option></select></label><label>Khoảng cách hàng (m)<input type="number" min=".1" value={row} onChange={e=>setRow(e.target.value)}/></label><label>Khoảng cách cây (m)<input type="number" min=".1" value={plant} onChange={e=>setPlant(e.target.value)}/></label><label>Cây dự phòng<select value={reserve} onChange={e=>setReserve(e.target.value)}>{[0,5,10,15].map(n=><option key={n} value={n}>{n}%</option>)}</select></label></div><div className="premium-calc-result" aria-live="polite"><span>Số cây dự kiến</span><strong>{canConsult?result.toLocaleString("vi-VN"):"—"} cây</strong>{estimate&&<small>{estimate.base.toLocaleString("vi-VN")} cây trồng + {estimate.reserve.toLocaleString("vi-VN")} cây dự phòng</small>}<small>Chưa trừ đường đi và phần diện tích không trồng.</small></div><div className="garden-plan-actions">{canConsult?<Link prefetch={false} className="premium-primary" href={gardenPlanHref(plan)}>Gửi kế hoạch để nhận tư vấn</Link>:<button className="premium-primary" disabled>Gửi kế hoạch để nhận tư vấn</button>}<button type="button" className="premium-link" onClick={onConsult}>Gọi tư vấn trực tiếp</button></div></div></section>;
}

export function CompanyMap({src}:{src:string}) {
  const [requested,setRequested]=useState(false);
  const [loaded,setLoaded]=useState(false);
  const frame=useRef<HTMLDivElement>(null);
  const url="https://www.google.com/maps/dir/?api=1&destination="+encodeURIComponent("Công ty TNHH SX & TM Ngọc Thủy Tiên, Chư Sê, Gia Lai");
  useEffect(()=>{
    const element=frame.current;
    if(!element)return;
    if(!("IntersectionObserver" in window)){const task=requestAnimationFrame(()=>setRequested(true));return()=>cancelAnimationFrame(task);}
    const observer=new IntersectionObserver(entries=>{
      if(entries.some(entry=>entry.isIntersecting)){setRequested(true);observer.disconnect();}
    },{rootMargin:element.closest(".storefront-page")?"200px 0px":"1000px 0px",threshold:0});
    observer.observe(element);
    return()=>observer.disconnect();
  },[]);
  return <section className="nursery-location" aria-labelledby="nursery-location-title">
    <div className="nursery-location-copy">
      <span className="nursery-location-kicker"><MapPin size={17} aria-hidden="true"/> GHÉ THĂM VƯỜN ƯƠM</span>
      <h3 id="nursery-location-title">Gặp chúng tôi tại Gia Lai.</h3>
      <p>Thôn Hăngring, xã Chư Sê, tỉnh Gia Lai</p>
      <a className="nursery-directions" href={url} target="_blank" rel="noopener noreferrer"><Navigation size={18} aria-hidden="true"/> Chỉ đường đến vườn ươm</a>
    </div>
    <div ref={frame} className="nursery-location-map">
      {!loaded&&<div className="nursery-map-placeholder" aria-hidden="true"><MapPin size={26}/><span>Vườn ươm Ngọc Thủy Tiên</span><small>{requested?"Đang tải bản đồ…":"Chư Sê, Gia Lai"}</small></div>}
      {requested&&<iframe src={src} className={loaded?"is-loaded":""} title="Bản đồ vị trí Công ty TNHH SX & TM Ngọc Thủy Tiên" allowFullScreen referrerPolicy="strict-origin-when-cross-origin" onLoad={()=>setLoaded(true)}/>}
    </div>
  </section>;
}
