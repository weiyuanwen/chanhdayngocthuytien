# Storefront UI polish — round 1

Scope: frontend presentation, native controls, touch/keyboard/scroll motion, responsive visual quality and resource usage. Based on origin/main after PR #14; PR #15 is separate and was not merged. No database, API contract, business logic, public content snapshot or media asset changes.

## Findings and changes
- Three local search inputs still used native search chrome after the header-only Safari fix. Replaced with shared accessible text/searchbox control: one search icon, one clear button (44 px), search keyboard hint and restored focus. Existing filter behavior and result counts preserved.
- On WebKit, shop sort showed a gray inset native select, mismatched font and a second border. Native select semantics remain, with consistent CSS appearance and a single chevron. Mobile/tablet form fields (quantity, checkout, consultation, sort) now at least 16 px, avoiding the common iOS auto-zoom threshold. Local search input height 36 → 44 px; mobile quantity/text input 46 → 50 px.
- Product gallery changed from instant thumbnail swap to browser-native horizontal scroll snap. Full original pictures (contain), arrow controls, thumbnails, keyboard Home/End/Left/Right, position counter and reduced motion; no gesture interception, no extra library. Lazy load noninitial full images. Native touch swipe tested with CDP; WebKit tested controls and scroll position.
- Rapid video rail next/previous requests preserve the pending target. Decorative background videos respect Save-Data/2G, reduce-motion, viewport visibility and tab visibility. Poster remains visible. The two source MP4s total 9,265,377 bytes; skipping them can avoid that source payload, not a measured normal-session transfer saving.
- Mobile/tablet footer link targets at least 32 px; legal links remain reachable above the fixed dock. Headings balance wraps and mobile breadcrumb/intro spacing tightened. Existing real photos, brand, and content retained.
- Removed 58 stylesheet rules solely for legacy carousel and video slider/YouTube lite selectors (unreferenced legacy components, no active imports). Cumulative gzip 30,718 → 30,518 bytes; CSS budget unchanged. No new dependency.
- Updated older motion test to inspect the actual interpolating desktop panel height (rather than opacity of the persistent panel surface); use scoped accessible search selectors after consolidation. New UI regression suite in existing CI.

## Evidence (local)
- 10 routes × 4 configurations (iPhone WebKit 390px, Chromium 320px phone, 820px tablet, 1440px desktop): 40/40 layout checks; clear control, gallery keyboard/navigation/touch, rapid video stepping, footer reachability, contact panel and Save-Data tested. All non-checkbox/radio main fields observed on touch-sized configurations >=16px. No horizontal overflow.
- Visually reviewed actual rendered before/after captures for shop, mobile and desktop product, contact and footer. Saved local JPEGs in .qa/ui-polish/{before,after}. Automated browser images are not physical-device sign-off.
- Storefront functional: Chromium 32/32, WebKit 32/32. Motion regression: Chrome 24/24, WebKit 21/21; axe on tested home, order, mobile and discovery states reported zero violations. Chrome simulated 4x CPU/slow network case passed functional criteria but variable frame timing (p95 55 ms in concurrent run); no claim of 60fps on low-end hardware.
- Header search 6/6; search performance 4/4; responsive header 39/39; desktop motion 6/6; skeleton 8/8.
- Production build 413/413, ESLint/CSS lint PASS, 29.8 KiB cumulative gzip.
- Remaining: physical iPhone/Android/Safari native keyboard, measured production CWV, mobile Lighthouse target >95, complete visual inspection of every migrated article/policy and real third-party map/video network behavior. This is a tested improvement round, not an exhaustive quality certification. No production merge/deploy.
