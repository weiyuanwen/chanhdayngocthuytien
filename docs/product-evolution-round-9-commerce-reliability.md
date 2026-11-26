# Product evolution — commerce reliability and customer care

Date: 2026-11-26. Base: main after PR #14. Scope: purchase and consultation journey, Next proxy, Laravel persistence, Filament support workflow, regression QA. No production writes, external notifications, publication of pending content, or deployment.

## Audit and decisions

- Prior rounds already delivered static content migration, address datasets, editorial release/media, catalog and order validation, navigation/search, header and skeleton motion, role-scoped admin, and security audits. Avoid rewriting functioning systems without evidence.
- Consultation POST lacked idempotency, although orders already had it. A lost response could cause duplicate leads. Add the same DB-backed replay contract rather than a new service.
- Cart silently capped quantity / dropped an 11th distinct product while reporting success. Reject those additions clearly; read the latest cart before edits and submission.
- Structured address street input was unmounted while changing province/ward and could lose edits. Keep it controlled and preserve input.
- Error responses were generic or exposed raw backend messages; retry timing was discarded by the proxy. Provide Vietnamese field-specific guidance and focus, forward only bounded numeric Retry-After on 429, preserve input and disable mutation while sending.
- Customer receipts should give staff a usable reference. Shared receipt UI includes copy, contact and next step; Admin orders/consultations accept a reference including #; consultation statuses/topics and filters are localized. No unauthenticated order lookup or customer data exposure.
- Reference principles: Baymard checkout error recovery (https://baymard.com/blog/checkout-flow-ux-optimization) and Stripe API idempotency (https://stripe.com/blog/idempotency). Adapted to COD and advisory requests, not copied payment flow.

## Implementation

- Additive migration `2026_11_26_001300_add_consultation_idempotency.php`: nullable unique UUID, 64-char request hash, status/created_at index. Existing rows and clients without request_id remain valid. Same key and payload returns existing 200 receipt; changed payload 409; invalid request does not consume key. DB unique constraint resolves simultaneous misses. No raw customer fields persisted in browser sessionStorage; only salted digest, random UUID, expiry (24h, max eight attempts per scope). Reload recovery requires sessionStorage and identical payload; no cross-device guarantee.
- Shared request helper preserves order key storage compatibility and handles 422/429/409/network/malformed receipts. Failed cart cleanup is explicitly warned and successful attempt key is retained when storage write fails. Cross-tab cart reads are refreshed; localStorage is not a transactional cross-tab database.
- Added support/admin filtering and exact numeric reference search; retained existing role restrictions and read-only customer fields. Form and cart source reformatted for maintainability.
- Browser recovery test routes through the actual Next proxy to an isolated mock upstream with synthetic records, not the live service. Backend feature tests use an actual isolated SQLite database. MySQL harness synchronizes workers after their initial lookup to test true concurrent misses.

## Verification (local)

| Check | Result |
|---|---|
| Laravel feature/unit tests | 42/42, 497 assertions (previous 38/475) |
| MySQL 8.4 isolated concurrency | 22 order attempts + 6 consultation attempts, all expected statuses; 10 orders, 2 consultations, no duplicates |
| Commerce recovery | iPhone WebKit emulation and desktop Chromium, 2/2; 422, 429 Retry-After, 503, retry after reload, receipt/copy, cart capacity, address preservation |
| Full storefront functional | Chrome 32/32, WebKit 32/32; Chrome axe on selected routes zero violations |
| Public URL and asset crawl | 384/384 URLs, 641/641 references, zero errors |
| Header search / search performance / header consistency / skeleton / desktop | 6/6, 4/4, 39/39, 8/8, 6/6 |
| Production build | 413/413, TypeScript and ESLint pass |
| CSS and Composer audit | PASS; <=30 KiB gzip; no reported advisories |

Screenshots saved locally in ignored .qa/commerce-recovery and storefront QA paths. Automated browser and geometry/accessibility checks are not physical-device or exhaustive manual visual sign-off. The MySQL stack was disposable and removed after test. The new browser suite runs in GitHub Quality gates. Backend tests independently validate persistence; synthetic UI test is not production E2E.

## Remaining gates and next priorities

- Apply additive migration only after reviewing backup and release procedure; coordinate backend migration/deploy before relying on the frontend consultation replay contract. Rollback removes new columns and their replay history, so prefer forward fix when live data exists.
- Real iPhone/Android and production-like staging acceptance, CSKH handling of genuine requests, deployment/rollback, production Redis/ingress and per-client rate limit behavior are unverified.
- Mobile Lighthouse >95 and field Core Web Vitals remain open; no unsupported performance improvement claim this round. A future isolated profiling pass should measure interaction/hydration and resource transfer before architectural changes.
- 202 unapproved editorial changes remain untouched. Canonical domain and production storage/operator signoff are separate gates.
- Vercel permission check excluded by user instruction; do not merge or deploy automatically.
