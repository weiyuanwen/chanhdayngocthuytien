# Product evolution — round 4: mobile speed and load/security

## Scope and branch
- Branch: `feat/full-storefront-migration`, existing PR #7. No new PR, merge or deployment.
- Starting commit `b7eaa1e` was local and one commit ahead of origin; do not conflate changes with remote PR until pushed.

## Performance work and measured outcomes
- Removed the unused `@import "tailwindcss"` from global CSS; styles remain directly authored. On NTT ONE, Lighthouse render-blocking stylesheet list fell from two files (22,437 + 4,368 transferred bytes) to one (21,446 bytes), but mobile scores remain near 89.
- Kept synchronous decoding only on eager/product LCP images; lazy thumbnails retain async decoding. Browser QA and full build pass.
- Trial with `content-visibility` on product editorial lowered a Lighthouse run to 87, so it was reverted.
- Two separate baseline local Lighthouse 12 mobile runs immediately before this round: product 89/LCP 3756ms, shop 89/LCP 3791ms (single-run variance).
- Final pre-last-hardening Lighthouse 12 mobile runs after CSS/image/cache: NTT ONE scores **88 and 89**, LCP **3786 and 3756ms**, TBT **74 and 63ms**. Shop **89 and 89**, LCP **3719 and 3755ms**, TBT **54 and 73ms**. Simulated network/CPU; not field mobile results. The 95/100 target was NOT met. The primary LCP element is still the product/gallery or first catalog image; its legacy lighthouse element audit estimates 85–88% render delay, and unused JS warnings remain around 50 KiB.
- Some Chrome runs had an anomalous TBT around 701ms and score 70; do not claim stable 95 or stable 89 without field and repeated CI runs.

## API pressure reduction
- `GET /api/products` now uses Next `unstable_cache` with 20s server revalidation, no-store response header for the browser/CDN, and caches only successful JSON arrays. Orders and consultations remain uncached, backend prices authoritative.
- Cold catalog local response: 200 in ~1155ms; warm response: 200 in ~7ms. It is a short-lived catalog snapshot; prices may be up to ~20s stale on storefront UI, while order submission uses current DB prices. A separate cache handler may be required for multiple app replicas. Recheck cache freshness and failure semantics on actual hosting.
- First bounded local GET load run before cache: 300/300 successful, 8 concurrent, 9.1 requests/sec, p95 4310ms. Repeat before cache: 295/300, 7.6 requests/sec, p95 5406ms, five catalog timeouts; `/api/products` p95 7001ms. This local Laravel API uses development `artisan serve` and cannot establish PHP-FPM/production throughput.
- After cache warming, 300/300 successful, 8 concurrent, 135.9 requests/sec, p95 156ms, p99 265ms, `/api/products` p95 56ms. Test only five known GET routes on localhost with `node scripts/load-test-local.mjs`, which refuses non-loopback targets and caps concurrency/requests. The benchmark demonstrates local warm-cache pressure relief, **not production load capacity**.

## API hardening
- Laravel explicit named rate limiters: orders 10/IP/min and 120 global/min; consultations 5/IP/min and 60 global/min. Tests prove distinct IP buckets, aggregate limit, 429 and Retry-After, and that arbitrary X-Forwarded-For cannot evade IP limit without a trusted proxy.
- `TRUSTED_PROXIES` empty by default. Production requires exact ingress IPs/CIDRs, HTTPS/API origin config, shared cache (e.g. Redis), proper proxy header sanitization and deployment-level WAF/rate limiting. Multi-replica rate limiting is **not yet tested**.
- Next POST proxy rejects invalid MIME, bounds body size, applies read timeout/abort, keeps upstream timeout. Client-controlled origins, credentials and cookie forwarding remain disallowed.
- Local compose documentation notes that Artisan is a dev server rather than an accurate load-testing production topology.

## Verification
- Next production build 412/412, TypeScript and ESLint clean.
- Laravel 15/15 tests, 233 assertions, including 4 API security tests.
- Disposable isolated MySQL order race: 22/22, no duplicated orders or partial invalid writes; torn down after test.
- Storefront QA Chrome 32/32 for mobile+desktop; full Chrome/Firefox/Edge/WebKit suites passed 32 each in preceding round on same CSS/media changes; post-cache Chrome 32/32; motion 24/24 with axe zero violations; HTTP 384/384 and 641 static image assets verified.
- Remaining release gates: Lighthouse 95+ still open; true mobile field metrics, real reverse-proxy/shared-cache topology, Vercel PR #7 deployment status ("Deployment was blocked" on preceding HEAD), live policy/export and staging cutover review. Do not merge or claim production-ready.
