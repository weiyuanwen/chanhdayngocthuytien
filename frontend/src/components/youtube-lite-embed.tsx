"use client";

import { useState } from "react";

type YouTubeLiteEmbedProps = {
  videoId: string;
  title: string;
  onPlay?: () => void;
};

export function YouTubeLiteEmbed({ videoId, title, onPlay }: YouTubeLiteEmbedProps) {
  const [playing, setPlaying] = useState(false);

  if (playing) {
    return (
      <iframe
        className="youtube-lite-player"
        src={`https://www.youtube-nocookie.com/embed/${videoId}?autoplay=1&rel=0`}
        title={title}
        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
        referrerPolicy="strict-origin-when-cross-origin"
        allowFullScreen
      />
    );
  }

  return (
    <button
      type="button"
      className="youtube-lite"
      aria-label={`Phát video: ${title}`}
      onClick={() => {
        onPlay?.();
        setPlaying(true);
      }}
    >
      {/* Native lazy image keeps YouTube's player JavaScript off the initial page load. */}
      {/* eslint-disable-next-line @next/next/no-img-element */}
      <img
        src={`https://i.ytimg.com/vi/${videoId}/hqdefault.jpg`}
        alt=""
        loading="lazy"
        decoding="async"
      />
      <span className="youtube-lite-play" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.14v13.72c0 .78.84 1.26 1.5.86l11-6.86a1 1 0 0 0 0-1.72l-11-6.86A1 1 0 0 0 8 5.14Z" /></svg>
      </span>
    </button>
  );
}
