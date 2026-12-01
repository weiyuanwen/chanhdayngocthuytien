"use client";
import { usePathname } from "next/navigation";
import { PageSkeleton, type SkeletonVariant } from "@/components/page-skeleton";
const products = new Set(["giong-chanh-day-ntt-one","giong-chanh-day-ntt-gold","giong-chanh-day-dai-nong-1","giong-chanh-day-summit"]);
export function DynamicPageSkeleton(){
  const slug=(usePathname()||"/").split("/").filter(Boolean)[0]||"";
  const variant:SkeletonVariant=products.has(slug)?"product":["cua-hang","giong-chanh-day-ngoc-thuy-tien"].includes(slug)?"listing":slug==="gio-hang"?"cart":slug==="thanh-toan"?"checkout":"content";
  return <PageSkeleton variant={variant}/>;
}
