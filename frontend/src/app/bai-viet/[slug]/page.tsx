import { JsonLd } from "@/components/json-ld";
import { organizationId, pageMetadata, siteUrl } from "@/lib/site-seo";
import type { Metadata } from "next";
import Image from "next/image";
import Link from "next/link";
import { notFound } from "next/navigation";
import { posts,getPost,categories,description } from "@/data/storefront";
import { StorefrontShell,Breadcrumb } from "@/components/storefront-shell";
type Props={params:Promise<{slug:string}>};
export const ensureStatic = "navigation";
export function generateStaticParams(){return posts.map(({slug})=>({slug}));}
export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { slug } = await params;
  const article = getPost(slug);
  if (!article) return {};
  return pageMetadata({
    path: "/bai-viet/" + slug,
    title: article.title,
    description: description(article),
    image: article.image,
    article: { publishedTime: article.date, modifiedTime: article.modified },
  });
}
export default async function Page({params}:Props){const {slug}=await params;const r=getPost(slug);if(!r)notFound();const cat=categories.find(c=>r.categories.includes(c.id));const related=posts.filter(p=>p.slug!==r.slug&&p.categories.some(c=>r.categories.includes(c))).slice(0,3);return <StorefrontShell><JsonLd data={{"@context":"https://schema.org","@type":"Article",headline:r.title,description:description(r),mainEntityOfPage:siteUrl("/bai-viet/"+slug),datePublished:r.date,dateModified:r.modified,...(r.image?{image:siteUrl(r.image)}:{}),publisher:{"@type":"Organization","@id":organizationId,name:"Ngọc Thủy Tiên"},inLanguage:"vi"}}/><div className="store-wrap"><Breadcrumb title={r.title} section="Kiến thức nhà vườn" href="/kien-thuc"/><article className="store-editorial"><header className="store-intro"><p className="store-kicker">{cat?.name||"Kiến thức nhà vườn"}</p><h1>{r.title}</h1>{r.summary&&<p>{r.summary}</p>}<small>Ngọc Thủy Tiên · <time dateTime={r.date}>{r.date.slice(0,10).split("-").reverse().join("/")}</time></small></header>{r.image&&<div className="store-editorial-photo"><Image src={r.image} alt={r.title} fill sizes="(max-width:900px) 92vw, 920px" priority/></div>}<div className="store-prose" dangerouslySetInnerHTML={{__html:r.html}}/><aside className="store-callout"><h2>Cần tư vấn cho vườn của bạn?</h2><p>Trao đổi với đội ngũ kỹ thuật Ngọc Thủy Tiên về điều kiện canh tác thực tế.</p><a href="tel:0966926778" className="premium-primary">Gọi hỗ trợ kỹ thuật</a></aside></article><section className="store-related"><h2>Bài viết liên quan</h2>{related.map(p=><Link prefetch={false} key={p.slug} href={"/bai-viet/"+p.slug}>{p.title}</Link>)}<Link prefetch={false} href="/kien-thuc">Xem tất cả bài viết</Link></section></div></StorefrontShell>;}
