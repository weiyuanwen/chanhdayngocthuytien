"use client";
import Image from "next/image";
import {useState} from "react";
export function ProductGallery({images,title}:{images:{url:string;alt:string}[];title:string}){const [active,setActive]=useState(0);const item=images[active];return <div className="store-gallery"><div className="store-gallery-main">{item&&<Image src={item.url} alt={item.alt||title} fill priority sizes="(max-width:767px) 92vw, 48vw"/>}</div><div className="store-thumbnails" aria-label="Ảnh sản phẩm">{images.map((i,n)=><button key={i.url} type="button" aria-label={"Xem ảnh "+(n+1)} aria-pressed={n===active} onClick={()=>setActive(n)}><Image src={i.url} alt="" fill sizes="88px"/></button>)}</div></div>;}
