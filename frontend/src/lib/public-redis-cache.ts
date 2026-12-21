import "server-only";
import { createHash } from "node:crypto";
import { Redis } from "@upstash/redis";

let client: Redis | undefined;

function redisClient() {
  const url = process.env.UPSTASH_REDIS_REST_URL ?? process.env.KV_REST_API_URL;
  const token = process.env.UPSTASH_REDIS_REST_TOKEN ?? process.env.KV_REST_API_TOKEN;
  if (!url || !token) return null;
  try {
    return client ??= new Redis({
      url, token, retry: false,
      signal: () => AbortSignal.timeout(700),
    });
  } catch {
    return null;
  }
}

// Only call for public, credential-free GET endpoints with bounded URL inputs.
// Redis failures must never prevent reading the authoritative API.
export async function fetchCachedPublicJson(url: URL, ttl: number, timeout: number): Promise<Response> {
  const redis = redisClient();
  const digest = createHash("sha256").update(url.href).digest("hex");
  const key = `ntt:public-json:v1:${process.env.VERCEL_ENV ?? "local"}:${digest}`;
  if (redis) {
    try {
      const hit = await redis.get<{ value: unknown }>(key);
      if (hit && Object.hasOwn(hit, "value")) return Response.json(hit.value);
    } catch {
      // An unavailable cache is a miss.
    }
  }

  const response = await fetch(url, {
    headers: { Accept: "application/json" },
    cache: "no-store",
    redirect: "error",
    signal: AbortSignal.timeout(timeout),
  });
  if (redis && response.status === 200 && response.headers.get("content-type")?.includes("application/json")) {
    try {
      const length = Number(response.headers.get("content-length") ?? 0);
      if (length <= 1_000_000) {
        const body = await response.clone().text();
        if (body.length <= 1_000_000) {
          const value: unknown = JSON.parse(body);
          if (value !== null && typeof value === "object") await redis.set(key, { value }, { ex: ttl });
        }
      }
    } catch {
      // Cache writes and malformed JSON are handled by the caller as usual.
    }
  }
  return response;
}
