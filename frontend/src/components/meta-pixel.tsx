"use client";

import { useEffect, useState } from "react";
import { MetaPixelTracker } from "@/components/meta-pixel-tracker";

export function MetaPixel() {
  const [pixelId, setPixelId] = useState<string | null>(null);

  useEffect(() => {
    const controller = new AbortController();
    let idleId: number | undefined;
    let fallback: number | undefined;
    let started = false;

    const loadPixel = () => {
      if (started || controller.signal.aborted) return;
      started = true;
      fetch("/api/the-meta", { signal: controller.signal, cache: "no-store" })
        .then((response) => (response.ok ? response.json() : null))
        .then((payload: unknown) => {
          if (!payload || typeof payload !== "object" || !("pixelId" in payload)) return;
          const id = payload.pixelId;
          if (typeof id === "string" && /^\d{1,30}$/.test(id)) setPixelId(id);
        })
        .catch(() => {
          // Analytics is optional; keep the page usable when the backend is unavailable.
        });
    };

    const idleWindow = window as Window & {
      requestIdleCallback?: (callback: IdleRequestCallback, options?: IdleRequestOptions) => number;
      cancelIdleCallback?: (id: number) => void;
    };

    if (idleWindow.requestIdleCallback) {
      idleId = idleWindow.requestIdleCallback(loadPixel, { timeout: 3000 });
    } else {
      fallback = window.setTimeout(loadPixel, 1200);
    }

    return () => {
      controller.abort();
      if (idleId !== undefined) idleWindow.cancelIdleCallback?.(idleId);
      if (fallback !== undefined) window.clearTimeout(fallback);
    };
  }, []);

  return pixelId ? <MetaPixelTracker pixelId={pixelId} /> : null;
}
