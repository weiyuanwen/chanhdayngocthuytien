"use client";
import {ProductMedia} from "./product-media";
import {useState} from "react";
export function ProductGallery({images,title}:{images:{url:string;alt:string}[];title:string}){const [active,setActive]=useState(0);const item=images[active];return <div className="store-gallery"><div className="store-gallery-main">{item&&<ProductMedia src={item.url} alt={item.alt||title} eager sizes="(max-width:767px) 65vw, 48vw"/>}</div><div className="store-thumbnails" aria-label="Ảnh sản phẩm">{images.map((i,n)=><button key={i.url} type="button" aria-label={"Xem ảnh "+(n+1)} aria-pressed={n===active} onClick={()=>setActive(n)}><ProductMedia src={i.url} alt="" thumbnail sizes="(max-width:767px) 64px, 76px"/></button>)}</div></div>;}
