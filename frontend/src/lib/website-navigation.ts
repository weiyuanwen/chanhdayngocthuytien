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
  return links.filter(link => link.visible);
}
