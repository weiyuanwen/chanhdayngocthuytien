# Ngọc Thủy Tiên — Local Next.js / Laravel

Repository: https://github.com/weiyuanwen/chanhdayngocthuytien
Base commit: 9deb5ca. Local changes: Refined Agriculture / Premium Commerce V3. No WordPress backend.

## Local services
- Storefront: http://127.0.0.1:8878/
- Laravel API: http://127.0.0.1:8000/api/products
- Filament: http://127.0.0.1:8000/admin (credentials in ignored `.local-admin.txt`)
- MySQL: isolated Docker volume `ntt-next-local_db`.

## Restart (PowerShell)
```powershell
cd D:\chanhdayngocthuytien-next
docker compose --env-file .env.local -f compose.local.yaml up -d
cd frontend
npm run build
npm run start -- -H 127.0.0.1 -p 8878
```
Run the last two commands in a terminal after stopping the existing local Next process if necessary. `.env.local`, `backend/.env`, and `frontend/.env.local` are already configured and ignored. New environments need unique local DB passwords in root `.env.local`, matching backend/.env, APP_KEY and migrations; install dependencies via npm ci and docker compose run --rm api composer install before booting a fresh API. Do not use local credentials in production.

## Changes and QA
- Homepage design and responsive motion in `frontend/src/components/premium-home.tsx` and `frontend/src/app/premium.css`. Original company photos stored under `frontend/public/images/nursery/`; source URLs available in prior public site manifest. The supplied banner remains in the repository. Product ordering uses Laravel API and backend-authoritative prices; COD requests await CSKH confirmation.
- Production build and ESLint passed. Laravel test suite: 4 tests, 12 assertions, SQLite isolated from MySQL. API: four seeded products. Two browser QA orders of 2 NTT ONE units / 4,500,000 VND were created and cancelled locally (IDs 2 and 3).
- Chrome QA at 320, 390, 768, 1024, 1440, 1920 px: no overflow, 13/13 homepage images, search, comparison, calculator, menu, journey controls, three article pages and order flow passed. See `.qa/report.json` and screenshots. `node .qa/browser-qa.mjs` repeats the test; only pass `--order` when intentionally creating another local QA order. Google Maps embed returned HTTP 200; visual map tile rendering depends on network and is not guaranteed. Original business embed and external Maps link preserved.
- Real nursery MP4 is not provided. Current journey uses published photos and supports `NEXT_PUBLIC_NURSERY_VIDEO_URL` when an approved local/remote MP4 is supplied. Verify copyright and live payment/shipping configuration before deploying. No production changes or push performed.
