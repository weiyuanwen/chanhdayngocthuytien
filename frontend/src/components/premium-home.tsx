"use client";

import Image from "next/image";
import { useEffect, useRef, useState } from "react";
import { ArrowLeft, ArrowRight, ChevronDown, Menu, X, Phone, Search, Play, MapPin } from "lucide-react";

const source = "https://chanhdayngocthuytien.vn";
const groups = [
  { label: "Cây giống", links: [["NTT ONE", "#products"], ["NTT GOLD", "#products"], ["Đài Nông 1", "#products"], ["SUMMIT", "#products"]], extra: [["So sánh các giống", "#products"], ["Tính số cây cần trồng", "#calculator"]] },
  { label: "Vườn ươm", links: [["Năng lực sản xuất", "#about"], ["Hành trình cây giống", "#journey"]], extra: [["Giới thiệu công ty", source + "/gioi-thieu/"], ["Địa chỉ vườn ươm", "#contact"]] },
  { label: "Kỹ thuật", links: [["Video kỹ thuật", "#videos"], ["Kiến thức nhà vườn", "#journal"]], extra: [["Hỗ trợ kỹ thuật", "tel:0966926778"]] },
  { label: "Hỗ trợ", links: [["Tư vấn chọn giống", "#calculator"], ["Liên hệ", "#contact"]], extra: [["Vận chuyển", source + "/giao-hang-van-chuyen/"], ["Đổi trả", source + "/chinh-sach-doi-tra-hang/"]] },
];

export function PremiumHeader() {
  const [active, setActive] = useState<number | null>(null);
  const [mobile, setMobile] = useState(false);
  const header = useRef<HTMLElement>(null);
  const trigger = useRef<HTMLButtonElement | null>(null);
  const expanded = mobile || active !== null;
  function close(restore = false) {
    setActive(null); setMobile(false);
    if (restore) trigger.current?.focus();
  }
  useEffect(() => {
    if (!expanded) return;
    function key(e: KeyboardEvent) { if (e.key === "Escape") { setActive(null); setMobile(false); trigger.current?.focus(); } }
    function outside(e: PointerEvent) { if (!header.current?.contains(e.target as Node)) { setActive(null); setMobile(false); } }
    const mq = window.matchMedia("(max-width: 1200px)");
    const reset = () => { setActive(null); setMobile(false); };
    document.addEventListener("keydown", key); document.addEventListener("pointerdown", outside); mq.addEventListener("change", reset);
    return () => { document.removeEventListener("keydown", key); document.removeEventListener("pointerdown", outside); mq.removeEventListener("change", reset); };
  }, [expanded]);
  return <>
    <a className="premium-skip" href="#home">Bỏ qua điều hướng</a>
    <header ref={header} className={"premium-header" + (expanded ? " is-open" : "")}>
      <div className="container premium-nav">
        <a href="#home" className="premium-brand" onClick={() => close()}><Image src="/images/logo-ngoc-thuy-tien.png" alt="" width={46} height={46}/><span><strong>NGỌC THỦY TIÊN</strong><small>CÂY GIỐNG CHANH DÂY</small></span></a>
        <nav aria-label="Điều hướng chính" className="premium-nav-links">
          {groups.map((g, i) => <button key={g.label} type="button" aria-expanded={active === i && !mobile} aria-controls="premium-mega" onMouseEnter={() => { if (active !== null) setActive(i); }} onClick={e => { trigger.current=e.currentTarget; setActive(active === i ? null : i); }}>{g.label}</button>)}
          <a href="#contact" onClick={() => close()}>Liên hệ</a>
        </nav>
        <div className="premium-nav-actions">
          <a className="premium-icon" href="#products" aria-label="Tìm cây giống" onClick={() => close()}><Search size={21}/></a>
          <a className="premium-nav-phone" href="tel:0987358181">Tư vấn chọn giống</a>
          <button type="button" className="premium-icon premium-menu-toggle" aria-expanded={mobile} aria-controls="premium-mobile-nav" aria-label={mobile ? "Đóng menu" : "Mở menu"} onClick={e => { trigger.current=e.currentTarget; setMobile(!mobile); setActive(null); }}>{mobile ? <X size={23}/> : <Menu size={23}/>}</button>
        </div>
      </div>
      <div id="premium-mega" className={"premium-mega" + (active !== null && !mobile ? " is-expanded" : "")} inert={active === null || mobile}><div className="premium-mega-clip">
        {active !== null && !mobile && <div className="container premium-mega-content"><div><p>Khám phá {groups[active].label.toLocaleLowerCase("vi")}</p>{groups[active].links.map(([name, href]) => <a key={name} href={href} onClick={() => close()}>{name}</a>)}</div><div><p>Thông tin hữu ích</p>{groups[active].extra.map(([name, href]) => <a key={name} href={href} onClick={() => close()}>{name}</a>)}</div><aside><p>Chọn đúng giống cho vườn của bạn.</p><a href="tel:0987358181"><Phone size={17}/> 0987 35 81 81</a></aside></div>}
      </div></div>
      <div id="premium-mobile-nav" className={"premium-mega premium-mobile-nav" + (mobile ? " is-expanded" : "")} inert={!mobile}><div className="premium-mega-clip"><nav className="container premium-mobile-list" aria-label="Menu mobile">
        {groups.map((g,i) => <div key={g.label}><button aria-expanded={active===i} onClick={() => setActive(active===i?null:i)}>{g.label}<ChevronDown size={20}/></button><div className={"premium-mobile-sub"+(active===i?" is-expanded":"")} inert={active!==i}><div>{[...g.links,...g.extra].map(([name,href])=><a key={name} href={href} onClick={()=>close()}>{name}</a>)}</div></div></div>)}
        <a href="#contact" onClick={()=>close()}>Liên hệ</a>
      </nav></div></div>
    </header>
    <div aria-hidden="true" className={"premium-nav-shade"+(expanded?" is-visible":"")} onClick={()=>close(true)}/>
  </>;
}

