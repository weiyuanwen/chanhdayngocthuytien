# Fullscreen navigation, location and contact QA

## Changes
- Mobile/tablet navigation up to 1200 CSS px fills the viewport below the sticky header; dynamic viewport height with fallback, reversible clip-path transition, scrollable submenus, reduced motion, background inert, keyboard focus loop and restoration.
- Automatic Maps embed near the location section (1000px root margin), stable dimensions and direct directions link. No initial Maps request in the prior Lighthouse measurement.
- Desktop consultation launcher; mobile direct phone and Zalo actions plus expandable secondary channels. Safe-area padding and coordination with menu/order dialog/input focus.

## Final integrated build (main b98b83e)
ESLint and Next.js production build passed. `node motion-regression.mjs <chrome|edge|firefox|webkit>`: Chrome 23/23, Edge 21/21, Firefox 20/20, WebKit 20/20. No page errors or automated axe findings in successful final runs. Screenshots and reports under ignored `.qa/motion-*`. Fullscreen geometry, focus, nested scroll and resize checked at 320x568, 390x844, 768x1024, 844x390 and 1194x834. Order POST mocked; tests do not create real orders. External map/video fixtures used for deterministic tests. An earlier live Chrome Maps check confirmed the real pin after loading.

## Limitations
WebKit Windows had an intermittent snapshot crash and an access-control message when a catalog fetch was interrupted by the next test navigation. Waiting for catalog completion before the next case produced a clean run; rapid real-world network/navigation behavior is not exhaustively certified. Physical iOS/Android devices and actual safe-area behavior remain unverified. In the final Chrome 4x CPU / limited network sample, 46 frames, p95 interval 90 ms, maximum 200 ms; functional reversal passed, but sustained smooth frame rate on low-end devices is not demonstrated. Prior contact-only Lighthouse: desktop 99/100/100/100, mobile 93/100/100/100, zero initial Maps requests; these are not final integrated-build or production scores.

Main's order changes and email migration are retained. Production deployment and actual order processing are outside this UI QA.
