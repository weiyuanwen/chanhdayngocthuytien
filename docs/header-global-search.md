# Header Global Search — UX / implementation / QA

Date: 2026-11-25 · Branch `feat/full-storefront-migration`.

**GitHub status:** PR #7 was already merged at commit `1c3f6e8` before this change. Global Search was committed afterwards (`5731707`), so this feature is on the branch and **not part of the merged PR #7 or `main`**. A separate approved integration step is required.

## Goal

Replace the header Search icon's direct navigation to the catalog/product discovery section with a **global search panel**, styled and animated consistently with the existing desktop Mega Menu and mobile full-screen Menu. The current URL and scroll position must not change when merely opening or closing Search.

## Implementation

- Header Search is now a toggle button with `aria-expanded` and `aria-controls`. Search and Menu are mutually exclusive; ESC closes and restores focus, backdrop closes on desktop, and the mobile overlay locks background scrolling without changing scroll position.
- The search content is dynamically imported only upon first activation, avoiding an unconditional full search UI dependency during the initial header hydration. Once loaded it remains mounted to support closing animation and retain a useful query when reopened.
- Shared visual language: the site's existing cream/forest palette, typography, input focus ring, native header backdrop, smooth mobile `clip-path` reveal and desktop `grid-template-rows` transition. `prefers-reduced-motion` disables Search transitions.
- `GET /api/search-index` is generated from the **reviewed static storefront snapshot**, not a live endpoint requiring a runtime WordPress call. It contains four product pages, published article snapshots, and selected relevant informational pages. Only titles, short excerpts, labels, images and target URLs are sent; no full article body is sent to the browser. The response is cached and fetched **only when Search is first opened**.
- Vietnamese search is case-insensitive, accent-insensitive, and supports multiple search words; it prioritizes product matches and the beginning of a title. Quick suggestions, up to eight visual results, clear input, enter-to-open top result, empty/error state, and retry are supported. Avoid auto-scrolling users to the “Khám phá bộ giống” section.
- Existing navigation, product discovery filters and catalog functionality are unchanged.

## Verified

- Next.js production build passed, TypeScript and ESLint passed; CSS formatter/structure checks passed.
- Dedicated `node scripts/test-header-search.mjs`: **6/6** browser cases across 320, 390 and 1440px on homepage and product page: no URL/scroll jump, auto focus, accented/unaccented search results, suggestions, clear input, ESC focus restoration, mobile Menu↔Search mutual exclusion, desktop Mega Menu↔Search mutual exclusion, keyboard Enter routing.
- Additional 390, 768, 1024 and 1440px Chromium + axe scan: no Search panel accessibility violations, no horizontal overflow or scroll-position shift, focus enters the search field. Mobile/tablet background scroll is locked while Search is open.
- Full storefront QA: Chrome **32/32**, WebKit **32/32**, motion/accessibility **24/24**. Dedicated search smoke checks also run through the quality workflow in GitHub Actions (Chromium on Linux); CI must finish green after each commit.
- Mobile Lighthouse 12 local production build spot check after change: home **91/100** (LCP 3314ms), product **92/100** (LCP 3064ms). This is one simulated run each, not proof of field performance or achievement of the older >95 target.

## Known release considerations

- The search index reflects the current committed storefront snapshot. Changes in Filament must pass the existing reviewed content-export and frontend build/release process before appearing in global search.
- No Vercel or production deployment was changed. Existing PR #7 review blockers outside this scope remain outstanding.
