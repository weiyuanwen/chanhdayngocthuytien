// Responsive visual and accessibility QA for the isolated admin login page.
import fs from "node:fs/promises";
import path from "node:path";
import {createRequire} from "node:module";
const require=createRequire(import.meta.url);
const {chromium,webkit}=require("../.qa/node_modules/playwright");
const AxeBuilder=require("../.qa/node_modules/@axe-core/playwright").default;
const root=path.resolve(import.meta.dirname,"..");
const base=process.env.ADMIN_QA_URL||"http://127.0.0.1:18000";
if(!/^http:\/\/(?:127\.0\.0\.1|localhost):[0-9]+$/.test(base))throw Error("Only local QA servers allowed");
const dir=path.join(root,".qa/admin-ux");
await fs.mkdir(dir,{recursive:true});
let failures=0;
for(const [name,driver] of [["chromium",chromium],["webkit",webkit]]){
  if(process.env.ADMIN_QA_BROWSER && name!==process.env.ADMIN_QA_BROWSER)continue;
  const browser=await driver.launch(name==="chromium"?{headless:true,channel:"chrome"}:{headless:true});
  try{
    for(const width of [390,768,1440]){
      if(process.env.ADMIN_QA_WIDTH && width!==Number(process.env.ADMIN_QA_WIDTH))continue;
      const ctx=await browser.newContext({viewport:{width,height:860}});
      const page=await ctx.newPage();
      const errors=[];
      page.on("requestfailed",req=>errors.push("requestfailed: "+req.url()+" "+req.failure()?.errorText));
      page.on("response",res=>{if(res.status()>=400&&res.url().includes("livewire"))errors.push("livewire HTTP "+res.status()+" "+res.url());});
      page.on("pageerror",e=>errors.push(e?.message && e.message!=="[object Object]" ? e.message : JSON.stringify({name:e?.name,stack:e?.stack,toString:String(e)})));
      page.on("console",message=>{if(message.type()==="error")errors.push("console: "+message.text());});
      const res=await page.goto(base+"/quan-tri/dang-nhap",{waitUntil:"domcontentloaded",timeout:22000});
      await page.locator('input[type="password"]').waitFor({timeout:15000});
      const state=await page.evaluate(()=>({
        title:document.title,
        overflow:document.documentElement.scrollWidth>window.innerWidth,
        email:!!document.querySelector('input[type="email"]'),
        password:!!document.querySelector('input[type="password"]'),
        labels:[...document.querySelectorAll("label")].map(x=>x.textContent?.trim()).filter(Boolean),
        hasSubmit:!!document.querySelector('button[type="submit"]')
      }));
      const result=await new AxeBuilder({page}).analyze();
      const serious=result.violations.filter(x=>["critical","serious"].includes(x.impact));
      await page.screenshot({path:path.join(dir,"login-"+name+"-"+width+".png"),fullPage:true});
      const ok=res.status()===200&&!state.overflow&&state.email&&state.password&&state.hasSubmit&&!errors.length&&!serious.length;
      console.log(JSON.stringify({name,width,status:res.status(),ok,errors,serious:serious.map(x=>({id:x.id,nodes:x.nodes.length})),...state}));
      if(!ok)failures++;
      if(process.env.ADMIN_QA_EMAIL && process.env.ADMIN_QA_PASSWORD){
        await page.locator('input[type="email"]').fill(process.env.ADMIN_QA_EMAIL);
        await page.locator('input[type="password"]').fill(process.env.ADMIN_QA_PASSWORD);
        await page.locator('button[type="submit"]').click();
        await page.waitForURL(u=>u.pathname==="/quan-tri"||u.pathname==="/quan-tri/",{timeout:15000});
        await page.waitForLoadState("networkidle",{timeout:15000});
        for(const route of ["/quan-tri","/quan-tri/bai-viet","/quan-tri/san-pham","/quan-tri/don-hang","/quan-tri/thu-vien-anh","/quan-tri/thu-vien-anh/create","/quan-tri/phat-hanh-website","/quan-tri/phat-hanh-website/create"]){
          // Allow the post-login page to finish its Livewire initialization
          // before beginning the next navigation.
          if(name==="webkit")await page.waitForTimeout(500);
          errors.length=0;
          const response=await page.goto(base+route,{waitUntil:"networkidle",timeout:25000});
          const main=page.locator("main");
          await main.waitFor({timeout:15000});
          await page.waitForTimeout(200);
          const overflow=await page.evaluate(()=>document.documentElement.scrollWidth>window.innerWidth);
          const a11y=await new AxeBuilder({page}).analyze();
          const violations=a11y.violations.filter(x=>["critical","serious"].includes(x.impact));
          const pass=response.status()===200 && new URL(page.url()).pathname===route && !overflow && !errors.length && !violations.length;
          await page.screenshot({path:path.join(dir,name+"-"+width+"-"+route.replaceAll("/","-")+".png"),fullPage:true});
          console.log(JSON.stringify({name,width,route,status:response.status(),pass,overflow,errors,serious:violations.map(x=>({id:x.id,nodes:x.nodes.map(n=>({target:n.target,html:n.html,summary:n.failureSummary}))}))}));
          if(!pass)failures++;
        }
      }
      await ctx.close();
    }
  }finally{await browser.close();}
}
if(failures)process.exitCode=1;
