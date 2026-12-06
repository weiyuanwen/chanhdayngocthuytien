// Starts and stops an isolated local production server; no real order submissions.
import {spawn,spawnSync} from 'node:child_process';
import {openSync,mkdirSync,closeSync} from 'node:fs';
import path from 'node:path';
import {startContentApi} from './test-support/content-api.mjs';
const port=process.env.MIGRATION_PORT||'19673';
const base='http://127.0.0.1:'+port;
mkdirSync('.qa',{recursive:true});
const out=openSync('.qa/migration-production-server.log','w');
const api=await startContentApi();
const child=spawn(process.execPath,['node_modules/next/dist/bin/next','start','-H','127.0.0.1','-p',port],{cwd:path.resolve('frontend'),env:{...process.env,API_BASE_URL:api.origin},stdio:['ignore',out,out]});
try{
 for(let i=0;i<60;i++){
  if(child.exitCode!==null)throw Error('Production server exited: '+child.exitCode);
  try{const res=await fetch(base+'/',{signal:AbortSignal.timeout(1000)});if(res.ok&&(await res.text()).includes('premium-journey-video'))break;}catch{}
  if(i===59)throw Error('Production server not ready');
  await new Promise(r=>setTimeout(r,250));
 }
 const engine=process.argv[2]||'chrome';
 const args=process.argv.includes('--motion')?['motion-regression.mjs',engine]:['scripts/audit-storefront.mjs',process.argv.includes('--http-only')?'--http-only':'--browser-only'];
 const result=spawnSync(process.execPath,args,{env:{...process.env,MIGRATION_BASE:base,MIGRATION_ENGINE:engine},stdio:'inherit',timeout:180000});
 if(result.error)throw result.error;
 process.exitCode=result.status??1;
}finally{child.kill();closeSync(out);}
