"use client";

import Image from "next/image";
import { useEffect, useRef, useState } from "react";
import { ArrowLeft, ArrowRight, Play, X } from "lucide-react";

const localPosters = new Set(["iKYG2vasDdE", "fkDlVBM36lQ", "emDGl8COKws", "7qzlY5lnhho"]);

function VideoPoster({id}: {id: string}) {
  const local = localPosters.has(id);
  const [failed, setFailed] = useState(false);
  const src = failed
    ? "/images/nursery/nursery-800.webp"
    : local ? `/images/videos/${id}.jpg` : `https://i.ytimg.com/vi/${encodeURIComponent(id)}/hqdefault.jpg`;

  return <Image src={src} alt="" fill unoptimized={!local && !failed}
    sizes="(max-width: 640px) 84vw, (max-width: 900px) 45vw, 30vw"
    onError={() => setFailed(true)} />;
}

export function TechnicalVideos({videos, grid = false}:{videos:readonly {id:string;title:string}[]; grid?: boolean}) {
  const rail=useRef<HTMLDivElement>(null);
  const [index,setIndex]=useState(0);
  const [playing,setPlaying]=useState<string|null>(null);
  const playButtons=useRef(new Map<string,HTMLButtonElement>());
  useEffect(()=>{
    if (grid) return;
    const element=rail.current;
    if(!element)return;
    let frame=0;
    const update=()=>{
      frame=0;
      const cards=Array.from(element.children) as HTMLElement[];
      const left=element.scrollLeft;
      let nearest=0;
      cards.forEach((card,i)=>{if(Math.abs(card.offsetLeft-left)<Math.abs(cards[nearest].offsetLeft-left))nearest=i;});
      if(left>=element.scrollWidth-element.clientWidth-2&&left>2)nearest=cards.length-1;
      setIndex(nearest);
    };
    const schedule=()=>{if(!frame)frame=requestAnimationFrame(update);};
    element.addEventListener("scroll",schedule,{passive:true});
    window.addEventListener("resize",schedule,{passive:true});schedule();
    return()=>{cancelAnimationFrame(frame);element.removeEventListener("scroll",schedule);window.removeEventListener("resize",schedule);};
  },[grid]);
  function step(direction:number){
    const el=rail.current;
    if(!el)return;
    const next=Math.max(0,Math.min(videos.length-1,index+direction));
    const card=el.children[next] as HTMLElement|undefined;
    if(card)el.scrollTo({left:next===videos.length-1?el.scrollWidth-el.clientWidth:card.offsetLeft,behavior:matchMedia("(prefers-reduced-motion: reduce)").matches?"instant":"smooth"});
  }
  function close(id:string){
    setPlaying(null);
    requestAnimationFrame(()=>playButtons.current.get(id)?.focus({preventScroll:true}));
  }
  return <div className="technical-videos">
    {!grid && <div className="technical-heading"><div><p className="premium-kicker">KINH NGHIỆM NHÀ VƯỜN</p><h3>Học ngay từ thực tế.</h3></div><div className="technical-controls"><button type="button" aria-label="Video trước" disabled={index===0} onClick={()=>step(-1)}><ArrowLeft size={20}/></button><span aria-live="polite">{index+1} / {videos.length}</span><button type="button" aria-label="Video tiếp theo" disabled={index===videos.length-1} onClick={()=>step(1)}><ArrowRight size={20}/></button></div></div>}
    <div className={grid ? "technical-grid" : "technical-rail"} ref={rail} tabIndex={grid ? undefined : 0} aria-label={grid ? "Danh sách video" : "Danh sách video kỹ thuật, vuốt ngang để xem thêm"}>
      {videos.map(v=><article className="technical-card" key={v.id}>
        <div className="technical-poster">
          {playing===v.id?<><iframe src={"https://www.youtube-nocookie.com/embed/"+v.id+"?autoplay=1&mute=1&playsinline=1&rel=0"} title={v.title} allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerPolicy="strict-origin-when-cross-origin" allowFullScreen/><button className="technical-close" type="button" aria-label="Đóng video" onClick={()=>close(v.id)}><X size={20}/></button></>:<button type="button" className="technical-play" ref={node=>{if(node)playButtons.current.set(v.id,node);else playButtons.current.delete(v.id);}} onClick={()=>{setPlaying(v.id);requestAnimationFrame(()=>rail.current?.querySelector<HTMLButtonElement>(".technical-close")?.focus({preventScroll:true}));}} aria-label={"Xem video: "+v.title}><VideoPoster id={v.id} /><span className="technical-play-icon"><Play size={24} fill="currentColor"/></span></button>}
        </div>
        <h4>{v.title}</h4>{playing===v.id&&<p className="technical-playback-note">Video tự phát không tiếng. Bật âm thanh trong trình phát. <a href={"https://www.youtube.com/watch?v="+v.id} target="_blank" rel="noreferrer">Mở YouTube nếu không phát được</a>.</p>}
      </article>)}
    </div>
  </div>;
}
