# Laravel Admin — Media, Publication & SEO Delivery (26/11/2026)

## Completed
- Filament **Thư viện ảnh**: image upload (JPEG, PNG, WebP, AVIF <=8 MB), MIME and signature validation, content SHA-256 deduplication, alt text, public URL, archive/restore without deleting bytes; editor/admin only.
- Static storefront media handoff: a reviewed export rewrites /storage/editorial/ content to /images/editorial/ with immutable SHA manifest, detects checksum drift and copies verified assets only upon release apply.
- Filament **Phát hành website**: editors create candidate from current snapshot, review added/updated/removed counts, inspect and download JSON and SHA digest; only full admin may approve SHA; removal requires extra explicit confirmation. Local worker accepts only an approved job and an unchanged published baseline; builds Next and validates assets, records successful build, restores the prior snapshot if it fails. No production deployment or silent merging.
- Article/product slug changes create permanent internal redirects; cycle detection, chain compression, and fail-closed export when historical content disappears without redirect. Next reads approved redirect rules from snapshot.
- Responsive Admin tables: media thumbnail, fewer columns shown by default, constrained cell content. Rich text editing no longer silently accepts external image attachments; approved Media Library supplies URLs.
- HTML final release protection: HTML parsed with parse5, active content and unsafe URL schemes rejected, unexpected/unsafe attributes stripped when constructing the deployed snapshot; legacy safe markup preserved.
- QA: Laravel 37 tests/469 assertions (SQLite), frontend lint, production build generating 413/413 pages, login screen responsive axe/Chromium/WebKit 390/768/1440 (6/6), security HTML cases, controlled media release test with cleanup and fallback. Synthetic indexed-query QA: 10,000 articles, 10,000 orders, 5,000 products, 30 readings/query; SQLite p95 ~= 0.03-0.05 ms in this environment, *not* production performance.

## Local use
1. In Laravel, run `php artisan migrate --force` and `php artisan storage:link`; ensure persistent, shared `storage/app/public` and `storage/app/private` across workers (S3/shared volume on production, not ephemeral disk).
2. Visit `/admin/media-assets` for image management; article/product fields have a Media Library shortcut. Edited content stays in Laravel until a reviewed Next snapshot release.
3. Visit `/admin/publications/create` and upload the *current deployed snapshot* (frontend/src/data/migrated-content.json); backend creates a new candidate with count/SHA and no deployment.
4. Inspect candidate JSON and changes; full admin approves by entering exact 64-character SHA-256. Candidate changes remain an explicit editorial decision.
5. On the authorized Windows working tree only: `node scripts/publication-worker.mjs --once` (or supervised `--watch`). This performs *local* copy + build + audit; then review git diff and separately commit/deploy through the existing deployment review process.
6. To restore local snapshot manually, use the verified backup via `node scripts/storefront-release.mjs rollback <backup.json> --approve=<SHA256>`; it does not redeploy an already running remote service.

## Kiểm tra SEO khi soạn bài

1. Mở **Nội dung → Bài viết → Tạo bài hoặc Sửa bài**. Nhập tiêu đề, đường dẫn và tóm tắt trong khoảng 155 ký tự.
2. Nhập cụm từ khóa chính trong **Kiểm tra SEO**. Điểm và gợi ý cập nhật sau khi ngừng gõ, kể cả với nội dung chưa lưu. Kiểm tra lại bản xem trước tìm kiếm trước khi lưu.
3. Cụm từ khóa được lưu cùng bài để dùng khi biên tập. Điểm SEO là gợi ý để rà soát nội dung. Khi bài sẵn sàng, dùng quy trình **Phát hành website** ở trên.

Khi triển khai tính năng, chạy migration Laravel để thêm trường `focus_keyphrase`. Bản xem trước dùng tiêu đề, tóm tắt và cách rút gọn mô tả của mã Next.js hiện tại trong `frontend/src/data/storefront.ts`.

## Operating cautions / outstanding acceptance work
- Production publish depends on a secure shared storage and deployment runner. The local worker uses Docker's `ntt-next-local-api-1`; **this is not a production deploy agent**. A true production one-click publish is not enabled and must not be represented as such.
- Authenticated browser QA on isolated SQLite runtime: 8 Admin routes × 3 viewports (390/768/1440) × 2 engines (Chromium/WebKit) = **48/48 PASS** (HTTP 200, no document overflow, page errors or serious/critical axe violations). Login 6/6 PASS. Fixes: accessible text button on three filter tables; stronger Emerald primary for readable active sidebar; wait for Livewire post-login network idle before QA navigation so WebKit does not cancel pending requests. Screenshots available locally under `.qa/admin-ux/`. This automated smoke/axe success is **not** a substitute for visual manual review or populated real-data table assessment, which remain pending. A separate isolated Chromium functional test now passes keyboard Tab focus, interactive filter buttons on article/product/order tables, actual FilePond PNG upload through Livewire, verified persisted SHA-256 and alt text, and controlled cleanup of its own synthetic asset. The QA container must use `APP_ENV=qa`, not `testing`, because Livewire's `testing` environment selects an unconfigured `tmp-for-tests` disk for HTTP uploads.
- The production canonical domain, staging topology, MySQL concurrent throughput and live rollback of deployed frontend still need independent verification.
- The candidate exported from the local existing DB shows updates to 202 snapshot items; **never auto-apply** this candidate without content review.
- No merge, deploy or Vercel configuration change is included in this branch. Source remains on the feature branch until review.

## Follow-up verification (26/11/2026)
- Worker `--once` exits nonzero when an approved job fails. Duplicate media uploads restore missing files and reject corrupted cached bytes; regression test added. Sanitizer and media release regressions added to CI.
- Local Laravel suite: 38 passed, 475 assertions. ESLint and Next production build (413/413 pages) passed. Sanitizer (10 attacks) and media release/checksum/cleanup regressions passed. Login axe matrix passed 6/6. Authenticated matrix remains gated as described above; screenshots under `.qa/admin-ux/` are local-only.
- `ADMIN_QA_EMAIL` and `ADMIN_QA_PASSWORD` optionally enable authenticated checks in `scripts/test-admin-responsive.mjs`; use an authorized isolated account only. `ADMIN_QA_BROWSER` and `ADMIN_QA_WIDTH` optionally narrow diagnostics; unset for full acceptance runs. Latest full authenticated rerun: **48/48 PASS**, login **6/6 PASS** (26 Nov 2026).
- Unified PR combines #8 header/global search/skeleton, #9 admin workflows/roles and #10 media/publication/redirect/UX. Changes rebased logically onto latest `main` via merge commit. Retain draft until production integration and editorial acceptance gates are satisfied.

## Quality gates
- `docker exec ntt-next-local-api-1 php artisan test`
- `node scripts/test-sanitizer-security.mjs`
- `node scripts/test-publication-media.mjs`
- `node scripts/test-admin-responsive.mjs` (requires isolated local QA server; set approved `ADMIN_QA_EMAIL`/`ADMIN_QA_PASSWORD` for full 48-route suite)
- `node scripts/test-admin-functional.mjs` (requires same approved isolated QA credentials; tests filter interactions, keyboard focus and real FilePond upload with cleanup)
- `npm --prefix frontend run lint`
- `npm --prefix frontend run build`

## Security notes
- The HTML sanitizer must remain active on **final apply**, not only on earlier CMS export.
- SHA approval binds exact candidate bytes and previously published baseline; storing SHA alone does not mean content has undergone human editorial review.
- Media deletion archives records but keeps immutable files so published sites cannot break. Old assets require separate usage/audit before offline cleanup.
