import { Suspense } from "react";
import { StorefrontShell } from "@/components/storefront-shell";
import { JournalPage } from "@/components/journal-page";
export const metadata={title:"Kiến thức nhà vườn | Ngọc Thủy Tiên",alternates:{canonical:"/kien-thuc"}};
async function Results({searchParams}:{searchParams:Promise<{tim?:string;page?:string}>}){const q=await searchParams;return <JournalPage query={typeof q.tim==="string"?q.tim:""} page={Math.max(1,Math.floor(Number(q.page)||1))}/>;}
export default function Page(props:{searchParams:Promise<{tim?:string;page?:string}>}){return <StorefrontShell><Suspense fallback={<div className="store-wrap" aria-busy="true"><p role="status">Đang tải danh sách bài viết…</p></div>}><Results {...props}/></Suspense></StorefrontShell>;}
