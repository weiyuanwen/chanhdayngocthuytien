# Product evolution — round 5: mobile LCP and JavaScript

## Scope
Continue PR #7 on `feat/full-storefront-migration`. Only keep measured nonregressive work. The requested Lighthouse mobile target >95 remains unverified and is **not** a release pass.

## Changes
- Isolate the interactive navigation/menu module into `premium-header.tsx` and stop including all home-specific media, calculator and scroll-story code in the shared header import chain. Homepage retains `PremiumHero`, `NurseryJourney`, `PlantCalculator`; storefront shares the header only. Header/menu behavior and layout are unchanged.
- Reduce `Be_Vietnam_Pro` from 400/600/700 to 400/700 weights, preserving the bold weight used for brand and titles while removing redundant network font subsets. A 400-only trial measured 92/100 but synthesizes bold text; reverted due typography fidelity.

## Lighthouse evidence (mobile simulated, Lighthouse 12, local Next production start)
- Prior round detail 88–89/100; shop 89/100, LCP approx 3.72–3.79 seconds.
- After module split before font reduction, two detail runs 89/89 with LCP 3718/3728 ms and TBT 54/56 ms; two shop runs 89/89 with LCP 3689/3697 ms and TBT 44/44 ms.
- After retaining 400 and 700 weights, detail 91/100, LCP 3446 ms, TBT 67ms; shop 91/100, LCP 3460ms, TBT 42ms. Another run: detail 91/100 LCP 3389ms, shop 91/100 LCP 3373ms, both with higher TBT. Lighthouse diagnostic resource count fell from nine font files initially to six.
- Remaining heavy cost: LCP element render delay around 85–88% of simulated LCP, `unused-javascript` warning roughly 50KiB in Next/React client chunks. Do not claim that the target >95 is met based on these scores. Investigate architecture-level hydration splits, CSS delivery, server-rendering of product/catalog HTML or partial client islands in a separate focused iteration.
- 400-only weight experiment: detail/shop 92/92, LCP 3308/3341 ms, 3 font downloads; **not retained**, because synthesized 700-weight typography can damage brand fidelity.

## Verification
- Next production build succeeded 412/412 static pages; TypeScript passes.
- ESLint clean.
- Chrome functional QA 32/32 at mobile 390px and desktop 1440px after split and on final build.
- WebKit functional QA 32/32; motion QA 24/24 including simulated low-end performance, accessibility, menu focus, responsive scrolling; HTTP crawl 384/384, static assets 641, 0 failures.
- No changes to backend/API security/cache and no deployment or production load tests in this round.

## Remaining release gate
Target >95 mobile **not achieved**. Current reliable local result about 91/100; production field Core Web Vitals and hosted deployment still require validation. Do not merge based on this result alone.
