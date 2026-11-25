"use client";

import { useEffect, useRef, useState } from "react";

export function HeroBackgroundVideo({
  src = "/videos/vuon-uom-hero.mp4",
}: { src?: string }) {
  const video = useRef<HTMLVideoElement>(null);
  const [enabled, setEnabled] = useState(false);
  const [requested, setRequested] = useState(false);
  const [inView, setInView] = useState(false);
  const [ready, setReady] = useState(false);

  useEffect(() => {
    const preference = window.matchMedia("(prefers-reduced-motion: reduce)");
    const update = () => {
      setEnabled(document.readyState === "complete" && !preference.matches);
      if (preference.matches) {
        setRequested(false);
        setReady(false);
      }
    };
    if (document.readyState === "complete") update();
    else window.addEventListener("load", update, { once: true });
    preference.addEventListener("change", update);

    return () => {
      window.removeEventListener("load", update);
      preference.removeEventListener("change", update);
    };
  }, []);

  useEffect(() => {
    if (!enabled || !video.current) return;
    const observer = new IntersectionObserver(([entry]) => {
      const visible = entry.isIntersecting && entry.intersectionRatio >= 0.1;
      setInView(visible);
      if (visible) setRequested(true);
    }, { threshold: 0.1 });
    observer.observe(video.current);
    return () => observer.disconnect();
  }, [enabled]);

  useEffect(() => {
    const player = video.current;
    if (!player) return;
    if (enabled && requested && inView) void player.play().catch(() => {});
    else player.pause();
  }, [enabled, inView, requested, src]);

  return (
    <video
      ref={video}
      className="hero-background-video"
      data-ready={ready && enabled}
      src={enabled && requested ? src : undefined}
      preload="none"
      loop
      muted
      playsInline
      aria-hidden="true"
      onPlaying={() => setReady(true)}
      onError={() => setReady(false)}
    />
  );
}
