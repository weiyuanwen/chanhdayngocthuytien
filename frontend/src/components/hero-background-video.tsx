"use client";

import { useEffect, useRef, useState } from "react";

export function HeroBackgroundVideo({ src = "/videos/vuon-uom-hero.mp4" , playbackRate = 1 }: { src?: string; playbackRate?: number }) {
  const video = useRef<HTMLVideoElement>(null);
  const [enabled, setEnabled] = useState(false);
  const [requested, setRequested] = useState(false);
  const [inView, setInView] = useState(false);
  const [ready, setReady] = useState(false);
  const [foreground, setForeground] = useState(true);

  useEffect(() => {
    const preference = window.matchMedia("(prefers-reduced-motion: reduce)");
    const connection = (
      navigator as Navigator & { connection?: EventTarget & { saveData?: boolean; effectiveType?: string } }
    ).connection;
    const update = () => {
      const constrained = connection?.saveData || /^(slow-)?2g$/.test(connection?.effectiveType ?? "");
      setEnabled(document.readyState === "complete" && !preference.matches && !constrained);
      if (preference.matches || constrained) {
        setRequested(false);
        setReady(false);
      }
    };
    if (document.readyState === "complete") update();
    else window.addEventListener("load", update, { once: true });
    const visibility = () => setForeground(!document.hidden);
    visibility();
    document.addEventListener("visibilitychange", visibility);
    connection?.addEventListener?.("change", update);
    preference.addEventListener("change", update);

    return () => {
      window.removeEventListener("load", update);
      preference.removeEventListener("change", update);
      connection?.removeEventListener?.("change", update);
      document.removeEventListener("visibilitychange", visibility);
    };
  }, []);

  useEffect(() => {
    if (!enabled || !video.current) return;
    const observer = new IntersectionObserver(
      ([entry]) => {
        const visible = entry.isIntersecting && entry.intersectionRatio >= 0.1;
        setInView(visible);
        if (visible) setRequested(true);
      },
      { threshold: 0.1 },
    );
    observer.observe(video.current);
    return () => observer.disconnect();
  }, [enabled]);

  useEffect(() => {
    const player = video.current;
    if (!player) return;
    player.playbackRate = playbackRate;
    if (enabled && requested && inView && foreground) void player.play().catch(() => {});
    else player.pause();
  }, [enabled, inView, requested, foreground, src, playbackRate]);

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
