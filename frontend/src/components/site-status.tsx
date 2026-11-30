import Link from "next/link";
import "@/app/status-page.css";

export function SiteStatus({ title, message, onRetry }: {
  title: string;
  message: string;
  onRetry?: () => void;
}) {
  return (
    <main className="site-status">
      <section>
        <p>Nhà vườn Ngọc Thủy Tiên</p>
        <h1>{title}</h1>
        <p>{message}</p>
        <nav aria-label="Bạn có thể">
          {onRetry && <button type="button" className="site-status-primary" onClick={onRetry}>Thử lại</button>}
          <Link className={onRetry ? undefined : "site-status-primary"} href="/">Về trang chủ</Link>
          <a href="tel:0987358181">Gọi 0987 35 81 81</a>
        </nav>
      </section>
    </main>
  );
}
