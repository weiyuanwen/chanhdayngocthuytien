# Header and mobile navigation visual consistency

## Scope

This PR includes the previously implemented Global Search (not in merged PR #7), and resolves the subsequent reported header defects from the provided tablet screenshots. No Vercel/deployment changes.

### Root causes and corrections
- Mobile Menu button foreground and chevron inherited browser button defaults. Explicitly specify forest green `#193327` and synchronize icon stroke, preserving hover/focus semantics.
- Home uses a 1280px content container with different responsive widths from the storefront `.store-wrap` (1240px) and some article templates. Header/Menu/Search now use one scoped width: `min(100% - 40px, 1240px)`; at 767px and below, `calc(100% - 32px)`. The header's scoped selectors override the home container rules, while prose and editorial widths remain unchanged.
- Remove conflicting <=375px width override which formerly narrowed header to a different edge on small screens, now aligned with storefront content at all breakpoints.
- `scripts/test-header-consistency.mjs` verifies actual computed bounds, menu and chevron color, and absence of horizontal overflow at 13 widths (320–1920px) on the homepage, a published article, and the shop: 39/39 cases. Included in GitHub browser smoke CI.

### Verification before PR creation
- Next.js production build passed.
- `npm run lint` and `npm run lint:css` passed; CSS gzip 28.09 KiB, exact repeats 22, under existing limits.
- Dedicated Header 39/39 and Global Search 6/6.
- Chrome storefront 32/32, WebKit 32/32, Chrome motion/accessibility 24/24 with no reported axe violations.

### Integration

PR #7 was merged on 2026-11-25 at 16:32 UTC; changes above that merged base remain unmerged. Open a new PR from `fix/header-consistency-global-search` against `main`. Do not merge or deploy without the user's next instruction.
