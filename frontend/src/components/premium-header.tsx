"use client";

import { defaultNavigation, localizePublicHash, visibleMenuLinks, type WebsiteNavigation } from "@/lib/website-navigation";
import { getPublicJson } from "@/lib/public-json";
import { CartLink } from "@/components/cart-link";
import { loadSearchIndex } from "@/lib/search-index";
import dynamic from "next/dynamic";
import Image from "next/image";
import Link from "next/link";
import { useEffect, useLayoutEffect, useRef, useState } from "react";
import { ArrowRight, ChevronDown, Menu, X, Phone, Search, MapPin, Calculator, Headphones } from "lucide-react";

// Keep the heavier search UI outside the initial header hydration bundle.
const loadHeaderSearch=()=>import("@/components/header-search").then(module=>module.HeaderSearch);
const HeaderSearch = dynamic(loadHeaderSearch, {ssr:false, loading:()=> <p className="premium-search-loading" role="status">Đang mở tìm kiếm…</p>});
function warmSearch(){
  // A failed speculative request is harmless: the explicit search can retry.
  void loadHeaderSearch().catch(()=>{});
  void loadSearchIndex().catch(()=>{});
}

export function PremiumHeader({home = true, showCart = true, desktopMarkOnly = false, onCatalogNavigate}: {home?: boolean;showCart?: boolean;desktopMarkOnly?: boolean;onCatalogNavigate?:(href:string)=>void}) {
  const [navigation, setNavigation] = useState<Partial<WebsiteNavigation>>(defaultNavigation);
  useEffect(() => {
    const controller = new AbortController();
    getPublicJson("/api/trang-chu", 5000, controller.signal)
      .then(data => {
        if (data && typeof data === "object" && !controller.signal.aborted) setNavigation(data as Partial<WebsiteNavigation>);
      })
      .catch(() => {});
    return () => controller.abort();
  }, []);

  const keepLink = ({ href }: { href: string }) => !/#(?:so-sanh-giong|compare)$/.test(href);

  const groups = (navigation.header_groups ?? defaultNavigation.header_groups)
    .filter(group => group.visible)
    .map(group => ({
      label: group.label,
      links: visibleMenuLinks(group.links).filter(keepLink).map(({ label, href }) => [label, href]),
      extra: visibleMenuLinks(group.extra).filter(keepLink).map(({ label, href }) => [label, href]),
    }));
  const directLinks = visibleMenuLinks(navigation.header_links ?? defaultNavigation.header_links).filter(keepLink);
  const [active, setActive] = useState<number | null>(null);
  const [lastDesktop, setLastDesktop] = useState(0);
  const [mobile, setMobile] = useState(false);
  const [mobileGroup, setMobileGroup] = useState<number | null>(null);
  const [discoveryReady, setDiscoveryReady] = useState(false);
  const [searchOpen, setSearchOpen] = useState(false);
  const [searchReady, setSearchReady] = useState(false);
  const searchInput = useRef<HTMLInputElement>(null);
  const searchTrigger = useRef<HTMLButtonElement>(null);
  const header = useRef<HTMLElement>(null);
  const megaPanel = useRef<HTMLDivElement>(null);
  const trigger = useRef<HTMLButtonElement | null>(null);
  const hoverTimer = useRef<ReturnType<typeof setTimeout> | null>(null);
  const expanded = mobile || active !== null || searchOpen;
  const desktopOpen = active !== null && !mobile && !searchOpen;

  function cancelHover() {
    if (hoverTimer.current !== null) clearTimeout(hoverTimer.current);
    hoverTimer.current = null;
  }
  function close(restore = false) {
    cancelHover();
    setActive(null); setMobile(false); setSearchOpen(false);
    if (restore) (searchOpen ? searchTrigger.current : trigger.current)?.focus({preventScroll:true});
  }
  function selectDesktop(index: number) {
    cancelHover(); setSearchOpen(false); setMobile(false); setLastDesktop(index); setActive(index);
  }
  function hoverDesktop(event: React.PointerEvent<HTMLButtonElement>, index: number) {
    if (event.pointerType !== "mouse" || !window.matchMedia("(min-width: 1201px) and (hover: hover) and (pointer: fine)").matches || searchOpen) return;
    trigger.current = event.currentTarget;
    cancelHover();
    if (active === index) return;
    // Ignore incidental passes across a trigger. Switching groups is quicker
    // than opening the menu; click and keyboard activation remain immediate.
    hoverTimer.current = setTimeout(() => {
      hoverTimer.current = null;
      selectDesktop(index);
    }, desktopOpen ? 55 : 90);
  }
  function leaveDesktop(event: React.PointerEvent<HTMLElement>) {
    if (event.pointerType !== "mouse") return;
    cancelHover();
    if (!desktopOpen) return;
    // A small grace period lets the pointer cross the animated panel edge.
    hoverTimer.current = setTimeout(() => {
      hoverTimer.current = null;
      setActive(null);
    }, 100);
  }
  function route(href: string) {
    const localized = localizePublicHash(href);
    return !home && localized.startsWith("#") ? "/" + localized : localized;
  }
  function navigateHome(event: React.MouseEvent<HTMLAnchorElement>) {
    if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    close();
    if (window.location.pathname !== "/") return;
    event.preventDefault();
    if (window.location.hash || window.location.search) window.history.pushState(null, "", "/");
    requestAnimationFrame(() => {
      document.getElementById("trang-chu")?.focus({ preventScroll: true });
      window.scrollTo({ top: 0, behavior: "instant" });
    });
  }
  function navigateAnchor(event: React.MouseEvent<HTMLAnchorElement>, href: string) {
    close();
    const localizedHref = localizePublicHash(href);
    if (home && localizedHref.startsWith("#") && !event.metaKey && !event.ctrlKey && !event.shiftKey && event.button===0) {
      if(localizedHref.startsWith("#san-pham-"))onCatalogNavigate?.(localizedHref);
      {
        event.preventDefault();
        // Unlock mobile scroll before navigating. Native scrolling retains user control.
        requestAnimationFrame(()=>{
          const target=document.getElementById(localizedHref.slice(1))??document.getElementById("san-pham");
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
    const connection=(navigator as Navigator & {connection?:{saveData?:boolean;effectiveType?:string}}).connection;
    if(connection?.saveData||/^(slow-)?2g$/.test(connection?.effectiveType??""))return;
    let idle:number|undefined;
    const timer=window.setTimeout(()=>{
      if(typeof window.requestIdleCallback==="function"){
        idle=window.requestIdleCallback(warmSearch,{timeout:1800});
      }else warmSearch();
    },1000);
    return ()=>{
      window.clearTimeout(timer);
      if(idle!==undefined)window.cancelIdleCallback(idle);
    };
  }, []);
  useEffect(() => {
    const mq = window.matchMedia("(max-width: 1200px)");
    const reset = () => { if(hoverTimer.current!==null)clearTimeout(hoverTimer.current); setActive(null); setMobile(false); setMobileGroup(null); setSearchOpen(false); };
    mq.addEventListener("change", reset);
    const element=header.current;
    if(element)element.dataset.headerReady="true";
    return () => {
      if(element)delete element.dataset.headerReady;
      mq.removeEventListener("change", reset);
      if(hoverTimer.current!==null)clearTimeout(hoverTimer.current);
    };
  }, []);
  useLayoutEffect(() => {
    const panel = megaPanel.current;
    if (!panel) return;
    if (!desktopOpen) {
      panel.style.setProperty("--mega-height", "0px");
      return;
    }
    const content = panel.querySelector<HTMLElement>('[data-mega-current="true"]');
    if (!content) return;
    const measure = () => panel.style.setProperty("--mega-height", content.offsetHeight + "px");
    measure();
    const observer = new ResizeObserver(measure);
    observer.observe(content);
    return () => observer.disconnect();
  }, [desktopOpen, lastDesktop]);
  useLayoutEffect(() => {
    if (!(mobile || searchOpen) || !header.current) return;
    const element=header.current;
    const siblings=Array.from(element.parentElement?.children??[]).filter((node):node is HTMLElement=>node instanceof HTMLElement&&node!==element&&!node.classList.contains("premium-nav-shade"));
    const previous=siblings.map(node=>[node,node.inert] as const);
    for(const node of siblings)node.inert=true;
    if (mobile) trigger.current?.focus({preventScroll:true});
    return()=>{for(const [node,inert] of previous)node.inert=inert;};
  }, [mobile,searchOpen]);
  useEffect(() => {
    if (searchOpen) requestAnimationFrame(()=>searchInput.current?.focus({preventScroll:true}));
  }, [searchOpen]);
  useEffect(() => {
    if (!expanded) return;
    function cancelPendingHover() {
      if(hoverTimer.current!==null)clearTimeout(hoverTimer.current);
      hoverTimer.current=null;
    }
    function key(e: KeyboardEvent) {
      if((mobile||searchOpen)&&e.key==="Tab"&&header.current){
        const items=Array.from(header.current.querySelectorAll<HTMLElement>("a[href],button:not([disabled]),input:not([disabled]),select:not([disabled]),textarea:not([disabled])")).filter(node=>!node.closest("[inert]")&&node.getClientRects().length>0&&getComputedStyle(node).visibility==="visible");
        const first=items[0],last=items.at(-1);
        if(first&&last&&((e.shiftKey&&document.activeElement===first)||(!e.shiftKey&&document.activeElement===last))){e.preventDefault();(e.shiftKey?last:first).focus();return;}
      }
      if (e.key === "Escape") {
        e.preventDefault(); cancelPendingHover(); setActive(null); setMobile(false); setSearchOpen(false); (searchOpen?searchTrigger.current:trigger.current)?.focus({preventScroll:true});
      }
    }
    function outside(e: PointerEvent) {
      if (!header.current?.contains(e.target as Node)) {
        cancelPendingHover(); setActive(null); setMobile(false); setSearchOpen(false);
      }
    }
    function focus(e: FocusEvent) {
      if (!header.current?.contains(e.target as Node)) { cancelPendingHover(); setActive(null); setMobile(false); setSearchOpen(false); }
    }
    document.addEventListener("keydown", key);
    document.addEventListener("pointerdown", outside);
    document.addEventListener("focusin", focus);
    return () => {
      document.removeEventListener("keydown", key);
      document.removeEventListener("pointerdown", outside);
      document.removeEventListener("focusin", focus);
    };
  }, [expanded,mobile,searchOpen]);
  return <>
    <a className="premium-skip" href={home?"#trang-chu":"#noi-dung-bai-viet"}>Bỏ qua điều hướng</a>
    <header ref={header} className={"premium-header" + (expanded ? " is-open" : "")+(mobile?" is-mobile-open":"")+(searchOpen?" is-search-open":"")} onPointerEnter={cancelHover} onPointerLeave={leaveDesktop}>
      <div className="container premium-nav">
        <Link prefetch={false} href="/" className={`premium-brand${desktopMarkOnly ? " premium-brand-mark-only" : ""}`} aria-label="Ngọc Thủy Tiên – Trang chủ" onClick={navigateHome}><Image className="premium-brand-desktop" src={desktopMarkOnly ? "/icon.png" : "/images/logo-ngoc-thuy-tien.png"} alt="" width={43} height={43} sizes="43px" quality={75}/><Image className="premium-brand-mobile" src="/icon.png" alt="" width={38} height={38} unoptimized/><span><strong>NGỌC THỦY TIÊN</strong><small>Giống tốt, mùa bội thu</small></span></Link>
        <nav aria-label="Điều hướng chính" className="premium-nav-links">
          {groups.map((g, i) => <button key={g.label} type="button" aria-expanded={active === i && !mobile} aria-controls="premium-mega" onPointerEnter={e => hoverDesktop(e,i)} onPointerLeave={cancelHover} onClick={e => { trigger.current=e.currentTarget; if(active===i && (e.detail===0 || !window.matchMedia("(hover: hover) and (pointer: fine)").matches))close();else selectDesktop(i); }}>{g.label}</button>)}
          {directLinks.map(({ label, href }) => <Link key={label} prefetch={false} href={route(href)} onPointerEnter={e=>{if(e.pointerType==="mouse"){cancelHover();setActive(null);}}} onClick={e=>navigateAnchor(e,href)}>{label}</Link>)}
        </nav>
        <div className="premium-nav-actions">
          <button ref={searchTrigger} type="button" className="premium-icon premium-search-trigger" aria-label={searchOpen?"Đóng tìm kiếm":"Mở tìm kiếm"} aria-expanded={searchOpen} aria-controls="premium-search-panel" onPointerEnter={warmSearch} onFocus={warmSearch} onPointerDown={warmSearch} onClick={()=>{warmSearch();cancelHover();setSearchReady(true);setSearchOpen(current=>!current);setActive(null);setMobile(false);}}><Search className="premium-search-open-icon" size={21} aria-hidden="true"/><X className="premium-search-dismiss-icon" size={21} aria-hidden="true"/></button>
          {showCart && <CartLink onNavigate={()=>close()}/>}
          <a className="premium-nav-phone" href="tel:0987358181">Tư vấn chọn giống</a>
          <button type="button" className="premium-icon premium-menu-toggle" aria-expanded={mobile} aria-controls="premium-mobile-nav" aria-label={mobile ? "Đóng menu" : "Mở menu"} onClick={e => { trigger.current=e.currentTarget; if(mobile)close();else {setActive(null);setSearchOpen(false);setMobile(true);setDiscoveryReady(true);} }}><Menu className="premium-menu-open-icon" size={23}/><X className="premium-menu-close-icon" size={23}/></button>
        </div>
      </div>
      <div ref={megaPanel} id="premium-mega" className={"premium-mega" + (desktopOpen ? " is-expanded" : "")} inert={!desktopOpen}><div className="premium-mega-clip">
        {groups.map((group,index)=><div key={group.label} data-mega-current={lastDesktop===index} className="container premium-mega-content premium-mega-layer" inert={!desktopOpen||lastDesktop!==index}><div><p>Khám phá {group.label.toLocaleLowerCase("vi")}</p>{group.links.map(([name, href]) => <Link prefetch={false} key={name} href={route(href)} onClick={e=>navigateAnchor(e,href)}>{name}</Link>)}</div><div><p>Thông tin hữu ích</p>{group.extra.map(([name, href]) => <Link prefetch={false} key={name} href={route(href)} onClick={e=>navigateAnchor(e,href)}>{name}</Link>)}</div><aside><p>Chọn đúng giống cho vườn của bạn.</p><a href="tel:0987358181"><Phone size={17}/> 0987 35 81 81</a></aside></div>)}
      </div></div>
      <div id="premium-search-panel" role="region" aria-label="Tìm kiếm toàn website" className={"premium-mega premium-search-panel" + (searchOpen ? " is-expanded" : "")} inert={!searchOpen}><div className="premium-mega-clip">{searchReady&&<HeaderSearch open={searchOpen} inputRef={searchInput} onNavigate={()=>close()}/>}</div></div>
      <div id="premium-mobile-nav" className={"premium-mega premium-mobile-nav" + (mobile ? " is-expanded" : "")} inert={!mobile}><div className="premium-mega-clip"><nav className="container premium-mobile-list" aria-label="Menu mobile">
        {groups.map((g,i) => <div key={g.label}><button type="button" aria-expanded={mobileGroup===i} aria-controls={"premium-mobile-group-"+i} onClick={() => setMobileGroup(current=>current===i?null:i)}>{g.label}<ChevronDown size={20}/></button><div id={"premium-mobile-group-"+i} className={"premium-mobile-sub"+(mobileGroup===i?" is-expanded":"")} inert={mobileGroup!==i}><div>{[...g.links,...g.extra].map(([name,href])=><Link prefetch={false} key={name} href={route(href)} onClick={e=>navigateAnchor(e,href)}>{name}</Link>)}</div></div></div>)}
        {directLinks.map(({ label, href }) => <Link key={label} prefetch={false} href={route(href)} onClick={e=>navigateAnchor(e,href)}>{label}</Link>)}
        <section className="menu-discovery" aria-label="Khám phá và tiện ích nhà vườn">
          <p className="menu-discovery-kicker">BẮT ĐẦU MÙA VỤ MỚI</p>
          <Link prefetch={false} className="menu-discovery-feature" href="/cua-hang" onClick={e=>navigateAnchor(e,"/cua-hang")}>
            <span className="menu-discovery-photo">{discoveryReady&&<Image src="/images/nursery/nursery-800.webp" alt="" fill unoptimized sizes="(max-width: 640px) 90vw, 55vw" loading="lazy"/>}</span>
            <span className="menu-discovery-copy"><strong>Khởi đầu tốt từ giống tốt.</strong><span>Khám phá những giống chanh dây phù hợp với điều kiện canh tác của bạn.</span><span className="menu-discovery-cta">Khám phá cây giống <ArrowRight size={17} aria-hidden="true"/></span></span>
          </Link>
          <div className="menu-discovery-tools">
            <Link prefetch={false} href={route("#tinh-so-luong-cay")} onClick={e=>navigateAnchor(e,"#tinh-so-luong-cay")}><Calculator size={23} aria-hidden="true"/><span><strong>Tính số lượng cây</strong><small>Dự tính cho vườn của bạn</small></span></Link>
            <a href="tel:0987358181" onClick={()=>close(true)}><Headphones size={23} aria-hidden="true"/><span><strong>Tư vấn chọn giống</strong><small>0987 35 81 81</small></span></a>
          </div>
          <p className="menu-discovery-location"><MapPin size={16} aria-hidden="true"/> Chư Sê, Gia Lai — Việt Nam</p>
        </section>
      </nav></div></div>
    </header>
    <div aria-hidden="true" className={"premium-nav-shade"+(expanded?" is-visible":"")} onClick={()=>close(true)}/>
  </>;
}
