# Motion interaction regression

Run the storefront production build at http://127.0.0.1:8878 and the local Laravel API at port 8000 with four seeded cultivars. See README-LOCAL.md. The order request in this regression suite is intercepted and fulfilled locally; it does not create a real order.

From the repository root:

```powershell
npm install --prefix .qa --no-save playwright@1.65.1 @axe-core/playwright@4.14.0
node .qa/node_modules/playwright/cli.js install firefox webkit
node motion-regression.mjs chrome
node motion-regression.mjs edge
node motion-regression.mjs firefox
node motion-regression.mjs webkit
```

Chrome and Edge require their desktop installations. Run sequentially to avoid competing for CPU during frame measurements. Reports and screenshots are written to ignored .qa/motion-<engine>/ directories. A nonzero exit indicates a failed scenario, page error or automated axe violation.

Coverage: desktop and mobile viewport/orientation changes, reversible mega menu with sampled intermediate frames, hover/keyboard/Escape, natural scrolling, touch drag in Chromium, search/comparison/calculator, user-initiated video loading, native dialog focus restoration and resize, duplicate request suppression, reduced motion, retry after simulated network failure, and automated WCAG A/AA checks. Chrome also samples frame intervals with 4x CPU throttling and limited network.

Final local run: Chrome 18/18, Edge 16/16, Firefox 15/15, WebKit 15/15; no page errors or axe violations in the sampled home, order and mobile scans. CPU throttling sample: 92 frames, p95 gap 15 ms, max gap 65 ms. This is not a guarantee of sustained 60 FPS.

External HTTPS requests are blocked in this deterministic test. Google Maps tiles, real YouTube playback and approved nursery MP4 are not validated by this suite. WebKit on Windows is not a real iOS Safari test. Touch, viewport and reduced-motion settings are emulated; physical phones, tablets, actual keyboard behavior, assistive technology and 120 Hz screens remain unverified. Automated axe scans do not establish WCAG conformance.
