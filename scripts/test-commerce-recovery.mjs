#!/usr/bin/env node
// Synthetic QA only: the Next proxy talks to this loopback fixture, never production.
import assert from "node:assert/strict";
import {createServer} from "node:http";
import {spawn} from "node:child_process";
import {setTimeout as delay} from "node:timers/promises";
import {createRequire} from "node:module";
import path from "node:path";
import {mkdir} from "node:fs/promises";
const require=createRequire(new URL(process.env.CI?"../frontend/package.json":"../.qa/package.json",import.meta.url));
const {chromium,webkit,devices}=require("playwright");
const base="http://127.0.0.1:19891",upstream="http://127.0.0.1:19892";
const state={consult:[],orders:[]};
const mock=createServer(async(req,res)=>{
  const url=new URL(req.url,upstream);
  const send=(status,data,headers={})=>{res.writeHead(status,{"Content-Type":"application/json",...headers});res.end(JSON.stringify(data));};
  if(url.pathname==="/api/san-pham")return send(200,[{slug:"chanh-day-ntt-one",name:"NTT ONE",price:2250000,compare_price:null}]);
  if(url.pathname==="/api/bai-viet")return send(200,{data:[],links:{},meta:{current_page:1,per_page:12,last_page:1,total:0}});
  if(url.pathname==="/api/dia-chi"){
    const district=url.searchParams.get("district");
    const province=url.searchParams.get("province");
    const data=district==="643"?[{code:"00001",label:"Xã A"}]
      :district==="660"?[{code:"00002",label:"Xã B"}]
      :province==="64"?[{code:"643",label:"Huyện A"}]
      :province==="66"?[{code:"660",label:"Huyện B"}]
      :[{code:"64",label:"Gia Lai"},{code:"66",label:"Đắk Lắk"}];
    return send(200,{data,last_page:1});
  }
  if(req.method!=="POST")return send(404,{});
  let body="";for await(const chunk of req)body+=chunk;
  const payload=JSON.parse(body);
  if(url.pathname==="/api/yeu-cau-tu-van"){
    state.consult.push(payload);
    if(payload.phone===".........")return send(422,{errors:{phone:["Invalid"]}});
    const matches=state.consult.filter(p=>p.phone!==".........");
    if(matches.length===1)return send(429,{message:"Limit"},{"Retry-After":"120"});
    if(matches.length===2)return send(503,{message:"Lost response"});
    return send(200,{request_number:123});
  }
  if(url.pathname==="/api/don-hang"){
    state.orders.push(payload);
    return send(201,{order_number:456});
  }
  return send(404,{});
});
await new Promise((resolve,reject)=>mock.listen(19892,"127.0.0.1",resolve).once("error",reject));
const server=spawn(process.platform==="win32"?"node.exe":"node",["node_modules/next/dist/bin/next","start","-H","127.0.0.1","-p","19891"],{cwd:path.resolve(import.meta.dirname,"../frontend"),env:{...process.env,API_BASE_URL:upstream},stdio:"ignore"});
const dir=path.resolve(import.meta.dirname,"../.qa/commerce-recovery");await mkdir(dir,{recursive:true});
try{
 let ready=false;
 for(let i=0;i<100;i++){try{if((await fetch(base,{signal:AbortSignal.timeout(1000)})).ok){ready=true;break;}}catch{}await delay(200);}
 assert(ready,"Next server not ready");
 for(const [name,engine,options] of [["iphone-webkit",webkit,devices["iPhone 13"]],["desktop-chromium",chromium,{viewport:{width:1440,height:900}}]]){
   state.consult=[];state.orders=[];
   const browser=await engine.launch({headless:true,...(name==="desktop-chromium"&&!process.env.CI?{channel:"chrome"}:{})});
   try{
     const page=await browser.newPage(options);page.setDefaultTimeout(15000);
     const errors=[];page.on("pageerror",e=>errors.push(e.message));
     await page.route(/^https:\/\//,r=>r.abort());
     const goto=async(p)=>{await page.goto(base+p,{waitUntil:"domcontentloaded"});await page.locator('.premium-header[data-header-ready="true"]').waitFor();};
     const fit=async()=>assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),"Horizontal overflow");
     const fillConsult=async(phone)=>{
       await page.locator('input[name=customer_name]').fill("QA Synthetic");
       await page.locator('input[name=phone]').fill(phone);
       await page.locator('textarea[name=message]').fill("QA request only");
       await page.locator(".store-consent input").check();
     };
     const consultBtn=page.getByRole("button",{name:"Gửi yêu cầu tư vấn",exact:true});
     await goto("/lien-he");await fillConsult(".........");await consultBtn.click();
     await page.getByRole("alert").filter({hasText:"9 đến 15 chữ số"}).waitFor();
     assert.equal(await page.locator('input[name=phone]').getAttribute("aria-invalid"),"true");
     await page.waitForFunction(()=>document.activeElement?.getAttribute("name")==="phone");
     assert.equal(await page.locator('textarea[name=message]').inputValue(),"QA request only");
     await page.locator('input[name=phone]').fill("0900000000");await consultBtn.click();
     await page.getByRole("alert").filter({hasText:"2 phút"}).waitFor();
     await consultBtn.click();
     await page.getByRole("alert").filter({hasText:"Chưa xác nhận"}).waitFor();
     assert.equal(await page.locator('input[name=customer_name]').inputValue(),"QA Synthetic");
     const id=state.consult.at(-1).request_id;
     assert.equal(state.consult.at(-2).request_id,id);
     assert(await page.evaluate(()=>{const s=sessionStorage.getItem("ntt-consultation-attempts-v2");return !!s&&!s.includes("QA Synthetic")&&!s.includes("0900000000")&&!s.includes("QA request only");}));
     await page.reload({waitUntil:"domcontentloaded"});await page.locator('.premium-header[data-header-ready="true"]').waitFor();await fillConsult("0900000000");await consultBtn.click();
     await page.getByRole("heading",{name:"Đã nhận yêu cầu tư vấn"}).waitFor();
     assert.equal(state.consult.at(-1).request_id,id,"Reload should reuse opaque attempt");
     assert.equal(await page.getByText("#123",{exact:true}).count(),1);
     await page.getByRole("button",{name:"Sao chép mã"}).click();
     await page.getByRole("status").filter({hasText:/Đã sao chép|Không thể sao chép/}).waitFor();
     await fit();await page.screenshot({path:path.join(dir,name+"-consultation.png"),animations:"disabled"});
     await goto("/giong-chanh-day-ntt-one");
     await page.waitForFunction(()=>document.querySelector(".store-purchase")?.getAttribute("data-catalog-state")==="ready");
     await page.evaluate(()=>localStorage.setItem("ntt-cart-v1",JSON.stringify([{slug:"giong-chanh-day-ntt-one",quantity:999}])));
     await page.getByRole("button",{name:"Thêm vào giỏ hàng"}).click();
     await page.getByRole("alert").filter({hasText:"999 thùng"}).waitFor();
     assert.equal(await page.evaluate(()=>JSON.parse(localStorage.getItem("ntt-cart-v1"))[0].quantity),999);
     assert.equal(await page.getByText("Đã thêm vào giỏ.",{exact:false}).count(),0);
     await page.evaluate(()=>localStorage.setItem("ntt-cart-v1",JSON.stringify([{slug:"giong-chanh-day-ntt-one",quantity:2}])));
     await goto("/thanh-toan");await page.waitForFunction(()=>document.querySelector(".store-cart-grid")?.getAttribute("data-catalog-state")==="ready");
     await page.locator('input[name=customer_name]').fill("QA Synthetic");
     await page.locator('input[name=phone]').fill("0900000000");
     await page.getByRole("button",{name:"Nhập địa chỉ đầy đủ"}).click();
     await page.locator('input[name=address]').fill("Nhà 10");
     await page.getByRole("button",{name:"Chọn địa chỉ từ danh sách"}).click();
     await page.locator(".order-address select").first().selectOption("64");
     await page.locator(".order-address select").nth(1).selectOption("643");
     await page.locator(".order-address select").nth(2).selectOption("00001");
     assert.equal(await page.locator('input[name=address]').inputValue(),"Nhà 10");
     await page.locator('input[name=address]').fill("Nhà 20");
     await page.locator(".order-address select").first().selectOption("66");
     await page.locator(".order-address select").nth(1).selectOption("660");
     await page.locator(".order-address select").nth(2).selectOption("00002");
     assert.equal(await page.locator('input[name=address]').inputValue(),"Nhà 20","Address lost when region changes");
     await page.getByRole("button",{name:"Gửi yêu cầu đặt hàng"}).click();
     await page.getByRole("heading",{name:"Đã nhận yêu cầu đặt hàng"}).waitFor();
     assert.equal(state.orders.length,1);assert.equal(state.orders[0].address,"Nhà 20, Xã B, Huyện B, Đắk Lắk");
     assert.equal(state.orders[0].items[0].quantity,2);
     assert.equal(await page.getByText("#456",{exact:true}).count(),1);
     assert.equal(await page.evaluate(()=>JSON.parse(localStorage.getItem("ntt-cart-v1")).length),0);
     await fit();await page.screenshot({path:path.join(dir,name+"-order.png"),animations:"disabled"});
     assert.deepEqual(errors,[]);
     console.log(JSON.stringify({name,result:"PASS",consultationAttempts:state.consult.length,orderAttempts:state.orders.length}));
   }finally{await browser.close();}
 }
}finally{server.kill();mock.close();}
