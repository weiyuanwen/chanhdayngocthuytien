"use client";

import Image from "next/image";
import { useEffect, useRef, useState } from "react";
import { ArrowLeft, ArrowRight, Play, X } from "lucide-react";

export function TechnicalVideos({ videos, nested = false }: { videos: readonly { id: string; title: string }[]; nested?: boolean }) {
  const SectionHeading = nested ? "h3" : "h2";
  const VideoHeading = nested ? "h4" : "h3";
  const rail = useRef<HTMLDivElement>(null);
  const [index, setIndex] = useState(0);
  const target = useRef<number | null>(null);
  const [playing, setPlaying] = useState<string | null>(null);
  const playButtons = useRef(new Map<string, HTMLButtonElement>());
  useEffect(() => {
    const element = rail.current;
    if (!element) return;
    let frame = 0;
    let timer: ReturnType<typeof setTimeout> | undefined;
    const update = () => {
      frame = 0;
      const cards = Array.from(element.children) as HTMLElement[];
      const left = element.scrollLeft;
      let nearest = 0;
      cards.forEach((card, i) => {
        if (Math.abs(card.offsetLeft - left) < Math.abs(cards[nearest].offsetLeft - left)) nearest = i;
      });
      if (left >= element.scrollWidth - element.clientWidth - 2 && left > 2) nearest = cards.length - 1;
      setIndex(nearest);
    };
    const schedule = () => {
      if (!frame) frame = requestAnimationFrame(update);
      clearTimeout(timer);
      timer = setTimeout(() => {
        target.current = null;
      }, 160);
    };
    const cancel = () => {
      target.current = null;
    };
    element.addEventListener("pointerdown", cancel, { passive: true });
    element.addEventListener("wheel", cancel, { passive: true });
    element.addEventListener("scroll", schedule, { passive: true });
    window.addEventListener("resize", schedule, { passive: true });
    schedule();
    return () => {
      clearTimeout(timer);
      cancelAnimationFrame(frame);
      element.removeEventListener("scroll", schedule);
      element.removeEventListener("pointerdown", cancel);
      element.removeEventListener("wheel", cancel);
      window.removeEventListener("resize", schedule);
    };
  }, []);
  function step(direction: number) {
    const el = rail.current;
    if (!el) return;
    const next = Math.max(0, Math.min(videos.length - 1, (target.current ?? index) + direction));
    target.current = next;
    const card = el.children[next] as HTMLElement | undefined;
    if (card)
      el.scrollTo({
        left: next === videos.length - 1 ? el.scrollWidth - el.clientWidth : card.offsetLeft,
        behavior: matchMedia("(prefers-reduced-motion: reduce)").matches ? "instant" : "smooth",
      });
  }
  function close(id: string) {
    setPlaying(null);
    requestAnimationFrame(() => playButtons.current.get(id)?.focus({ preventScroll: true }));
  }
  return (
    <div className="technical-videos">
      <div className="technical-heading">
        <div>
          <SectionHeading>Kinh nghiệm trồng chanh dây</SectionHeading>
        </div>
        <div className="technical-controls">
          <button type="button" aria-label="Video trước" disabled={index === 0} onClick={() => step(-1)}>
            <ArrowLeft size={20} />
          </button>
          <span aria-live="polite">
            {index + 1} / {videos.length}
          </span>
          <button
            type="button"
            aria-label="Video tiếp theo"
            disabled={index === videos.length - 1}
            onClick={() => step(1)}
          >
            <ArrowRight size={20} />
          </button>
        </div>
      </div>
      <div
        className="technical-rail"
        ref={rail}
        tabIndex={0}
        aria-label="Danh sách video kỹ thuật, vuốt ngang để xem thêm"
      >
        {videos.map((v) => (
          <article className="technical-card" key={v.id}>
            <div className="technical-poster">
              {playing === v.id ? (
                <>
                  <iframe
                    src={
                      "https://www.youtube-nocookie.com/embed/" +
                      v.id +
                      "?autoplay=1&mute=1&playsinline=1&rel=0"
                    }
                    title={v.title}
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                    referrerPolicy="strict-origin-when-cross-origin"
                    allowFullScreen
                  />
                  <button
                    className="technical-close"
                    type="button"
                    aria-label="Đóng video"
                    onClick={() => close(v.id)}
                  >
                    <X size={20} />
                  </button>
                </>
              ) : (
                <button
                  type="button"
                  className="technical-play"
                  ref={(node) => {
                    if (node) playButtons.current.set(v.id, node);
                    else playButtons.current.delete(v.id);
                  }}
                  onClick={() => {
                    setPlaying(v.id);
                    requestAnimationFrame(() =>
                      rail.current
                        ?.querySelector<HTMLButtonElement>(".technical-close")
                        ?.focus({ preventScroll: true }),
                    );
                  }}
                  aria-label={"Xem video: " + v.title}
                >
                  <Image
                    src={"/images/videos/" + v.id + ".jpg"}
                    alt=""
                    fill
                    sizes="(max-width: 640px) 84vw, (max-width: 900px) 45vw, 30vw"
                  />
                  <span className="technical-play-icon">
                    <Play size={24} fill="currentColor" />
                  </span>
                </button>
              )}
            </div>
            <VideoHeading>{v.title}</VideoHeading>
            {playing === v.id && (
              <p className="technical-playback-note">
                Video tự phát không tiếng. Bật âm thanh trong trình phát.{" "}
                <a href={"https://www.youtube.com/watch?v=" + v.id} target="_blank" rel="noreferrer">
                  Mở YouTube nếu không phát được
                </a>
                .
              </p>
            )}
          </article>
        ))}
      </div>
    </div>
  );
}
