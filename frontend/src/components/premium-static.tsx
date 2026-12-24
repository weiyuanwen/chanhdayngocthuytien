import Link from "next/link";
import { preload } from "react-dom";
import { HeroBackgroundVideo } from "@/components/hero-background-video";

const heroAvifSrcSet = "/images/nursery/nursery-480.avif 480w, /images/nursery/nursery-800.avif 800w, /images/nursery/nursery-1200.avif 1200w, /images/nursery/nursery-1600.avif 1600w";
const heroSizes = "(max-width: 640px) 100vw, 51vw";

export function PremiumHero() {
  // Start the LCP image from <head> instead of waiting for the streamed markup.
  preload("/images/nursery/nursery-800.avif", { as: "image", type: "image/avif", imageSrcSet: heroAvifSrcSet, imageSizes: heroSizes, fetchPriority: "high" });
  return <>
    <section className="premium-hero" id="trang-chu" tabIndex={-1}>
      <div className="premium-hero-copy">
        <p className="premium-kicker">VƯỜN ƯƠM TẠI CHƯ SÊ · GIA LAI</p>
        <h1>Giống chanh dây<br/>{" "}<span>Ngọc Thủy Tiên</span></h1>
        <p className="premium-hero-lead">Vườn ươm Ngọc Thủy Tiên tại Gia Lai tư vấn chọn giống chanh dây cho nhà vườn Tây Nguyên theo điều kiện đất, khí hậu và mục tiêu canh tác.</p>
        <div className="premium-actions"><a className="premium-primary" href="#san-pham">Khám phá cây giống</a><a className="premium-link" href="tel:0987358181">Tư vấn chọn giống</a></div>
        <p className="premium-hero-note">Hỗ trợ kỹ thuật sau trồng · <Link prefetch={false} href="/chinh-sach-doi-tra-hang">Chính sách đổi trả</Link></p>
      </div>
      <div className="premium-hero-photo">{/* Pre-generated AVIF and WebP eliminate runtime image transformation for LCP. */}
        <picture><source type="image/avif" srcSet={heroAvifSrcSet} sizes={heroSizes}/>
        <img src="/images/nursery/nursery-800.webp" srcSet="/images/nursery/nursery-480.webp 480w, /images/nursery/nursery-800.webp 800w, /images/nursery/nursery-1200.webp 1200w, /images/nursery/nursery-1600.webp 1600w" sizes="(max-width: 640px) 100vw, 51vw" alt="Vườn ươm cây giống chanh dây Ngọc Thủy Tiên tại Gia Lai" width={800} height={600} fetchPriority="high" decoding="async"/></picture>
        <HeroBackgroundVideo
          src="/videos/vuon-uom-hero.mp4"
          playbackRate={0.75}
        />
        <span className="premium-photo-label">CHƯ SÊ · GIA LAI</span></div>
    </section>
    <section className="premium-proof" id="nang-luc-vuon-uom" aria-label="Năng lực và chính sách"><div className="container premium-proof-grid">
      <div><strong>5.000+ m²</strong><span>Diện tích vườn ươm</span><Link prefetch={false} href="/gioi-thieu">Thông tin công ty</Link></div>
      <div><strong>~1 triệu cây</strong><span>Cung ứng mỗi năm</span><Link prefetch={false} href="/gioi-thieu">Thông tin công ty</Link></div>
      <div><strong>Gửi bù cây hư hại</strong><span>Thông báo trong 24 giờ</span><Link prefetch={false} href="/chinh-sach-doi-tra-hang">Xem điều kiện</Link></div>
      <div><strong>Chăm sóc khách hàng</strong><span>Trước và sau khi trồng</span><a href="tel:0987358181">0987 35 81 81</a></div>
    </div></section>
  </>;
}

export function NurseryJourney() {
  return (
    <section className="premium-journey premium-journey-video" id="hanh-trinh-cay-giong">
      <div className="premium-journey-stage container">
        <div className="premium-journey-copy">
          <p className="premium-kicker">TỪ GIỐNG ĐẾN MÙA VỤ</p>
          <h2>Từ vườn ươm.</h2>
          <p>Tham khảo nguồn giống và điều kiện canh tác trước khi đặt cây.</p>
          <a className="premium-link" href="tel:0987358181">Liên hệ chăm sóc khách hàng</a>
        </div>
        <div className="premium-journey-media">
          <picture className="premium-journey-picture">
            <source type="image/avif" srcSet="/images/nursery/nursery-480.avif 480w, /images/nursery/nursery-800.avif 800w, /images/nursery/nursery-1200.avif 1200w, /images/nursery/nursery-1600.avif 1600w" sizes="(max-width: 900px) 100vw, 58vw" />
            <img src="/images/nursery/nursery-800.webp" srcSet="/images/nursery/nursery-480.webp 480w, /images/nursery/nursery-800.webp 800w, /images/nursery/nursery-1200.webp 1200w, /images/nursery/nursery-1600.webp 1600w" sizes="(max-width: 900px) 100vw, 58vw" alt="Các luống cây giống tại vườn ươm" width={800} height={600} loading="lazy" decoding="async" />
          </picture>
          <HeroBackgroundVideo src="/videos/tu-vuon-uom.mp4" />
        </div>
      </div>
    </section>
  );
}
