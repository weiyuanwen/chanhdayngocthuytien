"use client";

import { lazy, Suspense, useEffect, useState } from "react";

const NewsletterPopup = lazy(() =>
  import("@/components/newsletter-popup").then((module) => ({ default: module.NewsletterPopup })),
);

export function NewsletterPopupLoader() {
  const [ready, setReady] = useState(false);

  useEffect(() => {
    const timer = window.setTimeout(() => setReady(true), 1200);
    return () => window.clearTimeout(timer);
  }, []);

  return ready ? <Suspense fallback={null}><NewsletterPopup /></Suspense> : null;
}
