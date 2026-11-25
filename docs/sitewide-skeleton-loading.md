# Sitewide Skeleton Loading — App Router

## Scope

Provide route-aware placeholders for navigation and in-page loading without blank screens, fake delays, reflow, or permanent spinners. This change belongs to PR #8 and **does not modify Vercel, deployment, or backend endpoints**.

### Coverage

- `app/loading.tsx`: home and inherited top-level App Router fallback.
- `app/[slug]/loading.tsx`: destination-aware product, shop, cart, checkout, and informational page fallback.
- `app/bai-viet/[slug]/loading.tsx`: article hero, reading area and title.
- `app/kien-thuc/loading.tsx`, `app/category/[slug]/loading.tsx`, `app/khu-vuc/loading.tsx`: journal/category/location listing cards.
- `JournalPage` suspense fallback: matching article-card skeleton rather than a single text line.
- `CartCheckout` initial local-cart hydration: matching checkout/cart placeholders rather than a text-only spinner.
- Global Search's initial results: small rectangular placeholders while the index is fetched.

### Why both `loading.tsx` and a global transition observer exist

App Router `loading.tsx` renders when a route is actually suspended, but static/cached pages often complete without hitting it. `NavigationSkeleton` listens for normal same-origin link navigation (including keyboard activation) and a specific event for the Search panel's programmatic router push. A destination-shaped overlay appears **only if the navigation still has not committed after 140 ms**; fast navigations render immediately with no flash. There is **no artificial network/request delay**.

While waiting, the *real sticky Header stays mounted*; the old main content becomes inert to prevent hidden interactive controls receiving keyboard focus. The overlay is removed when the destination pathname/query commits or after a 12-second safety timeout. Back/forward cancels a pending overlay; hash links, external links, downloads, new-window links, modifier clicks and journal's client-only pagination are ignored. The overlay doesn't replace real 404/error handling.

Skeleton geometry mirrors the site's product cards, gallery, article banner, storefront listing, checkout form and home hero. CSS uses a soft shimmer on normal motion preferences, disabled completely by `prefers-reduced-motion: reduce`. No media are fetched by skeleton shapes.

### Verification

- Next.js production build: **413/413**.
- ESLint, Prettier CSS, CSS architecture gate: passed. Total cumulative CSS gzip: **29.4 KiB** (budget 30 KiB).
- `node scripts/test-skeleton-navigation.mjs`: **8/8** deliberately delayed production App Router transitions at 390px and 1440px. Verified correct destination variant, stable real header, old main inert, no horizontal overflow, disappearance on commit, zero JS page errors, and no shimmer under reduced motion.
- Existing Global Search: **6/6**; Header: **39/39**; Chrome functional: **32/32**; WebKit functional: **32/32**; motion/accessibility: **24/24**. Local media budget passed.
- Lighthouse 12 simulated mobile (three runs, local): homepage performance **89–90/100**, shop **89–90/100** (LCP roughly 3.45–3.61 s). Earlier reports varied from 91–95; this change must **not** be treated as a performance improvement or proof of production Core Web Vitals. No artificial page delay was added.

### Change safety

The existing product/checkout/network state machinery remains authoritative. Skeletons do not replace real product data or imply a price/stock promise. No new loading animation blocks a completed page and no loading requests are issued for placeholder assets.

### CI

`quality.yml` runs the dedicated skeleton navigation test after the Global Search and Header browser smoke tests. CI and production readiness must be confirmed on GitHub before merging the PR.
