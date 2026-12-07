import Image from "next/image";
import media from "@/data/product-media.json";
type Variant={url:string;width:number};
const manifest=media as Record<string,{width:number;height:number;variants:Variant[]}>;
export function ProductMedia({src,alt,sizes,eager=false,thumbnail=false,originalOnDesktop=false}:{src:string;alt:string;sizes:string;eager?:boolean;thumbnail?:boolean;originalOnDesktop?:boolean}){
 const item=manifest[src];
 if(!item)return <Image src={src} alt={alt} fill quality={65} unoptimized={/^https?:\/\//i.test(src)} loading={eager?"eager":"lazy"} fetchPriority={eager?"high":"auto"} sizes={sizes}/>;
 const variants=thumbnail?item.variants.filter(v=>v.width<=384):item.variants;
 const source=variants.find(v=>v.width>=(thumbnail?128:384))??variants.at(-1);
 // Static, pre-generated responsive WebP: no runtime image optimization.
 // eslint-disable-next-line @next/next/no-img-element
 const image = <img src={source?.url??src} srcSet={variants.map(v=>v.url+" "+v.width+"w").join(", ")} sizes={sizes} alt={alt} width={item.width} height={item.height} loading={eager?"eager":"lazy"} fetchPriority={eager?"high":"auto"} decoding={eager?"sync":"async"} style={{position:"absolute",inset:0,width:"100%",height:"100%",objectFit:"contain"}}/>;
 return originalOnDesktop && !thumbnail ? <picture><source media="(min-width: 768px)" srcSet={src}/>{image}</picture> : image;
}
