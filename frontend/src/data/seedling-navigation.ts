export const seedlingNavigation = [
  { name: "NTT ONE", slug: "chanh-day-ntt-one" },
  { name: "NTT GOLD", slug: "chanh-day-ntt-gold" },
  { name: "Đài Nông 1", slug: "chanh-day-dai-nong-1" },
  { name: "SUMMIT", slug: "chanh-day-summit" },
] as const;

export function productPath(slug: string) {
  return `/san-pham/${encodeURIComponent(slug.replace(/^giong-/, ""))}`;
}