export function PremiumHero() {
  return <>
    <section className="premium-hero" id="home" tabIndex={-1}>
      <div className="premium-hero-copy">
        <p className="premium-kicker">CÂY GIỐNG CHANH DÂY · GIA LAI</p>
        <h1>Giống tốt.<br/><span>Vững mùa vụ.</span></h1>
        <p className="premium-hero-lead">Chọn cây giống chanh dây phù hợp với đất, khí hậu và mục tiêu của vườn bạn. Từ vườn ươm Ngọc Thủy Tiên đến ngày xuống giống.</p>
        <div className="premium-actions"><a className="premium-primary" href="#products">Khám phá cây giống</a><a className="premium-link" href="tel:0987358181">Tư vấn chọn giống</a></div>
        <p className="premium-hero-note">Hỗ trợ kỹ thuật sau trồng · <a href={source+"/chinh-sach-doi-tra-hang/"}>Chính sách đổi trả</a></p>
      </div>
      <div className="premium-hero-photo"><Image src="/images/nursery/nursery.jpg" alt="Vườn ươm cây giống chanh dây Ngọc Thủy Tiên tại Gia Lai" fill sizes="(max-width: 700px) 100vw, 52vw" preload fetchPriority="high"/><span className="premium-photo-label">CHƯ SÊ · GIA LAI</span><a className="premium-video-link" href="#videos"><Play size={16}/> Xem video kỹ thuật</a></div>
    </section>
    <section className="premium-proof" id="about" aria-label="Năng lực và chính sách"><div className="container premium-proof-grid">
      <div><strong>5.000+ m²</strong><span>Diện tích vườn ươm</span><a href={source+"/gioi-thieu/"}>Thông tin công ty</a></div>
      <div><strong>~1 triệu cây</strong><span>Cung ứng mỗi năm</span><a href={source+"/gioi-thieu/"}>Thông tin công ty</a></div>
      <div><strong>Gửi bù cây hư hại</strong><span>Thông báo trong 24 giờ</span><a href={source+"/chinh-sach-doi-tra-hang/"}>Xem điều kiện</a></div>
      <div><strong>Hỗ trợ kỹ thuật</strong><span>Trước và sau khi trồng</span><a href="tel:0966926778">0966 92 6778</a></div>
    </div></section>
  </>;
}

const chapters = [
  {title:"Từ vườn ươm",copy:"Tham khảo nguồn giống và điều kiện canh tác trước khi đặt cây.",image:"nursery.jpg",alt:"Các luống cây giống tại vườn ươm"},
  {title:"Chọn cây phù hợp",copy:"Đối chiếu đặc điểm giống với thổ nhưỡng, khí hậu và mục tiêu của nhà vườn.",image:"ntt-one.jpg",alt:"Cây giống NTT ONE"},
  {title:"Đồng hành tại vườn",copy:"Đội ngũ kỹ thuật hỗ trợ nhà vườn chuẩn bị đất, chăm sóc và theo dõi cây.",image:"support.jpg",alt:"Tư liệu hỗ trợ nhà vườn do doanh nghiệp công bố"},
];

