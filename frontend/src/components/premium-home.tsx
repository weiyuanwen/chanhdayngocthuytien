"use client";

import Image from "next/image";
import Link from "next/link";
import { useEffect, useLayoutEffect, useRef, useState } from "react";
import { ArrowLeft, ArrowRight, ChevronDown, Menu, X, Phone, Search, Play, MapPin, Navigation, Calculator, Headphones } from "lucide-react";

const source = "";
const groups = [
  { label: "Cây giống", links: [["NTT ONE", "/giong-chanh-day-ntt-one"], ["NTT GOLD", "/giong-chanh-day-ntt-gold"], ["Đài Nông 1", "/giong-chanh-day-dai-nong-1"], ["SUMMIT", "/giong-chanh-day-summit"]], extra: [["Tất cả cây giống", "/cua-hang"], ["Thông tin 4 dòng giống", "/landing-page-4-loai-giong"], ["Giỏ hàng", "/gio-hang"], ["So sánh các giống", "#compare"], ["Tính số cây cần trồng", "#calculator"]] },
  { label: "Vườn ươm", links: [["Năng lực sản xuất", "#about"], ["Hành trình cây giống", "#journey"]], extra: [["Giới thiệu công ty", source + "/gioi-thieu/"], ["Địa chỉ vườn ươm", "/lien-he"], ["Khu vực cung ứng", "/khu-vuc"]] },
  { label: "Kỹ thuật", links: [["Video kỹ thuật", "/video-ky-thuat"], ["Kiến thức nhà vườn", "/kien-thuc"]], extra: [["Bán giống theo khu vực", "/category/ban-giong-chanh-day"], ["Hỗ trợ kỹ thuật", "tel:0966926778"]] },
  { label: "Hỗ trợ", links: [["Tư vấn chọn giống", "#calculator"], ["Liên hệ", "/lien-he"]], extra: [["Vận chuyển", source + "/giao-hang-van-chuyen/"], ["Đổi trả", source + "/chinh-sach-doi-tra-hang/"], ["Hỗ trợ đơn hàng", "/tai-khoan"]] },
];

