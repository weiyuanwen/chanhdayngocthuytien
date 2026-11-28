"use client";

import { useEffect, useState } from "react";
import { TechnicalVideos } from "@/components/technical-videos";
import { ContactFloat } from "@/components/contact-float";
import type { HomepageContent } from "@/lib/homepage-content";

export function VideoLibrary() {
  const [content, setContent] = useState<HomepageContent>();
  const [failed, setFailed] = useState(false);
  const [attempt, setAttempt] = useState(0);

  useEffect(() => {
    const controller = new AbortController();
    fetch("/api/homepage", { signal: controller.signal })
      .then((response) => {
        if (!response.ok) throw new Error("Could not load videos");
        return response.json() as Promise<HomepageContent>;
      })
      .then(setContent)
      .catch(() => { if (!controller.signal.aborted) setFailed(true); });
    return () => controller.abort();
  }, [attempt]);

  const groups = content?.video_categories ?? [];

  if (failed) {
    return <div role="status" className="video-library-state">
      <p>Chưa tải được danh sách video.</p>
      <button className="premium-link" type="button" onClick={() => { setFailed(false); setAttempt((value) => value + 1); }}>Thử lại</button>
    </div>;
  }

  if (!content) return <p role="status" className="video-library-state">Đang tải video…</p>;

  return <>
    {groups.length > 0 && <nav className="video-library-nav" aria-label="Danh mục video">
      {groups.map((group) => <a key={group.key} href={`#${group.key}`}>{group.title}</a>)}
    </nav>}
    {groups.length === 0 && <p className="video-library-state">Chưa có danh mục video được xuất bản.</p>}
    {groups.map((group) => <section key={group.key} id={group.key} className="video-library-group" aria-labelledby={`title-${group.key}`}>
      <h2 id={`title-${group.key}`}>{group.title}</h2>
      {group.videos.length ? <TechnicalVideos videos={group.videos} grid /> : <p>Chưa có video trong danh mục này.</p>}
    </section>)}
    <ContactFloat content={content} />
  </>;
}
