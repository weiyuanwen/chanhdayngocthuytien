# Round 6 — Repository-wide source, UX, performance and security review

Date: 2026-11-25. Branch: `feat/full-storefront-migration`, existing PR #7. Scope: Next storefront, Laravel API/Filament, content-migration/export, assets, local QA, deployment configuration and workflows. This audit is evidence-based, not a certification or an exhaustive security penetration test.

## Verified inventory and baseline

- Reviewed repository structure and entry paths: 57 frontend TypeScript/CSS source files, 44 Laravel app PHP files, public controllers, API routes, content import/export, metadata and security configuration. The migrated snapshot holds 202 records (~4 MB). The public asset tree has 751 files (~86.22 MiB; 73.50 MiB WebP, 8.84 MiB MP4, 3.50 MiB JPG, 0.33 MiB AVIF, 0.05 MiB PNG). This is repository disk inventory, **not** browser transfer size.
- Global storefront styles come from five style sheets (`globals.css` ~42 KB, `motion.css` ~26 KB, `premium.css` ~23 KB, `storefront.css` ~14 KB, `contact.css` ~8 KB raw). Lighthouse observed a ~21 KB transferred blocking CSS bundle on the tested product route.
- The static snapshot contains no obvious `<script>`, inline `on*=...`, `javascript:`, `<iframe>` or `<form>` tokens in published `html` fields by a case-insensitive source scan. The Laravel publication test verifies that `content:export-storefront` strips scripts with Symfony HtmlSanitizer. **This regex scan is not a complete HTML sanitizer/security proof.**
- The earlier release target >95 Lighthouse mobile remains open. After round 6, Lighthouse 12 local mobile simulations: product 90/100 (LCP 3577 ms, TBT 49ms), shop 91/100 (LCP 3473 ms, TBT 43ms); both showed accessibility, best practices and SEO 100 in these runs. Results vary from previous round's 91/100; treat them as simulations, not field data.

## Completed changes in round 6

