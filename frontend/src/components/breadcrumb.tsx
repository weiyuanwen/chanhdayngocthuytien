import { Fragment } from "react";
import Link from "next/link";
import { JsonLd } from "./json-ld";
import { siteUrl } from "@/lib/site-seo";

type Crumb = { href: string; label: string };

export function Breadcrumb({ current, parents = [] }: { current: string; parents?: Crumb[] }) {
  const trail = [{ href: "/#trang-chu", label: "Trang chủ" }, ...parents];

  return <>
    <JsonLd data={{
      "@context": "https://schema.org",
      "@type": "BreadcrumbList",
      itemListElement: [
        ...trail.map(({ href, label }, i) => ({ "@type": "ListItem", position: i + 1, name: label, item: siteUrl(href) })),
        { "@type": "ListItem", position: trail.length + 1, name: current },
      ],
    }} />
    <nav className="article-breadcrumb" aria-label="Đường dẫn">
      {trail.map(({ href, label }) => <Fragment key={href}>
        <Link href={href}>{label}</Link>
        <span aria-hidden="true">/</span>
      </Fragment>)}
      <span aria-current="page">{current}</span>
    </nav>
  </>;
}
