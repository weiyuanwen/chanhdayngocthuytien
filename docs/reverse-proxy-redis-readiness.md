# Gateway, Redis and multi-replica readiness

## Verified local/CI topology (not a production deployment)

The disposable `compose.gateway-qa.yaml` starts an Nginx HTTP edge on **127.0.0.1:18879**, two isolated Laravel `artisan serve` replicas and a shared Redis cache. The edge overwrites untrusted `X-Forwarded-For`, forwards the actual edge-facing client address, and balances requests across both replicas. QA's `TRUSTED_PROXIES=172.16.0.0/12` is deliberately broad **only in its isolated disposable Docker network**.

`scripts/test-gateway-qa.mjs` clears **only the QA container's Redis DB** and sends 13 JSON POSTs to the rate-limited order endpoint with different forged `X-Forwarded-For` headers. The first 10 requests reach validation (422), and the next 3 return 429 with a positive `Retry-After`; both Laravel replicas handle requests, proving a shared counter and forwarded-header spoof rejection across the edge.

GitHub Actions `gateway` succeeded on branch `feat/full-storefront-migration`, commit `46fc00b`, after isolated SQLite initialization; Frontend and Laravel QA checks also passed. Production **was not modified**, and the QA service uses Artisan's development server, not PHP-FPM or a representative production workload.

## Run the isolated QA manually

```sh
docker compose -f compose.gateway-qa.yaml build api_a
docker compose -f compose.gateway-qa.yaml run --rm api_a composer install --no-scripts --no-interaction --prefer-dist --no-progress
# In the QA API volume: create the isolated SQLite DB, then run migrations.
docker compose -f compose.gateway-qa.yaml run --rm api_a php -r 'touch("/app/storage/app/private/gateway-qa.sqlite");'
docker compose -f compose.gateway-qa.yaml run --rm api_a php artisan migrate --force
docker compose -f compose.gateway-qa.yaml up -d --wait
node scripts/test-gateway-qa.mjs
docker compose -f compose.gateway-qa.yaml down -v --remove-orphans
```

Use the dedicated GitHub workflow for platform-independent Linux verification. Run the exact commands above only in this project's QA workspace; never aim `FLUSHALL` at a shared/prod Redis host.

## Production adoption checklist

Production environment must be reviewed against its actual infrastructure before claiming readiness:

- Terminate HTTPS at the real ingress; keep API/Redis on private networks with authenticated Redis and explicit network ACLs. Do not publish Redis or PHP-FPM ports.
- Prefer a real PHP-FPM/Nginx or supported process-managed production PHP runtime. **Never** benchmark `php artisan serve` as production capacity.
- Nginx/edge must **overwrite**, not blindly append, client-supplied `X-Forwarded-For` and `Forwarded` headers. If there is an upstream trusted load balancer/CDN, configure only its validated IP list and `real_ip_recursive` rules, not an open allowlist.
- Set Laravel `TRUSTED_PROXIES` to exact verified ingress addresses/CIDRs; avoid `*`, 0.0.0.0/0 or the QA-only Docker CIDR in real production without specific topology justification. Ensure HTTPS scheme forwarding matches the real gateway.
- Use shared `CACHE_STORE=redis`, a configured `REDIS_CLIENT`, per-environment Redis credentials/prefix and key/TTL policy. Confirm both replicas share the same rate-limit counters while unrelated applications have isolated namespaces.
- Use `APP_DEBUG=false`, least-privilege DB credentials, a dedicated app key and monitored 4xx/429/5xx rates.
- Test both limiter dimensions: per-IP and global orders/consultations, forged address headers, distinct legitimate clients behind a proxy, replica failover, `Retry-After`, network recovery and Redis failure behavior.
- Carry out production-like latency/load/soak tests, review TLS, WAF and worker tuning, and define a rollback plan **before** changing real traffic.

The independent gateway test is green; actual production network configuration and capacity remain an environment-specific release gate. Vercel has deliberately been excluded from this work.
