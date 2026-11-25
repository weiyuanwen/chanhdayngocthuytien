# Product evolution — round 3

## Checkout concurrency
- Reproduced a MySQL 8.4 deadlock (SQLSTATE 40001 / 1213): four invalid orders with the same key produced two 422 and two 500 responses, twice. The former implementation inserted the unique order key before validating all products, then rolled it back.
- Resolve all catalog lines before inserting the order, write the authoritative subtotal once, and create line snapshots in the same transaction. Laravel retries recognized transaction deadlocks up to five attempts; do not add external side effects inside this closure. Keep unique-key replay and payload-conflict semantics. Invalid submissions do not consume the key.
- New opt-in harness starts independent Laravel HTTP-kernel workers and synchronizes them after their initial idempotency lookup, proving simultaneous misses rather than sequential calls. Separate MySQL 8.4 on tmpfs, no exposed ports, fixed QA-only credentials, read-only application/vendor mounts, test-only environment guard. No real orders or customer data are touched.
- Run from the repository root after setting up the existing local image and vendor volume:

```powershell
docker compose -f compose.order-qa.yaml run --rm qa
docker compose -f compose.order-qa.yaml down
```

  Always tear down the disposable stack, even after failure; do not run the harness against a real DB. The test refuses a non-fresh order schema. A failure exits nonzero.
- Two consecutive clean runs after the fix: 8 same-key valid requests -> 201 + seven 200 (one order); 2 conflicting valid payloads -> 201 + 409; 8 distinct keys -> eight 201; 4 invalid same-key requests -> four 422 and no partial records. Each run totals 22 requests / 10 committed orders / 10 lines. Laravel SQLite regression: 11 tests / 78 assertions.
- The harness uses separate HTTP kernel processes, array cache and a synthetic barrier; it is not a network load test, a shared rate-limit test, or a production throughput benchmark. Validate trusted-proxy/per-client throttling and shared cache with actual deployment topology before release. A concurrent invalid request may be rejected as invalid before a competing valid request commits, rather than returning conflict; it never consumes the key.

## Product editorial media
- Generate static responsive variants for the editorial photos in product snapshots (16 distinct product assets total, previously 9). Keep originals, alt text, dimensions and lazy-loading; add srcset/sizes only for known exact local WebP URLs in sanitized HTML. Other CMS markup remains unchanged.
- Regenerate with `node scripts/prepare-product-media.mjs` after publishing changed product images.
- ESLint, TypeScript and local production build 412/412 passed; HTTP 384/384 and 641/641 original media checked; every generated manifest variant exists.
- Full Chrome storefront suite 32/32 at 390/1440; focused editorial image decode/srcset checks on all four products at 390/1440, Chrome, Edge, Firefox, WebKit: 32/32. Focused checks use DPR 1; Lighthouse uses simulated DPR 1.75. No full post-change Edge/Firefox/WebKit or motion suite.
- Lighthouse 12 NTT ONE mobile, one new simulated run: performance 89, accessibility/best practices/SEO 100, LCP 3.744s, TBT 55ms, CLS .019, total transfer 511481 bytes vs 633299 in all three previous runs (~19.2% lower). Two editorial photos changed from 118172 + 143372 bytes to 68170 + 70924 bytes. Prior LCP 3.743–3.759s; no meaningful LCP improvement established. Largest element already has eager/high priority; render delay is dominant. Local simulated results, not production field data.

## Remaining cutover gates
- GitHub PR #7 still draft, Vercel status for prior HEAD 10b1660: FAILURE, description "Deployment was blocked"; no access to authenticated Vercel logs/production config in this session. Do not infer root cause from status.
- Real mobile devices, real staging latency and load test, trusted proxy/rate limits, admin account review, private WordPress/WooCommerce exports, missing legacy assets, DNS/redirect and business policy validation remain open. No production deploy, merge or private customer data changes.
