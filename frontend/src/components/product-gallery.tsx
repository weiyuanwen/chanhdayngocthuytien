"use client";
import { ProductMedia } from "./product-media";
import { useEffect, useRef, useState } from "react";
import { ChevronLeft, ChevronRight } from "lucide-react";

export function ProductGallery({ images, title }: { images: { url: string; alt: string }[]; title: string }) {
  const [active, setActive] = useState(0);
  const [visited, setVisited] = useState(() => new Set([0]));
  const rail = useRef<HTMLDivElement>(null);
  const thumbs = useRef<HTMLDivElement>(null);
  const requested = useRef<number | null>(null);
  const timer = useRef<ReturnType<typeof setTimeout> | null>(null);

  useEffect(() => {
    const element = rail.current;
    if (!element) return;
    let frame = 0;
    const update = () => {
      frame = 0;
      const index = Math.max(
        0,
        Math.min(images.length - 1, Math.round(element.scrollLeft / (element.clientWidth || 1))),
      );
      setActive(index);
      setVisited((previous) => previous.has(index) ? previous : new Set([...previous, index]));
      const strip = thumbs.current,
        thumb = strip?.children[index] as HTMLElement | undefined;
      if (strip && thumb) {
        const left = thumb.offsetLeft - strip.offsetLeft;
        if (left < strip.scrollLeft || left + thumb.offsetWidth > strip.scrollLeft + strip.clientWidth)
          strip.scrollTo({ left: left - (strip.clientWidth - thumb.offsetWidth) / 2, behavior: "instant" });
      }
    };
    const scroll = () => {
      if (!frame) frame = requestAnimationFrame(update);
      if (timer.current) clearTimeout(timer.current);
      timer.current = setTimeout(() => {
        requested.current = null;
      }, 140);
    };
    const cancel = () => {
      requested.current = null;
    };
    element.addEventListener("scroll", scroll, { passive: true });
    element.addEventListener("pointerdown", cancel, { passive: true });
    element.addEventListener("wheel", cancel, { passive: true });
    const observer = new ResizeObserver(() => {
      if (!frame) frame = requestAnimationFrame(update);
    });
    observer.observe(element);
    return () => {
      cancelAnimationFrame(frame);
      if (timer.current) clearTimeout(timer.current);
      element.removeEventListener("scroll", scroll);
      element.removeEventListener("pointerdown", cancel);
      element.removeEventListener("wheel", cancel);
      observer.disconnect();
    };
  }, [images.length]);
  function choose(index: number) {
    const element = rail.current;
    if (!element || !images.length) return;
    const next = Math.max(0, Math.min(images.length - 1, index));
    requested.current = next;
    setVisited((previous) => previous.has(next) ? previous : new Set([...previous, next]));
    element.scrollTo({
      left: element.clientWidth * next,
      behavior: matchMedia("(prefers-reduced-motion: reduce)").matches ? "instant" : "smooth",
    });
  }
  function step(direction: number) {
    choose((requested.current ?? active) + direction);
  }
  return (
    <div className="store-gallery">
      <div className="store-gallery-stage">
        <div
          className="store-gallery-main"
          ref={rail}
          tabIndex={images.length > 1 ? 0 : undefined}
          role="region"
          aria-label={"Ảnh " + title + " — vuốt ngang hoặc dùng phím mũi tên"}
          onKeyDown={(event) => {
            if (
              event.key === "ArrowLeft" ||
              event.key === "ArrowRight" ||
              event.key === "Home" ||
              event.key === "End"
            ) {
              event.preventDefault();
              if (event.key === "Home") choose(0);
              else if (event.key === "End") choose(images.length - 1);
              else step(event.key === "ArrowLeft" ? -1 : 1);
            }
          }}
        >
          {images.map((item, index) => (
            <div key={item.url} className="store-gallery-image" aria-hidden={index !== active} data-full-image={visited.has(index)}>
              <ProductMedia
                src={item.url}
                alt={item.alt || title}
                eager={index === 0}
                thumbnail={!visited.has(index)}
                originalOnDesktop
                sizes={visited.has(index) ? "(max-width:767px) calc(100vw - 32px), (max-width: 1280px) calc(48vw - 20px), 595px" : "(max-width:767px) 64px, 76px"}
              />
            </div>
          ))}
        </div>
        {images.length > 1 && (
          <>
            <button
              type="button"
              className="store-gallery-prev"
              aria-label="Ảnh trước"
              disabled={active === 0}
              onClick={() => step(-1)}
            >
              <ChevronLeft size={22} />
            </button>
            <button
              type="button"
              className="store-gallery-next"
              aria-label="Ảnh tiếp theo"
              disabled={active === images.length - 1}
              onClick={() => step(1)}
            >
              <ChevronRight size={22} />
            </button>
            <span className="store-gallery-count" aria-live="polite">
              {active + 1} / {images.length}
            </span>
          </>
        )}
      </div>
      <div className="store-thumbnails" ref={thumbs} aria-label="Ảnh sản phẩm">
        {images.map((item, index) => (
          <button
            key={item.url}
            type="button"
            aria-label={"Xem ảnh " + (index + 1)}
            aria-pressed={index === active}
            onClick={() => choose(index)}
          >
            <ProductMedia src={item.url} alt="" thumbnail sizes="(max-width:767px) 64px, 76px" />
          </button>
        ))}
      </div>
    </div>
  );
}
