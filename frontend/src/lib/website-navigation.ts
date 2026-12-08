import defaults from "@/data/default-navigation.json";

type MenuLink = { label: string; href: string; visible: boolean };
type MenuGroup = { label: string; visible: boolean; links: MenuLink[]; extra?: MenuLink[] };

export type WebsiteNavigation = {
  header_groups: MenuGroup[];
  header_links: MenuLink[];
  footer_groups: MenuGroup[];
  footer_links: MenuLink[];
};

export const defaultNavigation: WebsiteNavigation = defaults;

export function visibleMenuLinks(links: MenuLink[] = []) {
  return links.filter(link => link.visible).map(link => ({
    ...link,
    href: link.href.replace(/^\/trang(?=\/[a-z0-9-]+\/?(?:[?#]|$))/, ""),
  }));
}

const publicHashAliases: Record<string, string> = {
  home: "trang-chu",
  products: "san-pham",
  compare: "so-sanh-giong",
  calculator: "tinh-so-luong-cay",
  about: "nang-luc-vuon-uom",
  journey: "hanh-trinh-cay-giong",
  videos: "video-ky-thuat",
  contact: "lien-he",
  "article-content": "noi-dung-bai-viet",
};

export function localizePublicHash(href: string) {
  const match = href.match(/^(.*#)([^#]+)$/);
  if (!match) return href;
  const [, prefix, fragment] = match;
  const localized = publicHashAliases[fragment] ?? (fragment.startsWith("product-") ? `san-pham-${fragment.slice("product-".length)}` : fragment);
  return `${prefix}${localized}`;
}
