# Product evolution — storefront commerce and resilience

## Decisions
- Preserve PR #7's migration, keep the same draft branch; do not deploy or merge automatically.
- Prioritize ordering reliability, discovery, live price and navigation over speculative features. Product names, price and availability are from catalog data; no invented agronomic claims.
- Database unique nullable request_id and validated payload hash prevent duplicate orders from retries using the same request identifier. Legacy clients can still submit without one. Conflicting payloads return 409. The client keeps an identifier only in the current form lifecycle; reloads, new sessions, and legacy clients without a key are not deduplicated. Concurrent unique-index handling is implemented but load/race testing on production-like MySQL has not been completed.
- Cart validates local storage, merges duplicate entries, shows a header quantity and listens for changes. The successful checkout subtracts the submitted quantities from current storage, rather than blindly removing other items. No customer contact data persisted in cart storage.
- Product catalog search, price sorting, comparison, live prices with offline fallback/retry. Current price may change; final server pricing remains authoritative and shipping is confirmed by CSKH.
- Mobile product details put title and price earlier; keep full image visible. Group mobile logo and text to make room for cart.
- Journal search/pagination query parameters and crawlable links, native disabled controls. Address timeout/manual fallback; consultation validates phone digits and server receipt.
- Generate responsive static variants of nine original product images with scripts/prepare-product-media.mjs. If published images change, regenerate variants; unknown local images fall back to Next image.
- Maps still auto-load; secondary pages use 200px preload distance vs 1000px on home. Catalog requests share in-flight requests without stale cache.

## Verification
- Final ESLint/TypeScript/production build passed, 411 prerender entries.
- PHP Docker test environment: 9 tests / 55 assertions (previous baseline 7 / 36). Local MySQL additive migration completed. No real order sent in browser QA.
- Final storefront QA: Chrome 32/32, Edge 32/32, Firefox 32/32, WebKit 32/32 functional cases at 390 and 1440. WebKit final run still reports one pageerror about access-control on /api/products when navigating in the shop; functional assertions pass, suite exits nonzero. Do not claim clean WebKit runtime.
- Chrome home motion QA 24/24, no axe findings, before final image and secondary-page map-only optimization. CPU 4x sample p95 frame gap 185ms, max 195ms; not stable 60fps. Final storefront Chrome checks have no axe findings within scanned templates.
- HTTP 384/384, 641 source assets before final optimization; verify static variant manifest separately. npm audit --omit=dev and composer audit reported zero advisories at time of check; not a penetration test.
- Local Lighthouse 12 individual simulated measurements; baseline here is the first measurement within this work, not a pre-PR baseline. Final scores performance/accessibility/best practices/SEO: shop mobile 88/100/100/100 (first 86/100/100/100), NTT ONE mobile 64/100/100/100 (first 85/100/100/100; intermediate 87; TBT 1020ms in final), shop desktop 100/100/100/100 (first 99/100/100/100). Shop mobile LCP 3.9s -> 3.8s, CLS 0 -> 0; detail mobile LCP 4.0s -> 4.0s, CLS .019 -> .019. Desktop shop LCP .9s -> .8s. Transfer bytes shop mobile 540115 -> 487796; detail mobile 657167 -> 628324; shop desktop 577260 -> 400821; external Maps varied between runs, final 0 initial Maps requests. Measurements are noisy, not production RUM or proof of faster detail page.
- Outstanding: real iOS/Android, stable mobile performance, WebKit access-control, load/concurrency testing, per-client production rate-limit configuration, historical WooCommerce accounts/orders and domain redirects. See prior storefront migration docs. Apply backend migration before deploying new code, preserve old orders and back up database. No production changes made.
