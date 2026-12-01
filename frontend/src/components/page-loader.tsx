import Image from "next/image";
import styles from "./page-loader.module.css";

export function PageLoaderMark() {
  return <span className={styles.mark} data-brand-loader aria-hidden="true">
    <Image src="/icon.png" alt="" width={44} height={44} unoptimized />
  </span>;
}

export function PageLoader() {
  return <div className={styles.screen} role="status">
    <PageLoaderMark />
    <span className={styles.visuallyHidden}>Đang tải trang</span>
  </div>;
}
