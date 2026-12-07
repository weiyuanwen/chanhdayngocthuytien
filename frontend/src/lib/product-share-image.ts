import { seedlingNavigation } from "@/data/seedling-navigation";
import { siteUrl } from "@/lib/site-seo";

export function productShareImage(slug: string, title: string) {
  if (!seedlingNavigation.some(seedling => seedling.slug === slug)) return undefined;
  return {
    url: siteUrl(`/images/social/giong-${slug}.jpg`),
    width: 1200,
    height: 630,
    alt: title,
  };
}
