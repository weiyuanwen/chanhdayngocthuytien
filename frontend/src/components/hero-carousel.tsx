"use client";

import Image from "next/image";
import { useEffect, useState } from "react";
import { Button } from "@/components/ui/button";

const slides = [
  {
    src: "/images/banner-chanh-day.webp",
    alt: "Nhà vườn Ngọc Thủy Tiên cung cấp cây giống chanh dây chất lượng cao",
    label: "Cây giống khỏe · Đồng đều · Chăm sóc kỹ lưỡng",
  },
  {
    src: "https://chanhdayngocthuytien.vn/wp-content/uploads/2026/06/cay-giong-chanh-day-ngoc-thuy-tien.jpg",
    alt: "Cây giống chanh dây tại vườn ươm Ngọc Thủy Tiên",
    label: "Ươm dưỡng chỉn chu từ vườn ươm Gia Lai",
  },
  {
    src: "https://chanhdayngocthuytien.vn/wp-content/uploads/2026/06/giong-chanh-day-NTT-ONE-300x300.jpg",
    alt: "Giống chanh dây NTT One",
    label: "Tìm giống phù hợp với điều kiện vườn của bạn",
  },
];

export function HeroCarousel() {
  const [active, setActive] = useState(0);

  useEffect(() => {
    const timer = window.setInterval(() => setActive((index) => (index + 1) % slides.length), 5500);
    return () => window.clearInterval(timer);
  }, []);

  return (
    <section className="hero-carousel container" aria-label="Giới thiệu nhà vườn">
      <div className="hero-carousel-frame">
        {slides.map((slide, index) => (
          <div key={slide.src} className={`hero-slide slide-${index}${active === index ? " is-active" : ""}`} aria-hidden={active !== index}>
            <Image src={slide.src} alt={slide.alt} fill priority={index === 0} sizes="(max-width: 700px) 100vw, 1200px" />
          </div>
        ))}
      </div>
      <div className="hero-carousel-controls">
        <span className="hero-slide-caption">{slides[active].label}</span>
        <div className="hero-slide-actions">
          <Button asChild size="sm" className="hero-order-button"><a href="#products">Khám phá sản phẩm</a></Button>
        </div>
      </div>
      <div className="hero-carousel-bottom">
        <span>CHĂM CÂY TỪ GỐC · VỮNG VÀNG MÙA VỤ</span>
        <div className="slide-dots" role="group" aria-label="Chọn ảnh giới thiệu">
          {slides.map((slide, index) => <button key={slide.src} aria-label={`Ảnh ${index + 1}: ${slide.label}`} aria-current={active === index} onClick={() => setActive(index)} />)}
          <span>{String(active + 1).padStart(2, "0")} / {String(slides.length).padStart(2, "0")}</span>
        </div>
      </div>
    </section>
  );
}
