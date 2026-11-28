"use client";

import type { HomepageContent } from "@/lib/homepage-content";
import { useEffect, useId, useRef, useState } from "react";
import { ArrowUpRight, ChevronRight, Headphones, MessageCircle, MoreHorizontal, Phone, Wrench, X } from "lucide-react";


function TikTokIcon() {
  return <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M16.6 5.82A4.3 4.3 0 0 1 14.04 3h-2.78v12.15a2.34 2.34 0 1 1-2.02-2.32V10a5.17 5.17 0 1 0 4.8 5.15V9a7.05 7.05 0 0 0 4.12 1.32V7.56a4.35 4.35 0 0 1-1.56-.36z"/></svg>;
}

function MessengerIcon() {
  return <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="currentColor" d="M12 2C6.48 2 2 6.15 2 11.27c0 2.91 1.45 5.51 3.72 7.2V22l3.4-1.87c.91.25 1.88.39 2.88.39 5.52 0 10-4.15 10-9.25S17.52 2 12 2Z"/><path fill="#fff" d="m13 14.48-2.55-2.72-4.98 2.72 5.48-5.82 2.6 2.72 4.93-2.72z"/></svg>;
}

export function ContactFloat({content}: {content?: HomepageContent} = {}) {
  const phone = `tel:${content?.contact_phone ?? "0987358181"}`;
  const zalo = content?.zalo_url ?? "https://zalo.me/0987358181";
  const [open,setOpen]=useState(false);
  const panelId=useId();
  const root=useRef<HTMLElement>(null);
  const trigger=useRef<HTMLButtonElement>(null);
  const closeButton=useRef<HTMLButtonElement>(null);
  const panel=useRef<HTMLDivElement>(null);
  useEffect(()=>{
    if(!open)return;
    function close(restore=false){
      setOpen(false);
      if(restore)trigger.current?.focus({preventScroll:true});
    }
    function outside(e:PointerEvent){if(!root.current?.contains(e.target as Node))close();}
    function keyboard(e:KeyboardEvent){if(e.key==="Escape"&&root.current?.contains(document.activeElement)){e.preventDefault();e.stopPropagation();close(true);}}
    function focus(e:FocusEvent){if(!root.current?.contains(e.target as Node))close();}
    const media=matchMedia("(max-width: 767px)");
    const resize=()=>close();
    document.addEventListener("pointerdown",outside);
    document.addEventListener("keydown",keyboard);
    document.addEventListener("focusin",focus);
    media.addEventListener("change",resize);
    // Close if the main navigation or an order dialog opens programmatically.
    const observer=new MutationObserver(()=>{if(root.current?.closest(".premium-home")?.querySelector(".premium-header.is-open, .premium-order-dialog[open]"))close();});
    const home=root.current?.closest(".premium-home");
    const header=home?.querySelector(".premium-header");
    const dialog=home?.querySelector(".premium-order-dialog");
    if(header)observer.observe(header,{attributes:true,attributeFilter:["class"]});
    if(dialog)observer.observe(dialog,{attributes:true,attributeFilter:["open"]});
    return()=>{document.removeEventListener("pointerdown",outside);document.removeEventListener("keydown",keyboard);document.removeEventListener("focusin",focus);media.removeEventListener("change",resize);observer.disconnect();};
  },[open]);
  function toggle(){
    if(open){setOpen(false);trigger.current?.focus({preventScroll:true});}
    else{setOpen(true);requestAnimationFrame(()=>{if(!panel.current?.inert)closeButton.current?.focus({preventScroll:true});});}
  }
  function dismiss(){setOpen(false);trigger.current?.focus({preventScroll:true});}
  return <aside className="contact-hub" ref={root} aria-label="Liên hệ nhanh">
    <div className="contact-hub-dock">
      <a className="contact-hub-direct contact-hub-phone" href={phone}><Phone size={19} aria-hidden="true"/><span>Gọi tư vấn</span></a>
      <a className="contact-hub-direct contact-hub-zalo" href={zalo} target="_blank" rel="noopener noreferrer"><MessageCircle size={19} aria-hidden="true"/><span>Chat Zalo</span></a>
      <button type="button" className="contact-hub-trigger" ref={trigger} aria-expanded={open} aria-controls={panelId} aria-label={open?"Tư vấn ngay — đóng các kênh liên hệ":"Tư vấn ngay — mở các kênh liên hệ"} onClick={toggle}><Headphones className="contact-hub-headphones" size={21} aria-hidden="true"/><MoreHorizontal className="contact-hub-more" size={23} aria-hidden="true"/><span>Tư vấn ngay</span></button>
    </div>
    <div id={panelId} ref={panel} className={"contact-hub-panel"+(open?" is-open":"")} inert={!open}>
      <div className="contact-hub-intro"><div><strong>Bạn cần tư vấn?</strong><p>Đội ngũ Ngọc Thủy Tiên</p></div><button ref={closeButton} type="button" aria-label="Đóng bảng liên hệ" className="contact-hub-close" onClick={dismiss}><X size={21}/></button></div>
      <div className="contact-hub-links">
        <a className="contact-hub-desktop-link" href={phone} onClick={dismiss}><span className="contact-hub-channel"><Phone size={20}/></span><span><b>Gọi tư vấn</b><small>{content?.contact_phone ?? "0987 35 81 81"}</small></span><ChevronRight size={17}/></a>
        <a className="contact-hub-desktop-link" href={zalo} target="_blank" rel="noopener noreferrer" onClick={dismiss}><span className="contact-hub-channel"><MessageCircle size={20}/></span><span><b>Chat Zalo</b><small>Trao đổi về cây giống</small></span><ArrowUpRight size={17}/></a>
        <a href={content?.messenger_url ?? "https://m.me/chanhdayngocthuytien"} target="_blank" rel="noopener noreferrer" onClick={dismiss}><span className="contact-hub-channel"><MessengerIcon/></span><span><b>Messenger</b><small>Nhắn tin qua Facebook</small></span><ArrowUpRight size={17}/></a>
        <a href={`tel:${content?.technical_phone ?? "0966926778"}`} onClick={dismiss}><span className="contact-hub-channel"><Wrench size={20}/></span><span><b>Hỗ trợ kỹ thuật</b><small>{content?.technical_phone ?? "0966 92 6778"}</small></span><ChevronRight size={17}/></a>
        <a href={content?.tiktok_url ?? "https://www.tiktok.com/@mr_ngocchanhday"} target="_blank" rel="noopener noreferrer" onClick={dismiss}><span className="contact-hub-channel"><TikTokIcon/></span><span><b>TikTok</b><small>Video từ nhà vườn</small></span><ArrowUpRight size={17}/></a>
      </div>
    </div>
  </aside>;
}