1. **Data minimization:** `ProductController` returns only nine documented public catalog fields for active products; `ArticleController` returns only eight public editorial fields for published articles. Added `PublicCatalogApiTest` to verify visibility and response keys. API consumers still receive an array and required catalog fields.
2. **Checkout UX:** `OrderAddress` defaults to free-form address entry because the imported geographic selector uses pre-July 2025 administrative boundaries. Legacy cascading selection remains optional. Retain the typed address across switching modes, including typing before React hydration; Chrome browser test passed on a 390px checkout. This reduces an unnecessary dependency on stale location data without changing the Laravel order contract.
3. **Shared backend origin validation:** both Next API proxy routes use the same server-only origin validator; refuse non-HTTP(S), credentials, malformed origins and hosted HTTP/loopback. The address proxy explicitly rejects ambiguous province+district query, blocks upstream redirects and returns JSON with no-store downstream.
4. **Defensive response headers:** Next config now sets `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `X-Frame-Options: DENY`, and a limited `Permissions-Policy`. Hashed `/images/migrated/**` are cached as immutable for a year; the manifest's names are content-derived. HTTP tests confirmed these headers on the local production build.
5. **CI groundwork:** new `.github/workflows/quality.yml` runs independent, concurrent Node 22 frontend npm-ci/audit/lint/build and PHP 8.4 composer-install/audit/Laravel tests on PRs. Workflow YAML parsed successfully locally; **GitHub-hosted execution must still be checked after push**.
6. Updated README's outdated claim that storefront uses Tailwind-generated utilities. Packages/tooling still exist; dependency pruning should be done separately.

## Verification and negative trials

- `npm run build`: 412/412 prerender paths, TypeScript success.
- `npm run lint`: pass.
- `php artisan test`: 17 tests / 243 assertions pass, including two newly added API contract tests and existing concurrency/security cases.
- Chrome functional QA 32/32 (390px, 1440px); WebKit 32/32; Chrome motion/interaction/accessibility 24/24 with zero axe violations. HTTP crawl 384/384 public URLs; 641 local assets without errors.
- Chrome real-browser checkout check: manual input shown, text persisted across legacy/manual switch, no horizontal overflow at 390px or 1440px. Screenshot saved locally to `.qa/review-checkout-mobile.png`.
- npm runtime dependency advisory scan: 0 findings; `composer audit --locked`: no reported advisories. These checks cannot exclude unknown vulnerabilities or unscanned deployment components.
- **Rejected/rolled back:** importing `storefront.css` per route saved CSS on the homepage but caused an extra render-blocking stylesheet request on product pages and an observed product Lighthouse run of 89. Restored the original shared CSS bundling to avoid a known performance regression.

## Outstanding work by priority

### P0 — release gates
- **Mobile performance >95 not yet achieved.** Current local Lighthouse 90–91. Root issue appears to be Next/React hydration and simulated LCP render delay, not simply oversized product images; the LCP request is already eager, discoverable and `fetchpriority=high`. Next effort should isolate the genuinely interactive client islands and compare repeated build metrics without sacrificing menus, cart, SEO or layout fidelity.
- **Production deployment and real-user telemetry not validated.** Validate PR #7 hosting status, HTTPS backend, allowed frontend origins, real mobile Core Web Vitals/CrUX, p75 LCP/INP/CLS, and signed-off rollback before merging or production cutover.

### P1 — architecture and correctness
- **Laravel article list scaling:** `GET /api/articles` returns full published article bodies for all rows and has no bounded pagination. Add a versioned paginated summary endpoint plus sanitized detail endpoint, and migrate any consumers before changing the current array contract. The current API returns author-edited HTML as JSON (whereas the snapshot exporter sanitizes before Next renders); clients must never inject it without sanitization.
- **Editorial publication lifecycle:** the frontend serves a reviewed static snapshot; an admin edit does not automatically reach Next. Provide a secure export/validation/preview/rebuild pipeline with approval, asset checks, idempotent rollback and explicit publication status.
- **Address catalog:** replace the pre-July 2025 selector data with maintained, officially verified current administrative units. Keep free-form entry so checkout works if address data is unavailable.
- **Production rate limiting and reverse proxy:** set exact `TRUSTED_PROXIES`, shared Redis cache for Laravel multi-replica limits, correct real-client IP forwarding, WAF and reverse-proxy limits. Never benchmark `artisan serve` as production capacity.
- **End-to-end CI:** new quality workflow covers compile/lint/PHP tests, but the browser/axe/motion and disposable MySQL order-race suites still run locally. Make these reproducible as selective CI jobs without inflating PR checks to an hour.

### P2 — product design and maintenance
- **CSS architecture:** consolidate duplicated/overlapping rules, minimize route-specific global CSS only when product Lighthouse does not regress; use visual diff across desktop, tablet and phone before applying. Direct per-route stylesheet splitting was not retained.
- **Unused Tailwind tooling and shadcn scaffolding:** audit actual imports before pruning `@tailwindcss/turbopack`, Tailwind utility tooling and unused UI primitives. Avoid a broad dependency removal in the same performance/security change.
- **Small microtype:** several existing UI rules use 9–11px text on mobile; run a systematic readability test for labels/footer, preserving the approved visual design and avoiding overflow.
- **SEO/domain governance:** `NEXT_PUBLIC_SITE_URL` and footer default to `chanhdayngocthuytien.com`, while the migrated source is `.vn`. Confirm the intended canonical production domain and redirects before cutover; do not change by assumption. Verify sitemap ownership in Search Console after deploy.
- **Third-party integrations:** Google Analytics, YouTube and Maps require a production consent/privacy review and future CSP rollout. Current security headers are not a complete nonce-based CSP.
- **Asset maintenance:** 751 public assets, ~86 MiB tracked. Define deduplication, size budgets, manifest garbage collection and consistent responsive variants; do not delete migrated images without verifying their uses across 202 records.
- **Operations:** add CI status badges, staging smoke checks, content-release diff review and alerts after the new workflow has proven reliable.

## Release conclusion

Round 6 improves API data exposure, checkout UX, response security and repeatable quality gates while preserving existing menus, cart and mobile layouts. **It does not certify the site as production-ready or meet >95 mobile Lighthouse.** Do not merge/cut over until P0 gates are actually verified.
