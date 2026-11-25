# Product Evolution — Round 8: gateway final verification, CSS normalization, asset deduplication

Date: 2026-11-25 · existing PR #7 · branch `feat/full-storefront-migration`. Vercel configuration/deployment is expressly excluded.

## 1. Reverse proxy + shared Redis + multiple Laravel replicas

- Prior isolated QA stack and multi-replica test, including global/per-IP limits and spoofed forwarded-IP rejection, were corrected and passed on GitHub Actions (gateway job on commit `46fc00b`). Frontend build/lint and Laravel tests also passed. No changes to unrelated Docker containers or production ingress.
- Proven QA behavior: Nginx balances requests to both Laravel replicas; a shared Redis bucket yields **10 initial 422 validation responses and 3 later 429 rate limits with Retry-After** despite 13 distinct spoofed X-Forwarded-For values. QA reverse proxy sanitizes incoming forwarding headers.
- Added `docs/reverse-proxy-redis-readiness.md` with reproducible QA steps, precise trusted-proxy/Redis configuration checks and rollout limits. This is **not** production performance certification: PHP QA still uses `artisan serve`, production-specific ingress CIDRs, TLS, Redis secrets and PHP-FPM worker limits require operator validation.

## 2. CSS structure and visual regression

- Used one pinned Prettier formatter for `globals.css`, `premium.css`, `motion.css`, `contact.css`, `storefront.css`. Added consistent format and check npm scripts and `frontend/.prettierrc.json`.
- Removed **six** proven redundant declarations across `premium.css`/`motion.css`. Exact cross-file repeated declarations fell from **28 to 22**; keep intentional overlaps until independently reviewed. Preserve existing cascade and import order rather than splitting CSS into additional render-blocking requests.
- Added `scripts/check-css-structure.mjs`: verify CSS syntax, import order, duplicate same-rule declarations, cumulative 30 KiB gzip ceiling and cross-file repetition regression limit. Current CSS: 5 stylesheets, 1382 rules, 3815 declarations, **26.99 KiB total gzip**.
- Added `scripts/qa-css-screenshots.mjs` and `scripts/compare-css-visuals.mjs`. A browser capture before/after source normalization shows **0 pixel difference** for home/shop/product viewport screenshots at 390px and 1440px (six cases). The screenshots live in ignored `.qa/css-regression`, not the Git repository. This is a targeted visual proof, not exhaustive visual certification.

## 3. Media inventory, physical deduplication and URL continuity

- Inventoried 751 original media files, **86.22 MiB**, 40 SHA-256 duplicate groups. Added deterministic `scripts/dedupe-assets.mjs` and explicit URL manifest `frontend/asset-aliases.json`.
- Removed exactly **76 byte-identical WebP copies**, leaving **675 media files / 79.24 MiB** and **zero physical duplicate groups**. Saved **6.98 MiB** in current public tree. Kept every canonical byte unchanged.
- Original image URLs remain accessible through server-side Next rewrites. `node scripts/test-asset-aliases.mjs` verified **76/76 old URLs return HTTP 200 and exact SHA-256 image bytes**; tested Next's `/_next/image` optimization through an alias, also HTTP 200. No page image URLs were rewritten or broken.
- Updated `scripts/audit-storefront.mjs` and `scripts/storefront-release.mjs` to resolve documented aliases, so archived 202-record snapshot content and export preview validation continue working. `scripts/audit-assets.mjs --budget` now checks alias checksums and a tighter budget: <=80 MiB, zero physical duplicate groups, <=17 unresolved static references, exactly 76 retained URL aliases. All checks pass.
- **17 apparently unreferenced paths remain** (~1.29 MiB); some are dynamically constructed video poster paths. No guessing/deletion of these files. External direct links and future release snapshots are preserved.

## 4. CI and verification

- Updated `.github/workflows/quality.yml` to run `npm run lint:css` and, after building Next, `node ../scripts/test-asset-aliases.mjs`. Existing npm audit, asset budget, frontend lint/build and Laravel tests remain.
- Local final build: Next webpack 412/412 routes, TypeScript passed, ESLint passed, Prettier CSS check passed, CSS structure check passed.
- `php artisan test`: **21/21 tests, 275 assertions**.
- Browser suites after dedup/format: Chrome functional 32/32 at 390px/1440px, WebKit functional 32/32; Chrome motion/accessibility 24/24 including offline catalog after making the test deterministic by restoring CPU/network emulation and awaiting button hydration. Axe violations: zero.
- HTTP crawl: **384/384 URLs and 641/641 asset references**; no missing files through aliases. Storefront release snapshot check: 202 records, zero diff.
- Lighthouse 12 simulated mobile after optimization: shop **91/100** (LCP ~3369ms), product **92/100** (LCP ~3327ms), no material regression versus prior scores 91–92. The separate older >95 objective remains **open** and is not claimed as achieved.
- Do not treat local/CI tests as proof of live TLS, capacity, real-user Core Web Vitals, production ingress or a successful Vercel deployment; Vercel remains out of scope.
