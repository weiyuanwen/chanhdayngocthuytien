#!/usr/bin/env node
// Local, isolated Nginx -> two Laravel instances -> shared Redis QA.
// Start: docker compose -f compose.gateway-qa.yaml up -d
// Initialize dependencies in QA vendor: docker compose -f compose.gateway-qa.yaml run --rm api_a composer install --no-scripts
// Run: node scripts/test-gateway-qa.mjs
// Teardown: docker compose -f compose.gateway-qa.yaml down -v
import {spawnSync} from "node:child_process";
import assert from "node:assert/strict";

const endpoint = "http://127.0.0.1:18879/api/don-hang";
const clear = spawnSync("docker",["exec","ntt-gateway-qa-redis-1","redis-cli","FLUSHALL"],{encoding:"utf8",timeout:10000});
assert.equal(clear.status,0,"Isolated QA Redis must be available");
assert.match(clear.stdout,/OK/);
const body = JSON.stringify({customer_name:"QA",phone:"000",address:"Test",items:[]});
const responses=[];
for(let i=0;i<13;i++){
  const result = await fetch(endpoint,{
    method:"POST",signal:AbortSignal.timeout(8000),body,
    headers:{"Content-Type":"application/json","Accept":"application/json",
      "X-Forwarded-For":`198.51.100.${i+1}`},
  });
  responses.push({
    status:result.status,upstream:result.headers.get("x-qa-upstream"),
    retry:result.headers.get("retry-after"),
  });
  await result.arrayBuffer();
}
assert(responses.slice(0,10).every(x=>x.status===422),
  "First ten invalid orders should pass the shared limiter then fail validation");
assert(responses.slice(10).every(x=>x.status===429 && Number(x.retry)>0),
  "Requests above the shared per-IP quota must receive 429 and Retry-After");
assert(new Set(responses.map(x=>x.upstream)).size===2,"Both Laravel replicas must handle requests");
assert(responses.slice(10).every(x=>x.upstream),"429 must pass through Nginx");
console.log(JSON.stringify({passed:true,requests:responses.length,expected_422:10,
  expected_429:3,upstreams:[...new Set(responses.map(x=>x.upstream))]},null,2));