export function PremiumHeader({home = true, onCatalogNavigate}: {home?: boolean;onCatalogNavigate?:(href:string)=>void}) {
  const [active, setActive] = useState<number | null>(null);
  const [lastDesktop, setLastDesktop] = useState(0);
  const [mobile, setMobile] = useState(false);
  const [mobileGroup, setMobileGroup] = useState<number | null>(null);
  const [discoveryReady, setDiscoveryReady] = useState(false);
  const header = useRef<HTMLElement>(null);
  const trigger = useRef<HTMLButtonElement | null>(null);
  const hoverTimer = useRef<ReturnType<typeof setTimeout> | null>(null);
  const expanded = mobile || active !== null;
  const desktopOpen = active !== null && !mobile;

  function cancelHover() {
    if (hoverTimer.current !== null) clearTimeout(hoverTimer.current);
    hoverTimer.current = null;
  }
  function close(restore = false) {
    cancelHover();
    setActive(null); setMobile(false);
    if (restore) trigger.current?.focus({preventScroll:true});
  }
  function selectDesktop(index: number) {
    cancelHover(); setLastDesktop(index); setActive(index);
  }
  function route(href: string) {
    return !home && href.startsWith("#") ? "/" + href : href;
  }
  function navigateAnchor(event: React.MouseEvent<HTMLAnchorElement>, href: string) {
    close();
    if (home && href.startsWith("#") && !event.metaKey && !event.ctrlKey && !event.shiftKey && event.button===0) {
      if(href.startsWith("#product-")||href==="#compare")onCatalogNavigate?.(href);
      {
        event.preventDefault();
        // Unlock mobile scroll before navigating. Native scrolling retains user control.
        requestAnimationFrame(()=>{
          const target=document.getElementById(href.slice(1))??document.getElementById("products");
          if(!target)return;
          if (!target.hasAttribute("tabindex")) target.setAttribute("tabindex","-1");
          target.focus({preventScroll:true});
          const hash="#"+target.id;
          if(location.hash!==hash)history.pushState(null,"",hash);
          target.scrollIntoView({block:"start",behavior:"auto"});
        });
      }
    }
  }
  useEffect(() => {
    const mq = window.matchMedia("(max-width: 1200px)");
    const reset = () => { if(hoverTimer.current!==null)clearTimeout(hoverTimer.current); setActive(null); setMobile(false); setMobileGroup(null); };
    mq.addEventListener("change", reset);
    return () => { mq.removeEventListener("change", reset); if(hoverTimer.current!==null)clearTimeout(hoverTimer.current); };
  }, []);
  useLayoutEffect(() => {
    if (!mobile || !header.current) return;
    const element=header.current;
    const siblings=Array.from(element.parentElement?.children??[]).filter((node):node is HTMLElement=>node instanceof HTMLElement&&node!==element&&!node.classList.contains("premium-nav-shade"));
    const previous=siblings.map(node=>[node,node.inert] as const);
    for(const node of siblings)node.inert=true;
    trigger.current?.focus({preventScroll:true});
    return()=>{for(const [node,inert] of previous)node.inert=inert;};
  }, [mobile]);
  useEffect(() => {
    if (!expanded) return;
    function key(e: KeyboardEvent) {
      if(mobile&&e.key==="Tab"&&header.current){
        const items=Array.from(header.current.querySelectorAll<HTMLElement>("a[href],button:not([disabled])")).filter(node=>!node.closest("[inert]")&&node.getClientRects().length>0&&getComputedStyle(node).visibility==="visible");
        const first=items[0],last=items.at(-1);
        if(first&&last&&((e.shiftKey&&document.activeElement===first)||(!e.shiftKey&&document.activeElement===last))){e.preventDefault();(e.shiftKey?last:first).focus();return;}
      }
      if (e.key === "Escape") {
        e.preventDefault(); setActive(null); setMobile(false); trigger.current?.focus({preventScroll:true});
      }
    }
    function outside(e: PointerEvent) {
      if (!header.current?.contains(e.target as Node)) {
        setActive(null); setMobile(false);
      }
    }
    function focus(e: FocusEvent) {
      if (!header.current?.contains(e.target as Node)) { setActive(null); setMobile(false); }
    }
    document.addEventListener("keydown", key);
    document.addEventListener("pointerdown", outside);
    document.addEventListener("focusin", focus);
    return () => {
      document.removeEventListener("keydown", key);
      document.removeEventListener("pointerdown", outside);
      document.removeEventListener("focusin", focus);
    };
  }, [expanded,mobile]);
  const group=groups[lastDesktop];
  return <>
    <a className="premium-skip" href={home?"#home":"#article-content"}>Bỏ qua điều hướng</a>
    <header ref={header} className={"premium-header" + (expanded ? " is-open" : "")+(mobile?" is-mobile-open":"")} onPointerLeave={cancelHover}>
      <div className="container premium-nav">
        <Link prefetch={false} href={home?"#home":"/"} className="premium-brand" onClick={e=>navigateAnchor(e,"#home")}><Image src="/images/logo-ngoc-thuy-tien.png" alt="" width={62} height={62} sizes="(max-width: 767px) 62px, 43px" quality={75}/><span><strong>NGỌC THỦY TIÊN</strong><small>Giống tốt, mùa bội thu</small></span></Link>
        <nav aria-label="Điều hướng chính" className="premium-nav-links">
          {groups.map((g, i) => <button key={g.label} type="button" aria-expanded={active === i && !mobile} aria-controls="premium-mega" onPointerEnter={e => { if (e.pointerType==="mouse" && desktopOpen && active!==i) {cancelHover(); hoverTimer.current=setTimeout(()=>selectDesktop(i),90);} }} onPointerLeave={cancelHover} onClick={e => { trigger.current=e.currentTarget; if(active===i)close();else selectDesktop(i); }}>{g.label}</button>)}
          <Link prefetch={false} href="/lien-he" onClick={e=>navigateAnchor(e,"/lien-he")}>Liên hệ</Link>
        </nav>
        <div className="premium-nav-actions">
          <Link prefetch={false} className="premium-icon" href="/cua-hang" aria-label="Tìm cây giống" onClick={e=>navigateAnchor(e,"/cua-hang")}><Search size={21}/></Link>
          <a className="premium-nav-phone" href="tel:0987358181">Tư vấn chọn giống</a>
          <button type="button" className="premium-icon premium-menu-toggle" aria-expanded={mobile} aria-controls="premium-mobile-nav" aria-label={mobile ? "Đóng menu" : "Mở menu"} onClick={e => { trigger.current=e.currentTarget; if(mobile)close();else {setActive(null);setMobile(true);setDiscoveryReady(true);} }}><Menu className="premium-menu-open-icon" size={23}/><X className="premium-menu-close-icon" size={23}/></button>
        </div>
      </div>
      <div id="premium-mega" className={"premium-mega" + (desktopOpen ? " is-expanded" : "")} inert={!desktopOpen}><div className="premium-mega-clip">
        <div className="container premium-mega-content"><div><p>Khám phá {group.label.toLocaleLowerCase("vi")}</p>{group.links.map(([name, href]) => <Link prefetch={false} key={name} href={route(href)} onClick={e=>navigateAnchor(e,href)}>{name}</Link>)}</div><div><p>Thông tin hữu ích</p>{group.extra.map(([name, href]) => <Link prefetch={false} key={name} href={route(href)} onClick={e=>navigateAnchor(e,href)}>{name}</Link>)}</div><aside><p>Chọn đúng giống cho vườn của bạn.</p><a href="tel:0987358181"><Phone size={17}/> 0987 35 81 81</a></aside></div>
      </div></div>
      <div id="premium-mobile-nav" className={"premium-mega premium-mobile-nav" + (mobile ? " is-expanded" : "")} inert={!mobile}><div className="premium-mega-clip"><nav className="container premium-mobile-list" aria-label="Menu mobile">
        {groups.map((g,i) => <div key={g.label}><button type="button" aria-expanded={mobileGroup===i} aria-controls={"premium-mobile-group-"+i} onClick={() => setMobileGroup(current=>current===i?null:i)}>{g.label}<ChevronDown size={20}/></button><div id={"premium-mobile-group-"+i} className={"premium-mobile-sub"+(mobileGroup===i?" is-expanded":"")} inert={mobileGroup!==i}><div>{[...g.links,...g.extra].map(([name,href])=><Link prefetch={false} key={name} href={route(href)} onClick={e=>navigateAnchor(e,href)}>{name}</Link>)}</div></div></div>)}
        <Link prefetch={false} href="/lien-he" onClick={e=>navigateAnchor(e,"/lien-he")}>Liên hệ</Link>
        <section className="menu-discovery" aria-label="Khám phá và tiện ích nhà vườn">
          <p className="menu-discovery-kicker">BẮT ĐẦU MÙA VỤ MỚI</p>
          <Link prefetch={false} className="menu-discovery-feature" href="/cua-hang" onClick={e=>navigateAnchor(e,"/cua-hang")}>
            <span className="menu-discovery-photo">{discoveryReady&&<Image src="/images/nursery/nursery-800.webp" alt="" fill unoptimized sizes="(max-width: 640px) 90vw, 55vw" loading="lazy"/>}</span>
            <span className="menu-discovery-copy"><strong>Khởi đầu tốt từ giống tốt.</strong><span>Khám phá những giống chanh dây phù hợp với điều kiện canh tác của bạn.</span><span className="menu-discovery-cta">Khám phá cây giống <ArrowRight size={17} aria-hidden="true"/></span></span>
          </Link>
          <div className="menu-discovery-tools">
            <Link prefetch={false} href={route("#calculator")} onClick={e=>navigateAnchor(e,"#calculator")}><Calculator size={23} aria-hidden="true"/><span><strong>Tính số lượng cây</strong><small>Dự tính cho vườn của bạn</small></span></Link>
            <a href="tel:0987358181" onClick={()=>close(true)}><Headphones size={23} aria-hidden="true"/><span><strong>Tư vấn chọn giống</strong><small>0987 35 81 81</small></span></a>
          </div>
          <p className="menu-discovery-location"><MapPin size={16} aria-hidden="true"/> Chư Sê, Gia Lai — Việt Nam</p>
        </section>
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
        <p className="premium-hero-note">Hỗ trợ kỹ thuật sau trồng · <Link prefetch={false} href="/chinh-sach-doi-tra-hang">Chính sách đổi trả</Link></p>
      </div>
      <div className="premium-hero-photo">{/* Pre-generated AVIF and WebP eliminate runtime image transformation for LCP. */}
        <picture><source type="image/avif" srcSet="/images/nursery/nursery-480.avif 480w, /images/nursery/nursery-800.avif 800w, /images/nursery/nursery-1200.avif 1200w, /images/nursery/nursery-1600.avif 1600w" sizes="(max-width: 640px) 100vw, 51vw"/>
        <img src="/images/nursery/nursery-800.webp" srcSet="/images/nursery/nursery-480.webp 480w, /images/nursery/nursery-800.webp 800w, /images/nursery/nursery-1200.webp 1200w, /images/nursery/nursery-1600.webp 1600w" sizes="(max-width: 640px) 100vw, 51vw" alt="Vườn ươm cây giống chanh dây Ngọc Thủy Tiên tại Gia Lai" width={800} height={600} fetchPriority="high" decoding="async"/></picture><span className="premium-photo-label">CHƯ SÊ · GIA LAI</span><a className="premium-video-link" href="#videos"><Play size={16}/> Xem video kỹ thuật</a></div>
    </section>
    <section className="premium-proof" id="about" aria-label="Năng lực và chính sách"><div className="container premium-proof-grid">
      <div><strong>5.000+ m²</strong><span>Diện tích vườn ươm</span><Link prefetch={false} href="/gioi-thieu">Thông tin công ty</Link></div>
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
  const [videoReady,setVideoReady]=useState(false);
  const area=useRef<HTMLElement>(null);
  const track=useRef<HTMLDivElement>(null);
  const video=useRef<HTMLVideoElement>(null);
  const current=useRef(0);
  const desiredTime=useRef(0);
  const videoUrl=process.env.NEXT_PUBLIC_NURSERY_VIDEO_URL;

  function choose(index: number) {
    const next=Math.max(0,Math.min(chapters.length-1,index));
    const reduced=matchMedia("(prefers-reduced-motion: reduce)").matches;
    if (matchMedia("(max-width: 900px)").matches || reduced) {
      track.current?.scrollTo({left:next*track.current.clientWidth,behavior:reduced?"instant":"smooth"});
    } else if(area.current) {
      const stage=area.current.querySelector<HTMLElement>(".premium-journey-stage");
      const top=stage?parseFloat(getComputedStyle(stage).top)||0:0;
      const range=Math.max(1,area.current.offsetHeight-(stage?.offsetHeight??innerHeight));
      const start=area.current.getBoundingClientRect().top+scrollY-top;
      window.scrollTo({top:start+range*next/(chapters.length-1),behavior:"smooth"});
    }
  }

  useEffect(()=>{
    const element=area.current, media=track.current;
    if(!element||!media)return;
    const reduced=matchMedia("(prefers-reduced-motion: reduce)");
    const desktop=matchMedia("(min-width: 901px)");
    let frame=0;
    let visible=false;
    const seek=()=>{
      const v=video.current;
      if(!v||v.seeking||!Number.isFinite(v.duration)||v.duration<=0)return;
      const time=desiredTime.current*Math.max(0,v.duration-.05);
      if(Math.abs(v.currentTime-time)>.045)v.currentTime=time;
    };
    const update=()=>{
      frame=0;
      if(!visible)return;
      let progress=0;
      if(desktop.matches&&!reduced.matches) {
        const rect=element.getBoundingClientRect();
        const stage=element.querySelector<HTMLElement>(".premium-journey-stage");
        const top=stage?parseFloat(getComputedStyle(stage).top)||0:0;
        progress=Math.min(1,Math.max(0,(top-rect.top)/Math.max(1,rect.height-(stage?.offsetHeight??innerHeight))));
        desiredTime.current=progress;seek();
      }else{
        progress=Math.max(0,Math.min(1,media.scrollLeft/Math.max(1,media.scrollWidth-media.clientWidth)));
      }
      const next=Math.round(progress*(chapters.length-1));
      if(next!==current.current){current.current=next;setChapter(next);}
      element.style.setProperty("--journey-progress",String(progress));
    };
    const schedule=()=>{if(!frame)frame=requestAnimationFrame(update);};
    const observer=new IntersectionObserver(([entry])=>{visible=entry.isIntersecting;const v=video.current;if(visible&&desktop.matches&&!reduced.matches&&v&&v.preload==="none"){v.preload="metadata";v.load();}schedule();},{rootMargin:"250px"});
    observer.observe(element);
    const v=video.current;
    v?.addEventListener("seeked",seek);v?.addEventListener("loadedmetadata",schedule);
    window.addEventListener("scroll",schedule,{passive:true});
    window.addEventListener("resize",schedule,{passive:true});
    media.addEventListener("scroll",schedule,{passive:true});
    desktop.addEventListener("change",schedule);reduced.addEventListener("change",schedule);
    return()=>{cancelAnimationFrame(frame);observer.disconnect();window.removeEventListener("scroll",schedule);window.removeEventListener("resize",schedule);media.removeEventListener("scroll",schedule);desktop.removeEventListener("change",schedule);reduced.removeEventListener("change",schedule);v?.removeEventListener("seeked",seek);v?.removeEventListener("loadedmetadata",schedule);};
  },[]);
  return <section className="premium-journey" id="journey" ref={area}><div className="premium-journey-stage container">
    <div className="premium-journey-copy"><p className="premium-kicker">TỪ GIỐNG ĐẾN MÙA VỤ</p><div className="premium-chapter-text" aria-live="off">{chapters.map((c,i)=><div key={c.title} className={chapter===i?"is-active":""} inert={chapter!==i}><h2>{c.title}.</h2><p>{c.copy}</p></div>)}</div><div className="premium-chapters" role="group" aria-label="Các bước"><button type="button" aria-label="Cảnh trước" disabled={chapter===0} onClick={()=>choose(chapter-1)}><ArrowLeft size={20}/></button><span aria-live="polite">0{chapter+1} / 0{chapters.length}</span><button type="button" aria-label="Cảnh tiếp" disabled={chapter===chapters.length-1} onClick={()=>choose(chapter+1)}><ArrowRight size={20}/></button></div><div className="premium-journey-progress" aria-hidden="true"><span/></div><a className="premium-link" href="tel:0966926778">Trao đổi với kỹ thuật viên</a></div>
    <div className="premium-journey-media" ref={track} tabIndex={0} onKeyDown={e=>{if(e.key==="ArrowLeft"||e.key==="ArrowRight"){e.preventDefault();choose(chapter+(e.key==="ArrowRight"?1:-1));}}} aria-label="Hình ảnh hành trình cây giống">{chapters.map((c,i)=><div key={c.image} className={"premium-journey-slide "+(chapter===i?"is-active":"")}><Image src={"/images/nursery/"+c.image} fill sizes="(max-width: 900px) 100vw, 58vw" alt={c.alt}/></div>)}{videoUrl&&<video ref={video} src={videoUrl} className={videoReady?"is-ready":""} onLoadedData={()=>setVideoReady(true)} onError={()=>setVideoReady(false)} muted playsInline preload="none" aria-label="Hành trình cây giống"/>}</div>
  </div></section>;
}

