# Mobile commerce and performance QA

## Production connection (required before deployment)
The production JS previously fell back to `http://127.0.0.1:8000` in each visitor's browser; the public frontend's `/api/products` also returned 404. Browsers now call same-origin `/api/products` and `/api/orders`. The server forwards only those endpoints to the configured Laravel origin. It validates the configured origin, limits POST size, retains upstream validation/status and prevents caching or forwarding credentials. There is no automatic production localhost fallback.

Set **API_BASE_URL** to the actual HTTPS Laravel origin (without a path) in Vercel Production and Preview environment settings as appropriate. For local use, `API_BASE_URL=http://127.0.0.1:8000` in frontend/.env.local; the existing NEXT_PUBLIC_API_URL variable is supported as a migration fallback on the server. Restart/redeploy. Verify GET /api/products returns the real catalog, then verify an authorized test order. Do not use a local or guessed backend in production. The backend must actually be hosted and reachable by Vercel. Review Laravel proxy-aware rate limiting before launch: the existing 10/minute order throttle may see the proxy IP rather than the individual visitor. The production backend URL and its availability are not established by these changes.

## Playback
Only the chosen video iframe is created on tap. autoplay=1, mute=1 and playsinline=1 allow muted inline autoplay on supporting browsers; enable audio using the native player. The direct YouTube link remains available after tapping if the embed fails. Live YouTube Chrome mobile emulation: video paused=false, currentTime advanced past 1s, readyState=4. WebKit Windows produced a player but currentTime=0 / readyState=0 during the live observation; actual iOS Safari playback is not certified.

## Lighthouse (local production build, 12.8.2)
Mobile before performance-specific optimizations: 85/98/100/100 (Performance/A11y/Best Practices/SEO), LCP 4.0s, TBT 160ms, CLS 0. Final: 95/100/100/100, LCP 2.6s, TBT 130ms, CLS 0. Desktop final: 99/100/100/100, LCP 0.8s, TBT 20ms, CLS 0. An earlier desktop iteration scored 100/100/100/100. These are lab runs, not PageSpeed production results or a guarantee of 100. Agentic Browsing was not available in this Lighthouse version.

```powershell
npm install --prefix .qa/lh12 --no-save --no-audit --no-fund lighthouse@12.8.2
node .qa/lh12/node_modules/lighthouse/cli/index.js http://127.0.0.1:8878/ --chrome-flags="--headless --no-sandbox" --output=json --output-path=.qa/lighthouse-mobile.json
node .qa/lh12/node_modules/lighthouse/cli/index.js http://127.0.0.1:8878/ --chrome-flags="--headless --no-sandbox" --preset=desktop --output=json --output-path=.qa/lighthouse-desktop.json
```

## Regression
Chrome 20/20, Edge 18/18, Firefox 17/17, WebKit 17/17. No page exceptions or automated axe findings in the successful runs. New assertions check full product image containment/stacking, initial iframe count and autoplay parameters; the reload-scroll checks remain. WebKit's axe helper page failed on this environment, so the suite now injects the same axe-core engine into the page for its frame-free scans. Order UI regression intercepts POST; separately local real API catalog returned 200/four products and invalid POST returned 422; disallowed endpoint/mime returned 404/415. Physical iOS/Android and production media/API remain unverified. Evidence in ignored .qa/ directory. See MOTION-QA.md for test setup.
