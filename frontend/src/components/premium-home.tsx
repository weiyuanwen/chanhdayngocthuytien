"use client";
import { estimateGarden,gardenPlanHref } from "@/lib/garden-plan";
import { HeroBackgroundVideo } from "@/components/hero-background-video";
import Image from "next/image";
import Link from "next/link";
import { useEffect,useRef,useState } from "react";
import { Play,MapPin,Navigation } from "lucide-react";

export function PremiumHero() {
  return <>
    <section className="premium-hero" id="home" tabIndex={-1}>
      <div className="premium-hero-copy">
        <p className="premium-kicker">CÂY GIỐNG CHANH DÂY · GIA LAI</p>
        <h1>Giống tốt.<br/><span>Vững mùa vụ.</span></h1>
        <p className="premium-hero-lead">Chọn cây giống chanh dây phù hợp với đất, khí hậu và mục tiêu của vườn bạn. Từ vườn ươm Ngọc Thủy Tiên đến ngày xuống giống.</p>
        <div className="premium-actions"><a className="premium-primary" href="#products">Khám phá cây giống</a><a className="premium-link" href="tel:0987358181">Tư vấn chọn giống</a></div>
        <p className="premium-hero-note">Hỗ trợ kỹ thuật sau trồng · <Link prefetch={false} href="/chinh-sach-doi-tra-hang">Chính sách đổi trả</Link></p>
      </div>
      <div className="premium-hero-photo">{/* Pre-generated AVIF and WebP eliminate runtime image transformation for LCP. */}
        <picture><source type="image/avif" srcSet="/images/nursery/nursery-480.avif 480w, /images/nursery/nursery-800.avif 800w, /images/nursery/nursery-1200.avif 1200w, /images/nursery/nursery-1600.avif 1600w" sizes="(max-width: 640px) 100vw, 51vw"/>
        <img src="/images/nursery/nursery-800.webp" srcSet="/images/nursery/nursery-480.webp 480w, /images/nursery/nursery-800.webp 800w, /images/nursery/nursery-1200.webp 1200w, /images/nursery/nursery-1600.webp 1600w" sizes="(max-width: 640px) 100vw, 51vw" alt="Vườn ươm cây giống chanh dây Ngọc Thủy Tiên tại Gia Lai" width={800} height={600} fetchPriority="high" decoding="async"/></picture><HeroBackgroundVideo/><span className="premium-photo-label">CHƯ SÊ · GIA LAI</span><a className="premium-video-link" href="#videos"><Play size={16}/> Xem video kỹ thuật</a></div>
    </section>
    <section className="premium-proof" id="about" aria-label="Năng lực và chính sách"><div className="container premium-proof-grid">
      <div><strong>5.000+ m²</strong><span>Diện tích vườn ươm</span><Link prefetch={false} href="/gioi-thieu">Thông tin công ty</Link></div>
      <div><strong>~1 triệu cây</strong><span>Cung ứng mỗi năm</span><Link prefetch={false} href="/gioi-thieu">Thông tin công ty</Link></div>
      <div><strong>Gửi bù cây hư hại</strong><span>Thông báo trong 24 giờ</span><Link prefetch={false} href="/chinh-sach-doi-tra-hang">Xem điều kiện</Link></div>
      <div><strong>Hỗ trợ kỹ thuật</strong><span>Trước và sau khi trồng</span><a href="tel:0966926778">0966 92 6778</a></div>
    </div></section>
  </>;
}

export function NurseryJourney() {
  return (
    <section className="premium-journey premium-journey-video" id="journey">
      <div className="premium-journey-stage container">
        <div className="premium-journey-copy">
          <p className="premium-kicker">TỪ GIỐNG ĐẾN MÙA VỤ</p>
          <h2>Từ vườn ươm.</h2>
          <p>Tham khảo nguồn giống và điều kiện canh tác trước khi đặt cây.</p>
          <a className="premium-link" href="tel:0966926778">Trao đổi với kỹ thuật viên</a>
        </div>
        <div className="premium-journey-media">
          <Image src="/images/nursery/nursery.jpg" fill sizes="(max-width: 900px) 100vw, 58vw" alt="Các luống cây giống tại vườn ươm" />
          <HeroBackgroundVideo src="/videos/tu-vuon-uom.mp4" />
        </div>
      </div>
    </section>
  );
}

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
  return <section className="premium-calculator container" id="calculator"><div><p className="premium-kicker">LẬP KẾ HOẠCH VƯỜN</p><h2>Vườn bạn cần bao nhiêu cây?</h2><p>Tính số lượng dự kiến trước khi trao đổi với đội ngũ kỹ thuật. Khoảng cách trồng cần được xác nhận phù hợp từng vùng.</p></div><div className="premium-calc-form"><div className="premium-calc-grid"><label>Diện tích<input type="number" min=".01" value={area} onChange={e=>setArea(e.target.value)}/></label><label>Đơn vị<select value={unit} onChange={e=>setUnit(e.target.value)}><option value="ha">Hecta</option><option value="m2">m²</option></select></label><label>Khoảng cách hàng (m)<input type="number" min=".1" value={row} onChange={e=>setRow(e.target.value)}/></label><label>Khoảng cách cây (m)<input type="number" min=".1" value={plant} onChange={e=>setPlant(e.target.value)}/></label><label>Cây dự phòng<select value={reserve} onChange={e=>setReserve(e.target.value)}>{[0,5,10,15].map(n=><option key={n} value={n}>{n}%</option>)}</select></label></div><div className="premium-calc-result" aria-live="polite"><span>Số cây dự kiến</span><strong>{canConsult?result.toLocaleString("vi-VN"):"—"} cây</strong>{estimate&&<small>{estimate.base.toLocaleString("vi-VN")} cây trồng + {estimate.reserve.toLocaleString("vi-VN")} cây dự phòng</small>}<small>Chưa trừ đường đi và phần diện tích không trồng.</small></div><div className="garden-plan-actions">{canConsult?<Link prefetch={false} className="premium-primary" href={gardenPlanHref(plan)}>Gửi kế hoạch để nhận tư vấn</Link>:<button className="premium-primary" disabled>Gửi kế hoạch để nhận tư vấn</button>}<button type="button" className="premium-link" onClick={onConsult}>Gọi tư vấn trực tiếp</button></div></div></section>;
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
