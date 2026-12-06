import "server-only";
import { siteOrigin } from "@/lib/site-seo";
import data from "./migrated-content.json";
export type RecordItem={kind:string;id:number;slug:string;url:string;title:string;summary:string;html:string;date:string;modified:string;categories:number[];image:string;gallery:{url:string;alt:string}[];extraImages:string[];videos:{id:string;title:string}[];sku?:string;price?:number;regularPrice?:number;};
export const records=data.records as RecordItem[];
export const pages=records.filter(r=>r.kind==="page");
export const products=records.filter(r=>r.kind==="product");
export const videos=data.videos;
export const getPage=(slug:string)=>pages.find(r=>r.slug===slug);
export const getProduct=(slug:string)=>products.find(r=>r.slug===slug);
export function description(record: RecordItem) {
  const summary = record.summary.trim();
  if (summary.length <= 155) return summary || record.title;
  const excerpt = summary.slice(0, 155);
  const sentenceEnd = [...excerpt.matchAll(/[.!?](?=\s|$)/g)]
    .filter(match => match.index >= 95)
    .at(-1);
  if (sentenceEnd) return excerpt.slice(0, sentenceEnd.index + 1);
  const wordEnd = excerpt.lastIndexOf(" ");
  return `${wordEnd > 0 ? excerpt.slice(0, wordEnd) : excerpt}…`;
}
export const canonicalOrigin=siteOrigin;