export function NurseryJourney() {
  const [chapter,setChapter]=useState(0);
  const area=useRef<HTMLElement>(null);
  const video=useRef<HTMLVideoElement>(null);
  const videoUrl=process.env.NEXT_PUBLIC_NURSERY_VIDEO_URL;
  useEffect(()=>{
    const element=area.current;
    if(!element)return;
    const reduced=window.matchMedia("(prefers-reduced-motion: reduce)");
    const desktop=window.matchMedia("(min-width: 901px)");
    let frame=0;
    const update=()=>{
      if(!desktop.matches||reduced.matches)return;
      const rect=element.getBoundingClientRect();
      const range=Math.max(1,rect.height-window.innerHeight);
      const progress=Math.min(1,Math.max(0,-rect.top/range));
      setChapter(Math.min(chapters.length-1,Math.floor(progress*chapters.length)));
      const v=video.current;if(v&&Number.isFinite(v.duration)&&v.duration>0&&!v.seeking)v.currentTime=progress*Math.max(0,v.duration-.08);
    };
    const onScroll=()=>{cancelAnimationFrame(frame);frame=requestAnimationFrame(update)};
    window.addEventListener("scroll",onScroll,{passive:true});window.addEventListener("resize",onScroll);onScroll();
    return()=>{cancelAnimationFrame(frame);window.removeEventListener("scroll",onScroll);window.removeEventListener("resize",onScroll)};
  },[]);
  return <section className="premium-journey" id="journey" ref={area}><div className="premium-journey-stage container">
    <div className="premium-journey-copy"><p className="premium-kicker">TỪ GIỐNG ĐẾN MÙA VỤ</p><h2>{chapters[chapter].title}.</h2><p>{chapters[chapter].copy}</p><div className="premium-chapters" role="group" aria-label="Các bước"><button type="button" aria-label="Cảnh trước" onClick={()=>setChapter(n=>(n+chapters.length-1)%chapters.length)}><ArrowLeft size={20}/></button><span>0{chapter+1} / 0{chapters.length}</span><button type="button" aria-label="Cảnh tiếp" onClick={()=>setChapter(n=>(n+1)%chapters.length)}><ArrowRight size={20}/></button></div><a className="premium-link" href="tel:0966926778">Trao đổi với kỹ thuật viên</a></div>
    <div className="premium-journey-media">{chapters.map((c,i)=><Image key={c.image} className={chapter===i?"is-active":""} src={"/images/nursery/"+c.image} fill sizes="(max-width: 900px) 100vw, 58vw" alt={c.alt} aria-hidden={chapter!==i}/>)}{videoUrl&&<video ref={video} src={videoUrl} muted playsInline preload="metadata" aria-label="Hành trình cây giống"/>}</div>
  </div></section>;
}

export function PlantCalculator({onConsult}:{onConsult:()=>void}) {
  const [area,setArea]=useState("1");
  const [unit,setUnit]=useState("ha");
  const [row,setRow]=useState("3");
  const [plant,setPlant]=useState("3");
  const [reserve,setReserve]=useState("5");
  const valid=[area,row,plant].every(x=>Number.isFinite(Number(x))&&Number(x)>0);
  const result=valid?Math.ceil(Math.floor(Number(area)*(unit==="ha"?10000:1)/(Number(row)*Number(plant)))*(1+Number(reserve)/100)):0;
  return <section className="premium-calculator container" id="calculator"><div><p className="premium-kicker">LẬP KẾ HOẠCH VƯỜN</p><h2>Vườn bạn cần bao nhiêu cây?</h2><p>Tính số lượng dự kiến trước khi trao đổi với đội ngũ kỹ thuật. Khoảng cách trồng cần được xác nhận phù hợp từng vùng.</p></div><div className="premium-calc-form"><div className="premium-calc-grid"><label>Diện tích<input type="number" min=".01" value={area} onChange={e=>setArea(e.target.value)}/></label><label>Đơn vị<select value={unit} onChange={e=>setUnit(e.target.value)}><option value="ha">Hecta</option><option value="m2">m²</option></select></label><label>Khoảng cách hàng (m)<input type="number" min=".1" value={row} onChange={e=>setRow(e.target.value)}/></label><label>Khoảng cách cây (m)<input type="number" min=".1" value={plant} onChange={e=>setPlant(e.target.value)}/></label><label>Cây dự phòng<select value={reserve} onChange={e=>setReserve(e.target.value)}>{[0,5,10,15].map(n=><option key={n} value={n}>{n}%</option>)}</select></label></div><div className="premium-calc-result"><span>Số cây dự kiến</span><strong>{valid?result.toLocaleString("vi-VN"):"—"} cây</strong><small>Chưa trừ đường đi và phần diện tích không trồng.</small></div><button className="premium-primary" disabled={!valid} onClick={onConsult}>Tư vấn và nhận báo giá</button></div></section>;
}

export function CompanyMap({src}:{src:string}) {
  const [open,setOpen]=useState(false);
  const url="https://www.google.com/maps/search/?api=1&query="+encodeURIComponent("Công ty TNHH SX & TM Ngọc Thủy Tiên Chư Sê Gia Lai");
  return <div className="premium-map"><div className="premium-map-frame">{open?<iframe src={src} title="Bản đồ vị trí Công ty TNHH SX & TM Ngọc Thủy Tiên" allowFullScreen referrerPolicy="strict-origin-when-cross-origin"/>:<div><MapPin size={25}/><b>Vườn ươm tại Chư Sê</b><span>Thôn Hăngring, Gia Lai</span><button onClick={()=>setOpen(true)}>Hiện Google Maps</button></div>}</div><a href={url} target="_blank" rel="noreferrer">Mở Google Maps</a><p className="premium-map-hint">Nếu bản đồ tải chậm, mở Google Maps để xem vị trí công ty.</p></div>;
}
