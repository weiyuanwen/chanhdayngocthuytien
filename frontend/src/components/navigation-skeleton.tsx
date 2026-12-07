"use client";

import { PageSkeleton, type SkeletonVariant } from "@/components/page-skeleton";
import { usePathname, useSearchParams } from "next/navigation";
import { useEffect, useRef, useState } from "react";

const SHOW_AFTER_MS = 140;
const MAX_WAIT_MS = 12000;

function variantFor(pathname: string): SkeletonVariant {
  const route = pathname.split("/").filter(Boolean);
  if (route.length === 0) return "home";
  if (route[0] === "bai-viet") return "article";
  if (route[0] === "kien-thuc" || route[0] === "category" || route[0] === "khu-vuc") return "listing";
  if (["cua-hang", "giong-chanh-day-ngoc-thuy-tien"].includes(route[0])) return "listing";
  if (route[0] === "gio-hang") return "cart";
  if (route[0] === "thanh-toan") return "checkout";
  if (route[0] === "san-pham" && route.length > 1) return "product";
  if (["giong-chanh-day-ntt-one", "giong-chanh-day-ntt-gold", "giong-chanh-day-dai-nong-1", "giong-chanh-day-summit"].includes(route[0])) return "product";
  return "content";
}

function internalRoute(href: string): URL | null {
  try {
    const url = new URL(href, location.href);
    if (url.origin !== location.origin) return null;
    if (url.pathname === location.pathname && url.search === location.search) return null;
    return url;
  } catch {
    return null;
  }
}

// A very short transition does not need a skeleton. A delayed navigation does.
// Keep the real sticky header mounted and display only destination content placeholders.
export function NavigationSkeleton() {
  const pathname = usePathname();
  const searchParams = useSearchParams();
  const [destination, setDestination] = useState<string | null>(null);
  const showTimer = useRef<ReturnType<typeof setTimeout> | null>(null);
  const timeoutTimer = useRef<ReturnType<typeof setTimeout> | null>(null);
  const pendingRoute = useRef<string | null>(null);
  const previousRoute = useRef<string | null>(null);

  useEffect(() => {
    const clear = () => {
      if (showTimer.current !== null) clearTimeout(showTimer.current);
      if (timeoutTimer.current !== null) clearTimeout(timeoutTimer.current);
      showTimer.current = null;
      timeoutTimer.current = null;
      pendingRoute.current = null;
      previousRoute.current = null;
      setDestination(null);
    };
    const schedule = (href: string) => {
      const url = internalRoute(href);
      if (!url) return;
      const target = url.pathname + url.search;
      const start = location.pathname + location.search;
      if (target === start) return;
      if (showTimer.current !== null) clearTimeout(showTimer.current);
      if (timeoutTimer.current !== null) clearTimeout(timeoutTimer.current);
      setDestination(null);
      pendingRoute.current = target;
      previousRoute.current = start;
      showTimer.current = setTimeout(() => {
        if (pendingRoute.current === target && location.pathname + location.search === start)
          setDestination(url.pathname);
      }, SHOW_AFTER_MS);
      timeoutTimer.current = setTimeout(clear, MAX_WAIT_MS);
    };
    const onDocumentClick = (event: MouseEvent) => {
      if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      const anchor = (event.target as Element | null)?.closest?.("a[href]");
      if (!(anchor instanceof HTMLAnchorElement)) return;
      if (anchor.target && anchor.target !== "_self") return;
      if (anchor.hasAttribute("download")) return;
      // Journal page numbers use local history updates, not a network navigation.
      if (anchor.closest(".store-pagination")) return;
      schedule(anchor.href);
    };
    const onProgrammatic = (event: Event) => {
      const detail = (event as CustomEvent<{href?: string}>).detail;
      if (typeof detail?.href === "string") schedule(detail.href);
    };
    const onBack = () => clear();
    document.addEventListener("click", onDocumentClick, true);
    window.addEventListener("storefront:navigation-start", onProgrammatic);
    window.addEventListener("popstate", onBack);
    document.documentElement.dataset.navigationReady = "true";
    return () => {
      delete document.documentElement.dataset.navigationReady;
      document.removeEventListener("click", onDocumentClick, true);
      window.removeEventListener("storefront:navigation-start", onProgrammatic);
      window.removeEventListener("popstate", onBack);
      if (showTimer.current !== null) clearTimeout(showTimer.current);
      if (timeoutTimer.current !== null) clearTimeout(timeoutTimer.current);
    };
  }, []);

  useEffect(() => {
    // App Router committed the destination (including search-parameter navigation).
    const committed = pathname + (searchParams.size ? "?" + searchParams.toString() : "");
    if (previousRoute.current !== null && previousRoute.current !== committed) {
      if (showTimer.current !== null) clearTimeout(showTimer.current);
      if (timeoutTimer.current !== null) clearTimeout(timeoutTimer.current);
      pendingRoute.current = null;
      previousRoute.current = null;
      setDestination(null);
    }
  }, [pathname, searchParams]);

  useEffect(() => {
    if (!destination) return;
    // Prevent keyboard focus from wandering into stale page controls behind
    // the loading surface. The real header remains usable for another route.
    const oldPages = Array.from(document.querySelectorAll("main"))
      .filter(element => !element.closest(".navigation-skeleton-overlay"));
    const previous = oldPages.map(element => ({ element, inert: element.inert }));
    for (const element of oldPages) element.inert = true;
    return () => { for (const { element, inert } of previous) if (element.isConnected) element.inert = inert; };
  }, [destination]);

  if (!destination) return null;
  return <div className="navigation-skeleton-overlay" data-navigation-skeleton={variantFor(destination)}
    role="presentation">
    <PageSkeleton variant={variantFor(destination)} headerless/>
  </div>;
}
