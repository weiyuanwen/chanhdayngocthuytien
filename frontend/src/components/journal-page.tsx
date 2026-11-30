import Link from "next/link";
import { Breadcrumb } from "./storefront-shell";
import { JournalBrowser } from "./journal-browser";
import { articleCard,categories,posts } from "@/data/storefront";
export function JournalPage({category,query="",page=1}:{category?:string;query?:string;page?:number}){
 const cat=categories.find(c=>c.slug===category);const title=cat?.name||"Kiến thức nhà vườn";
 const items=(cat?posts.filter(p=>p.categories.includes(cat.id)):posts).map(articleCard);
 return <div className="store-wrap"><Breadcrumb title={title} section={cat?"Kiến thức nhà vườn":undefined} href="/kien-thuc"/><header className="store-intro"><p className="store-kicker">GÓC NHÀ VƯỜN</p><h1>{title}</h1><p>Khám phá kinh nghiệm thực tế về cây giống, kỹ thuật trồng và chăm sóc chanh dây cùng Ngọc Thủy Tiên.</p></header><nav className="store-tabs" aria-label="Danh mục bài viết"><Link prefetch={false} href="/kien-thuc" aria-current={!cat?"page":undefined}>Tất cả</Link>{categories.filter(c=>c.count>0||c.slug===category).map(c=><Link prefetch={false} key={c.id} href={"/category/"+c.slug} aria-current={cat?.id===c.id?"page":undefined}>{c.name}</Link>)}</nav><JournalBrowser key={(category||"all")+"|"+query+"|"+page} items={items} initialQuery={query} initialPage={page}/></div>;
}