export function PlantCalculator({onConsult}:{onConsult:()=>void}) {
  const [area,setArea]=useState("1");
  const [unit,setUnit]=useState("ha");
  const [row,setRow]=useState("3");
  const [plant,setPlant]=useState("3");
  const [reserve,setReserve]=useState("5");
  const valid=[area,row,plant].every(x=>Number.isFinite(Number(x))&&Number(x)>0);
  const estimate=valid?Math.ceil(Math.floor(Number(area)*(unit==="ha"?10000:1)/(Number(row)*Number(plant)))*(1+Number(reserve)/100)):0;
  const result=Number.isSafeInteger(estimate)?estimate:0;
  const canConsult=valid&&result>0;
  return <section className="premium-calculator container" id="calculator"><div><p className="premium-kicker">LẬP KẾ HOẠCH VƯỜN</p><h2>Vườn bạn cần bao nhiêu cây?</h2><p>Tính số lượng dự kiến trước khi trao đổi với đội ngũ kỹ thuật. Khoảng cách trồng cần được xác nhận phù hợp từng vùng.</p></div><div className="premium-calc-form"><div className="premium-calc-grid"><label>Diện tích<input type="number" min=".01" value={area} onChange={e=>setArea(e.target.value)}/></label><label>Đơn vị<select value={unit} onChange={e=>setUnit(e.target.value)}><option value="ha">Hecta</option><option value="m2">m²</option></select></label><label>Khoảng cách hàng (m)<input type="number" min=".1" value={row} onChange={e=>setRow(e.target.value)}/></label><label>Khoảng cách cây (m)<input type="number" min=".1" value={plant} onChange={e=>setPlant(e.target.value)}/></label><label>Cây dự phòng<select value={reserve} onChange={e=>setReserve(e.target.value)}>{[0,5,10,15].map(n=><option key={n} value={n}>{n}%</option>)}</select></label></div><div className="premium-calc-result" aria-live="polite"><span>Số cây dự kiến</span><strong>{canConsult?result.toLocaleString("vi-VN"):"—"} cây</strong><small>Chưa trừ đường đi và phần diện tích không trồng.</small></div><button className="premium-primary" disabled={!canConsult} onClick={onConsult}>Tư vấn và nhận báo giá</button></div></section>;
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
    },{rootMargin:"1000px 0px",threshold:0});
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
