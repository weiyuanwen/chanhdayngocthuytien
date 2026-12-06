import { permanentRedirect,notFound } from "next/navigation";
import { categories } from "@/data/storefront";
import { journalPageSize } from "@/lib/journal-pagination";
export function generateStaticParams(){return categories.filter(c=>c.count>0).flatMap(c=>Array.from({length:Math.ceil(c.count/journalPageSize)},(_,i)=>({slug:c.slug,number:String(i+1)})));}
export default async function Page({params}:{params:Promise<{slug:string;number:string}>}){const {slug,number}=await params;if(!categories.some(c=>c.slug===slug)||!/^[1-9][0-9]*$/.test(number))notFound();permanentRedirect("/danh-muc/"+slug+"?page="+number);}
