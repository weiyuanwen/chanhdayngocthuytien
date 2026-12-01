// Keep the storefront shell stable while the dynamic slug is resolved.
// The URL-specific skeleton is selected by the pathname in a tiny client boundary.
import { DynamicPageSkeleton } from "@/components/dynamic-page-skeleton";
export default function Loading(){return <DynamicPageSkeleton/>;}
