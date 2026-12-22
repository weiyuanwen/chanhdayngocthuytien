import Link from "next/link";
import { featuredNavigation } from "@/data/featured-navigation";
import styles from "./featured-navigation.module.css";

export function FeaturedNavigation() {
  return <nav className={styles.navigation} aria-labelledby="explore-site-title">
    <h2 id="explore-site-title">Khám phá nhà vườn</h2>
    <ul>{featuredNavigation.map(({ href, label, description }) => <li key={href}>
      <Link href={href} prefetch={false}><strong>{label}</strong><span>{description}</span></Link>
    </li>)}</ul>
  </nav>;
}
