// Bounded LOCAL-only GET smoke/load benchmark. Does not submit orders.
import {performance} from "node:perf_hooks";
const base = process.env.LOAD_BASE || "http://127.0.0.1:8878";
const target = new URL(base);
if (!["http:","https:"].includes(target.protocol) || !["127.0.0.1","localhost","[::1]"].includes(target.hostname) || target.username || target.password || target.pathname!=="/" || target.search || target.hash) {
  throw Error("Safety guard: only local loopback HTTP(S) targets without credentials are allowed");
}
const boundedInt=(value,fallback,max)=>{
  if(value===undefined)return fallback;
  const n=Number(value);
  if(!Number.isInteger(n)||n<1||n>max)throw Error("Load parameters must be positive bounded integers");
  return n;
};
const concurrency=boundedInt(process.env.LOAD_CONCURRENCY,8,20);
const requests=boundedInt(process.env.LOAD_REQUESTS,300,1000);
const paths = ["/", "/cua-hang", "/giong-chanh-day-ntt-one", "/kien-thuc", "/api/san-pham"];
const results = [];
let cursor=0;
async function worker(){
  while (true){
    const index=cursor++;
    if(index>=requests)return;
    const url=new URL(paths[index%paths.length],target);
    const start=performance.now();
    try{
      const response=await fetch(url,{method:"GET",headers:{"Accept":"text/html,application/json"},signal:AbortSignal.timeout(7000),cache:"no-store"});
      await response.arrayBuffer();
      results.push({path:url.pathname,code:response.status,elapsed:performance.now()-start});
    }catch(error){results.push({path:url.pathname,code:0,elapsed:performance.now()-start,error:String(error)});}
  }
}
const start=performance.now();
await Promise.all(Array.from({length:Math.min(concurrency,requests)},worker));
const elapsed=(performance.now()-start)/1000;
const successes=results.filter(r=>r.code>=200&&r.code<400);
const sorted=results.map(r=>r.elapsed).sort((a,b)=>a-b);
const byPath=Object.fromEntries(paths.map(p=>{
  const times=results.filter(x=>x.path===p).map(x=>x.elapsed).sort((a,b)=>a-b);
  return [p,{count:times.length,p50ms:Math.round(times[Math.floor((times.length-1)*.5)]),p95ms:Math.round(times[Math.floor((times.length-1)*.95)])}];
}));
const percentile=p=>Math.round(sorted[Math.min(sorted.length-1,Math.floor((sorted.length-1)*p))]||0);
const out={base,targetPaths:paths,requests:results.length,concurrency,seconds:Number(elapsed.toFixed(2)),rps:Number((requests/elapsed).toFixed(1)),successRate:Number((successes.length/requests*100).toFixed(2)),p50ms:percentile(.5),p95ms:percentile(.95),p99ms:percentile(.99),statuses:Object.fromEntries([...new Set(results.map(r=>r.code))].map(s=>[s,results.filter(r=>r.code===s).length])),byPath,errors:results.filter(r=>r.error).slice(0,5)};
console.log(JSON.stringify(out,null,2));
if(successes.length!==requests)process.exitCode=1;
