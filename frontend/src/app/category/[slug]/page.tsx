import { Suspense } from "react";
import { notFound } from "next/navigation";
import { categories } from "@/data/storefront";
import { StorefrontShell } from "@/components/storefront-shell";
import { JournalPage } from "@/components/journal-page";
import { PageSkeleton } from "@/components/page-skeleton";
export function generateStaticParams(){return categories.map(c=>({slug:c.slug}));}
export async function generateMetadata({params}:{params:Promise<{slug:string}>}){const {slug}=await params;const cat=categories.find(c=>c.slug===slug);return {title:(cat?.name||"Danh mục")+" | Ngọc Thủy Tiên",alternates:{canonical:"/category/"+slug}};}
async function Results({slug,searchParams}:{slug:string;searchParams:Promise<{tim?:string;page?:string}>}){const q=await searchParams;return <JournalPage category={slug} query={typeof q.tim==="string"?q.tim:""} page={Math.max(1,Math.floor(Number(q.page)||1))}/>;}
export default async function Page({params,searchParams}:{params:Promise<{slug:string}>;searchParams:Promise<{tim?:string;page?:string}>}){const {slug}=await params;if(!categories.some(c=>c.slug===slug))notFound();return <StorefrontShell><Suspense fallback={<div className="store-wrap"><PageSkeleton variant="listing" embedded/></div>}><Results slug={slug} searchParams={searchParams}/></Suspense></StorefrontShell>;}
