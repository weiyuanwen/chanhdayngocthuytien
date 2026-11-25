# Laravel Admin Workflow Hardening — 26 November 2026

## Implemented and verified
- Order state machine with permitted transitions; row-level lockForUpdate and transaction on Filament save; order transition event history with actor; no order deletion from admin.
- Product create action transactionally creates a draft storefront editorial record; edit page links to editorial page; release cannot silently publish incomplete or unapproved product.
- Article schedule checked by all public article API endpoints and the static export; new products export from editorial snapshot only after manual approval.
- Additional MySQL composite indexes for published articles, active product sort, order statuses, new consultation statuses; verified EXPLAIN article/product scans use indexes.
- Rich-text editor replaces raw HTML textarea for article and storefront page content, safer validation for product prices/slugs, filters for article publication and products category/active.
- Role based dashboard/resources (admin, editor, sales, support), protected against data mutation by unauthorized roles; `admin:access user@example.com grant --role=editor|sales|support`, and revoke supported. Existing is_admin remains full admin.
- Duplicate published keys rejected by content export. Existing code-reviewed approval-SHA release process retained to avoid silently deploying customer-visible content.

## Verification
- 25 PHP tests, 309 assertions, passing in local Docker.
- MySQL migrations `2026_11_26_000100*` and `2026_11_26_000200*` applied locally; production migrations not executed.
- Example data preserved: 173 articles, 4 products, 31 storefront entries, 2 orders, 1 user.
- EXPLAIN confirms articles and product index usage; orders status query can still involve filesort.
- No CI result or authenticated admin visual QA has been confirmed yet. Do not mark as production ready without those checks.

## Remaining gaps / production release conditions
- The static Next.js storefront remains snapshot/build based. A Filament save does not directly update or deploy Next.js. Operator must run `node scripts/storefront-release.mjs export`, inspect candidate, approve SHA, apply, build and deploy by the existing release procedure.
- No production-grade media ingestion/CDN pipeline; image URL still requires existing local public `/images/` assets. Rich editor attachments were intentionally disabled to prevent silently uploading files not served by the storefront.
- Changing slugs remains discouraged: redirects/history and truly safe SEO re-mapping need a separate implementation.
- New products remain drafts until complete and explicitly approved. Product gallery and asset release must be checked before publication.
- Full multi-user authenticated browser UX (dashboard, forms, role-specific navigation) and performance benchmarks under production-sized datasets are not certified.
- No Vercel/deployment change and no merge performed.

## Next review
- Verify Filament policies with a role matrix for view/create/edit/delete, including access through Livewire/URL.
- Browser-render actual authenticated pages on 390/768/1440, correct errors and accessibility.
- Test promotion/rollback with an intentionally new complete product and article, plus generated frontend build and route verification.
- Expand media manager, redirect history and publication workflow only with safe shared storage/deployment architecture.
