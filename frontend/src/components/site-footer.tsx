"use client";

import Image from "next/image";
import Link from "next/link";
import { useEffect, useState } from "react";
import { CompanyMap } from "@/components/premium-home";
import type { HomepageContent } from "@/lib/homepage-content";

export function SiteFooter() {
  const [content, setContent] = useState<HomepageContent>();

  useEffect(() => {
    const controller = new AbortController();
    fetch("/api/homepage", { signal: controller.signal })
      .then((response) => response.ok ? response.json() as Promise<HomepageContent> : undefined)
      .then((result) => { if (result && !controller.signal.aborted) setContent(result); })
      .catch(() => {});
    return () => controller.abort();
  }, []);

  return <div className="premium-home site-footer-shell">
    <footer className="footer">
      <div className="container footer-main">
        <div className="footer-brand">
          <a href="/" className="brand" aria-label="Giống Chanh Dây Ngọc Thủy Tiên">
            <Image className="footer-logo" src="/images/logo-ngoc-thuy-tien.png" alt="Logo Ngọc Thủy Tiên" width={499} height={500}/>
          </a>
          <p>Ngọc Thủy Tiên chuyên sản xuất và cung cấp cây giống chanh dây khỏe mạnh, đồng đều; đồng hành cùng nhà vườn từ lựa chọn giống đến kỹ thuật canh tác.</p>
          <strong className="footer-company">CÔNG TY TNHH SX &amp; TM NGỌC THỦY TIÊN</strong>
          <span className="footer-tax">MSDN: 5901198058</span>
        </div>

        <div className="footer-group">
          <h3>CÂY GIỐNG CHANH DÂY</h3>
          <a href="/san-pham/chanh-day-ntt-one">Giống Chanh Dây NTT ONE</a>
          <a href="/san-pham/chanh-day-ntt-gold">Giống Chanh Dây NTT GOLD</a>
          <a href="/san-pham/chanh-day-dai-nong-1">Giống Chanh Dây Đài Nông 1</a>
          <a href="/san-pham/chanh-day-summit">Giống Chanh Dây SUMMIT</a>
          <a href="/#products">Xem Tất Cả Cây Giống</a>
        </div>

        <div className="footer-group">
          <h3>KIẾN THỨC NHÀ VƯỜN</h3>
          <a href="/bai-viet">Kỹ Thuật Trồng Chanh Dây</a>
          <a href="/bai-viet">Chăm Sóc Chanh Dây</a>
          <a href="/bai-viet">Bệnh Hại Chanh Dây</a>
          <a href="/bai-viet">Dinh Dưỡng Chanh Dây</a>
          <Link href="/video-ky-thuat">Video Kỹ Thuật</Link>
          <a href="/lien-he">Liên Hệ Kỹ Thuật</a>
        </div>

        <div className="footer-group footer-contact-info">
          <h3>LIÊN HỆ NGỌC THỦY TIÊN</h3>
          <div className="footer-contact-item"><strong>ĐỊA CHỈ</strong><span>{content?.contact_address ?? "Thôn Hăngring, Xã Chư Sê, Tỉnh Gia Lai"}</span></div>
          <div className="footer-contact-item"><strong>CHĂM SÓC KHÁCH HÀNG</strong><a href={`tel:${content?.contact_phone ?? "0987358181"}`}>{content?.contact_phone ?? "0987 35 81 81"}</a></div>
          <div className="footer-contact-item"><strong>HỖ TRỢ KỸ THUẬT</strong><a href={`tel:${content?.technical_phone ?? "0966926778"}`}>{content?.technical_phone ?? "0966 92 6778"}</a></div>
          <div className="footer-contact-item"><strong>EMAIL</strong><a href={`mailto:${content?.contact_email ?? "ngocthuytiengialai@gmail.com"}`}>{content?.contact_email ?? "ngocthuytiengialai@gmail.com"}</a></div>
          <div className="footer-socials">
            <a href={content?.facebook_url ?? "https://www.facebook.com/chanhdayngocthuytien/"} target="_blank" rel="noreferrer">Facebook</a>
            <a href={content?.zalo_url ?? "https://zalo.me/0987358181"} target="_blank" rel="noreferrer">Zalo</a>
            <Link href="/video-ky-thuat">Video kỹ thuật</Link>
          </div>
        </div>

        <CompanyMap src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d11831.798014399657!2d108.07458915860833!3d13.713761926992506!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x316e831b721b9f7b:0x476dd776c7af1e6a!2zQ8O0bmcgdHkgVE5ISCBTWCAmIFRNIE5n4buNYyBUaHXhu7cgVGnDqm4!5e0!3m2!1svi!2s!4v1781403816412!5m2!1svi!2s"/>
      </div>

      <div className="container footer-legal">
        <a href="/trang/chinh-sach-bao-mat-thong-tin">Bảo mật</a>
        <Link href="/trang/giao-hang-van-chuyen">Vận chuyển</Link>
        <Link href="/trang/chinh-sach-thanh-toan">Thanh toán</Link>
        <a href="/trang/chinh-sach-doi-tra-hang">Đổi trả</a>
        <Link href="/trang/chinh-sach-gia">Chính sách giá</Link>
        <a href="/lien-he">Liên hệ</a>
      </div>
      <div className="container footer-bottom"><span>© 2026 <strong>Công Ty TNHH SX &amp; TM Ngọc Thủy Tiên</strong></span><a href="/">Trang chủ</a></div>
    </footer>
  </div>;
}
