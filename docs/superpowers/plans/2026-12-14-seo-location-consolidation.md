# SEO Location Article Consolidation Implementation Plan

**Goal:** Consolidate near-duplicate location articles while preserving the four URLs with Search Console clicks.

**Architecture:** Permanently redirect 27 low-value location articles to the existing `/khu-vuc` hub. Keep one shared slug list so sitemap generation and article discovery omit redirected URLs, while the hub links to the four retained articles.

**Tech Stack:** Next.js 16 App Router, TypeScript, Laravel article API, Google Search Console.

**Spec:** `docs/seo-index-audit-2026-12-14.md`

## Global Constraints

- `.vn` remains the canonical host.
- Do not access or infer API mappings from `staging.chanhdayngocthuytien.vn`; it is WordPress.
- Do not invent locality-specific facts; preserve only pages with observed Search Console clicks.
- Redirected URLs must not appear in sitemap, search results, article lists, or related links.

## Review Focus

- Missing or renamed article slugs should not break sitemap generation or the region hub.
- API downtime should not remove the existing static regional links.
- All four retained URLs should remain reachable from `/khu-vuc`.
- All 27 consolidated URLs should resolve in one permanent hop to `/khu-vuc`.
- Article pagination should remain correct after consolidating URLs.

### Implementation

- [x] Add a shared list of 4 retained and 27 consolidated article slugs.
- [x] Add permanent redirects and omit consolidated articles from sitemap/search/listings/related links.
- [x] Add links for the retained articles to `/khu-vuc`.
- [ ] Run frontend lint and production build.
- [ ] Deploy and verify the 27 redirects, sitemap removals, hub links, and internal links.
- [ ] Recheck Search Console and request indexing for the canonical hub/retained URLs where appropriate.
