import { productPath } from "@/data/seedling-navigation";
import { NextResponse } from "next/server";
import { connection } from "next/server";
import { records } from "@/data/storefront";
import { fetchBlogList } from "@/data/blog-api";
import type { SearchResult } from "@/lib/search-index";

const normalize = (value:string)=>value.replace(/<[^>]*>/g," ").replace(/&[a-z]+;/g," ").replace(/\s+/g," ").trim();
const productNames = new Set(["giong-chanh-day-ntt-one","giong-chanh-day-ntt-gold","giong-chanh-day-dai-nong-1","giong-chanh-day-summit"]);
const searchablePages=new Set(["gioi-thieu","lien-he","video-ky-thuat","video-kinh-nghiem-trong-chanh-day","giao-hang-van-chuyen","chinh-sach-bao-mat-thong-tin","chinh-sach-doi-tra-hang","chinh-sach-thanh-toan","giong-chanh-day-gia-lai","giong-chanh-day-lam-dong","giong-chanh-day-dak-lak"]);
const searchEntries:SearchResult[]=records.filter(record=>["product"].includes(record.kind)||(record.kind==="page"&&searchablePages.has(record.slug))).map(record=>({
  href: record.kind === "product" ? productPath(record.slug) : "/"+record.slug,
  title:normalize(record.title),
  description:normalize(record.summary).slice(0,155),
  image:record.image||"",
  category:record.kind==="product" ? "Cây giống" : "Thông tin nhà vườn",
  kind:record.kind==="page"?"page":"product",
  featured:productNames.has(record.slug),
}));

export async function GET(){
  await connection();
  try {
    const articles = await fetchBlogList();
    const articleEntries: SearchResult[] = articles.map(article => ({
      href: "/bai-viet/" + article.slug,
      title: normalize(article.title),
      description: normalize(article.summary).slice(0, 155),
      image: article.image,
      category: article.category || "Kiến thức nhà vườn",
      kind: "article",
      featured: false,
    }));
    return NextResponse.json([...articleEntries, ...searchEntries], { headers: { "Cache-Control": "no-store" } });
  } catch {
    return NextResponse.json({ message: "Không tải được nội dung tìm kiếm." }, { status: 503, headers: { "Cache-Control": "no-store" } });
  }
}
