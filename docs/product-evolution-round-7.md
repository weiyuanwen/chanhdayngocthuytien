# Product Evolution — Round 7: all requested outstanding upgrades except Vercel

Date: 2026-11-25. Branch: `feat/full-storefront-migration`; existing PR #7.
Vercel changes, production deployment, publication of unapproved content, and unrelated local applications are explicitly excluded.

## P0 — Mobile Lighthouse (>95 target)
- Moved static homepage `PremiumHero` and `NurseryJourney` to `frontend/src/components/premium-static.tsx`, with server JSX passed as slots to the existing interactive home component. This reduces the amount of home content inside a client-only component. Verified menu/video/order/cart accessibility/motion invariants.
- Removed unused Tailwind CSS compiler and Turbopack loader; kept shadcn `cn` utilities that are still used.
- Tested SSG without Next Cache Components: no Lighthouse benefit, rolled back.
- Tested CSS route splitting earlier: an extra render-blocking stylesheet regressed product Lighthouse, rolled back.
- **Retained `next build --webpack`** after mobile Lighthouse 12 comparisons on local production build. Default Turbopack simulated mobile: home 89 (LCP 3662ms), product 90 (3578ms), shop 91 (3514ms). Webpack first pass: home 91 (3400ms), product 92 (3324ms), shop 92 (3282ms). Webpack repeated twice: product 91,91 (3340,3342ms), shop 92,92 (3234,3288ms). These measurements are variable and do not establish real-user metrics.
- **Important: >95/100 NOT ACHIEVED.** Approx 50–56KiB unused JS (mostly Next/React runtime) and simulated LCP element render delay remain. Avoid removing accessibility, hydration, font fidelity, or first-screen content to manipulate a score. Further work requires architecture-level React island isolation and repeatable device/field validation.
- No Vercel activity performed.

## P1 — Article API
- Added versioned `GET /api/v2/articles` with `page` (>=1) and bounded `per_page` (1–30, default 12), stable ordering and body-free summaries. `GET /api/v2/articles/{slug}` returns published detail with Symfony HtmlSanitizer; draft/unknown are 404.
- Legacy `GET /api/articles` preserved for existing API clients. New consumers should use v2 summaries; do not inject raw v1 HTML into the browser.
- 2 feature tests, 15 assertions pass.

## P1 — Editorial release lifecycle
- Added `scripts/storefront-release.mjs` with `export`, `preview`, `apply`, `rollback`. It verifies structure, record uniqueness, public HTML safety and referenced image assets, previews add/modify/remove changes and SHA-256, requires exact candidate hash to apply, and snapshots current state before modifying content. Removals require explicit signoff. It does not commit or deploy.
- Local export from real Filament/MySQL generated an ignored release candidate of 202 records; **202 records differ** from existing frontend snapshot. Deliberately left in private local release folder pending review. Do not silently publish those unreviewed edits.
- To create a candidate on the approved local environment:
  `node scripts/storefront-release.mjs export`
  then `node scripts/storefront-release.mjs preview backend/storage/app/private/storefront-releases/candidate-<timestamp>.json`
  then, after comparing the content diff and obtaining editorial approval,
  `node scripts/storefront-release.mjs apply <candidate.json> --approve=<printed_sha256>`.
  Run `npm run build` in frontend, browser/SEO/image QA, review Git diff and release only through a separate approved process. Rollback requires a validated internal backup and its printed SHA.
- The versioned release script is a **local operator workflow**, not a fully automated deployment or a replacement for formal production publication permissions.

## P1 — New 2-tier Vietnamese address data
- Read public `https://diachiviet.com/du-lieu-mo/` open CC BY 4.0 dataset (data as of 20/09/2026) and created a versioned copy of 34 province/city and 3321 ward/commune/special administrative unit rows in `backend/database/data-current-addresses.json` (218638 bytes).
- `node scripts/sync-current-addresses.mjs` validates source/total without writing; `--write` only refreshes the checked-in candidate after independent review.
- New migration retains old 3-tier tables and creates `current_provinces`, `current_wards`. `php artisan addresses:import-current` validates dry-run, `--apply` imports atomically/idempotently. **Do not run against production until DB backup, reviewed snapshot and change approval.**
- Laravel public API `/api/address/current/provinces`, `/api/address/current/provinces/{code}/wards`; frontend Next proxy `/api/address?scheme=current[&province=52]`.
- Checkout keeps manually entered address as default; optional current 2-tier selector, clear source attribution. Verified real Chromium UI on 320/390/768/1440, selection Gia Lai → Xã Chư Sê and persisted typed street; no horizontal overflow. Data requires periodic source validation as administrative geography changes.

## P1 — Nginx + Redis multi-replica QA
- Isolated `compose.gateway-qa.yaml` and `scripts/nginx-gateway-qa.conf`: loopback Nginx 18879, two Laravel workers, shared Redis. Edge overwrites untrusted `X-Forwarded-For`.
- `node scripts/test-gateway-qa.mjs`: 13 spoofed-forwarded-IP order requests, 10 validation responses (422) then 3 rate-limited (429 + Retry-After), spread across both replicas. Verified PASS.
- `.github/workflows/gateway-qa.yml` adds reproducible isolated PR test with auto teardown; verify its GitHub run status after push.
- QA trusted proxy CIDR (`172.16.0.0/12`) and test infrastructure are **not production defaults**. Real production requires exact ingress CIDRs, shared Redis, WAF, correct TLS termination, traffic/latency soak tests. `artisan serve` is NOT a production load test.
- Test teardown: `docker compose -f compose.gateway-qa.yaml down -v --remove-orphans` (only disposable QA stack, never other apps).

## P2 — CSS and mobile legibility
- Preserved single shared stylesheet grouping after a negative split experiment. Removed unused Tailwind compiler and unused Turbopack CSS loader. Kept active component/layout CSS and JS, no indiscriminate deletion.
- Scoped mobile CSS increases functional labels, proof, pricing annotations and footer links to 12px, with exception of compact brand tagline ~10px. Verified browser QA and accessibility. Remaining labels require design-by-design review rather than a global font-size hack.

## P2 — Asset inventory and budgets
- `node scripts/audit-assets.mjs --budget`: 751 media resources totaling 86.22 MiB; 40 exact SHA-256 duplicate groups (potential 6.98 MiB), 17 paths not found by static text scan (~1.29 MiB), including dynamically constructed `/images/videos/<id>.jpg`. These are NOT proven unused.
- A conservative CI guard now rejects >90 MiB, >40 duplicate groups or >17 unresolved references. **No files were automatically deleted**: SEO aliases and CSS/video dynamic references can still point to duplicates or apparent orphans. Physical deduplication requires fully updating every content snapshot/variant map and checking redirects/image references.
- The asset budget is a regression guard, not a guarantee all media is optimized.

## Verification and gates
- Next.js webpack production build: 412/412 pages; TypeScript and ESLint pass.
- Laravel: 21/21 tests, 275 assertions. Chrome functional 32/32, WebKit functional 32/32, Chrome motion/accessibility 24/24 (axe 0 violations), full HTTP URL audit 384/384 and 641 image/static references verified.
- Real frontend checkout two-tier location on viewport widths 320, 390, 768, 1440 no horizontal overflow.
- QA proxy Redis shared-limiter 13/13 passed through two backend instances.
- New data import and editorial release scripts must be reviewed before running on live infrastructure. The Vercel issue was excluded by explicit request.
- **Release criteria still open:** mobile Lighthouse >95, field Core Web Vitals and real production ingress/Redis configuration, editorial approval for 202 candidate changes, deployment smoke tests. Do not claim full completion or production-ready.
