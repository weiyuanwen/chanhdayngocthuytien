import { Fragment } from "react";
import Link from "next/link";

type Crumb = { href: string; label: string };

export function Breadcrumb({ current, parents = [] }: { current: string; parents?: Crumb[] }) {
  const trail = [{ href: "/#trang-chu", label: "Trang chủ" }, ...parents];

  return <nav className="article-breadcrumb" aria-label="Đường dẫn">
    {trail.map(({ href, label }) => <Fragment key={href}>
      <Link href={href}>{label}</Link>
      <span aria-hidden="true">/</span>
    </Fragment>)}
    <span aria-current="page">{current}</span>
  </nav>;
}
