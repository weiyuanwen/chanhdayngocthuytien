import "server-only";
import media from "./product-media.json";

const manifest = media as Record<string, {variants: {url:string; width:number}[]}>;

// The snapshot is already sanitized by the publication pipeline. Only add
// responsive attributes for exact, known local images; keep the source and alt.
export function responsiveProductEditorial(html: string): string {
  return html.replace(/<img\b[^>]*>/gi, tag => {
    if (/\s(?:srcset|sizes)\s*=/i.test(tag)) return tag;
    const src = tag.match(/\ssrc="(\/images\/migrated\/[a-f0-9]+\.webp)"/i)?.[1];
    const variants = src ? manifest[src]?.variants : undefined;
    if (!variants || variants.length < 2) return tag;
    const srcSet = variants.map(v => v.url + " " + v.width + "w").join(", ");
    return tag.replace(/\s*\/?>$/, ' srcset="' + srcSet + '" sizes="(max-width:767px) calc(100vw - 32px), (max-width:960px) calc(100vw - 40px), 920px">');
  });
}
