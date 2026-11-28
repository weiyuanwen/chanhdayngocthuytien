import { Breadcrumb } from "@/components/breadcrumb";
import type { Metadata } from "next";
import Image from "next/image";
import Link from "next/link";
import { DealerForm } from "./dealer-form";
import "./dealer.css";

const title = "Đăng ký đại lý giống chanh dây | Ngọc Thủy Tiên";
const description = "Để lại thông tin để nhận tư vấn về giống, số lượng nhập và giao hàng theo khu vực.";

export const metadata: Metadata = {
  title,
  description,
  alternates: { canonical: "/dang-ky-dai-ly" },
  robots: { index: false },
  openGraph: {
    title, description, url: "/dang-ky-dai-ly", type: "website", locale: "vi_VN",
    images: [{ url: "/images/social/og-home.jpg", alt: "Vườn ươm Ngọc Thủy Tiên" }],
  },
};

export default function DealerPage() {
  return (
    <main className="dealer-page">
      <div className="dealer-wrap">
        <Link href="/" className="dealer-brand">
          <Image src="/images/logo-ngoc-thuy-tien.png" alt="" width={44} height={44} />
          <span>Giống Chanh Dây Ngọc Thủy Tiên</span>
        </Link>
        <Breadcrumb current="Đăng ký đại lý" />
        <DealerForm />
      </div>
    </main>
  );
}
