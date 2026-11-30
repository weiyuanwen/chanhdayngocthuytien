import { NextResponse } from "next/server";
import { records, categories } from "@/data/storefront";
import type { SearchResult } from "@/lib/search-index";

const normalize = (value:string)=>value.replace(/<[^>]*>/g," ").replace(/&[a-z]+;/g," ").replace(/\s+/g," ").trim();
const productNames = new Set(["giong-chanh-day-ntt-one","giong-chanh-day-ntt-gold","giong-chanh-day-dai-nong-1","giong-chanh-day-summit"]);
const searchablePages=new Set(["gioi-thieu","lien-he","video-ky-thuat","video-kinh-nghiem-trong-chanh-day","giao-hang-van-chuyen","chinh-sach-bao-mat-thong-tin","chinh-sach-doi-tra-hang","chinh-sach-thanh-toan","giong-chanh-day-gia-lai","giong-chanh-day-lam-dong","giong-chanh-day-dak-lak"]);
const searchEntries:SearchResult[]=records.filter(record=>["post","product"].includes(record.kind)||(record.kind==="page"&&searchablePages.has(record.slug))).map(record=>({
  href: record.kind==="post" ? "/bai-viet/"+record.slug : "/"+record.slug,
  title:normalize(record.title),
  description:normalize(record.summary).slice(0,155),
  image:record.image||"",
  category:record.kind==="product" ? "Cây giống" : record.kind==="page" ? "Thông tin nhà vườn" : categories.find(c=>record.categories.includes(c.id))?.name||"Kiến thức nhà vườn",
  kind:record.kind==="post"?"article":record.kind==="page"?"page":"product",
  featured:productNames.has(record.slug),
}));

export async function GET(){
  return NextResponse.json(searchEntries,{headers:{"Cache-Control":"public, max-age=300, s-maxage=3600, stale-while-revalidate=86400"}});
}
