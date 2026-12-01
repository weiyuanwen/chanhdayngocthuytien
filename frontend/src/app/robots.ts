import type { MetadataRoute } from "next";
import { canonicalOrigin } from "@/data/storefront";
export default function robots():MetadataRoute.Robots{return {rules:{userAgent:"*",allow:"/",disallow:["/api/","/gio-hang","/thanh-toan","/tai-khoan"]},sitemap:canonicalOrigin+"/sitemap.xml"};}
