# Storefront migration — Next.js + Laravel

## Inventory and architecture
- Public WordPress snapshot: 171 posts, 27 pages, 4 products, two populated post categories, 16 detected YouTube videos.
- `migration-inventory.json` records the source sitemap, canonical routes, aliases, unresolved links, and failed media. 645/646 source image references were migrated into 641 local files.
- The existing Next.js header, footer, contact controls, maps and visual identity are shared by the new page templates. Products use the existing Laravel catalog and server-side COD pricing. No public page requires WordPress at runtime.
- The original WordPress pages with account/cart/checkout shortcodes are replaced with native routes. Checkout is guest COD; historical WooCommerce user accounts, passwords, and orders have NOT been imported. The account route explicitly directs customers to support.
- The old domain must remain operational until the private data and redirect plan are independently verified. The Next.js redirects use permanent redirects (HTTP 308). Do not claim that DNS or server-level redirects on .vn are already configured.

## Local QA
From repo root, with the existing Playwright + axe dependencies in `.qa/node_modules` and the local Laravel service running:
```sh
cd frontend
npm run lint
npm run build
cd ..
node scripts/run-storefront-qa.mjs chrome --http-only
node scripts/run-storefront-qa.mjs chrome
node scripts/run-storefront-qa.mjs edge
node scripts/run-storefront-qa.mjs firefox
node scripts/run-storefront-qa.mjs webkit
node scripts/run-storefront-qa.mjs chrome --motion
docker exec ntt-next-local-api-1 php artisan test
```
The browser suite intercepts POST requests, so it does not create live customer orders. Google Maps and other external resources are isolated during automated tests; real playback/map and actual mobile devices still require staging checks.

## Publishing content without WordPress
Laravel PHP 8.4+ with the project's locked Composer dependencies is required. Local Docker provides it. Run migrations before using the new consultation and content-management resources.
1. Back up the database. Run `php artisan migrate` in the intended environment.
2. Copy `frontend/src/data/migrated-content.json` into an accessible backend path (for Docker, use docker cp).
3. Run `php artisan content:import-storefront /path/to/migrated-content.json` for preview, then add `--apply` to import. Existing substantive edits are preserved. Legacy source aliases are retained in the DB rather than deleted.
4. In Filament, use Articles for posts, Trang và mô tả sản phẩm for existing static pages/product copy, Products for live pricing/availability, and Yêu cầu tư vấn to process submissions.
5. Export to a **new** path: `php artisan content:export-storefront /path/to/migrated-content.json /path/to/reviewed-snapshot.json`. The exporter rejects missing imported records, rejects legacy-domain body content and sanitizes HTML. Existing image references must be local assets. New article images must be added to the frontend public assets before publication.
6. Review the exported snapshot and media/links; replace the frontend snapshot only after review and run lint, build, and QA. Deploy the updated Next.js build. This is a controlled rebuild/publish workflow, not an instant runtime CMS.
7. Do not rerun the WordPress importer over editorial updates after cutover; it is an explicit source migration tool, not a runtime service.

## Before production cutover
- Verify private WooCommerce data export (users/orders), retention requirements, account migration or support strategy.
- Recover the missing source HEIC (404), confirm the unavailable old article URL and 4 KB MP4. See inventory. Four other historical aliases have been recovered and mapped.
- Verify all payment, promotion, return-policy language with the business; do not infer bank details or expired offers.
- Deploy backend schema/API first; test real non-production consultation and order requests, administrative access, address data, and monitoring. Back up before import.
- Check staging mobile/desktop Lighthouse, actual Safari/iOS and Android, external video/map, analytics and consent.
- Configure redirects for old domain and indexed paths; check 404s, submit the new sitemap and monitor Search Console.
- Do not merge/deploy a draft PR solely on the basis of local automated scores.
