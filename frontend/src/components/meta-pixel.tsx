"use client";

import { useEffect, useState } from "react";
import { MetaPixelTracker } from "@/components/meta-pixel-tracker";

export function MetaPixel() {
  const [pixelId, setPixelId] = useState<string | null>(null);

  useEffect(() => {
    const controller = new AbortController();

    fetch("/api/meta-pixel", { signal: controller.signal, cache: "no-store" })
      .then((response) => (response.ok ? response.json() : null))
      .then((payload: unknown) => {
        if (!payload || typeof payload !== "object" || !("pixelId" in payload)) return;
        const id = payload.pixelId;
        if (typeof id === "string" && /^\d{1,30}$/.test(id)) setPixelId(id);
      })
      .catch(() => {
        // Analytics is optional; keep the page usable when the backend is unavailable.
      });

    return () => controller.abort();
  }, []);

  return pixelId ? <MetaPixelTracker pixelId={pixelId} /> : null;
}
