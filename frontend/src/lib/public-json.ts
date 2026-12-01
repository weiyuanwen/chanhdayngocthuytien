// Normalize synchronous and asynchronous browser network failures into one
// rejected promise. Only same-origin GET endpoints are accepted.
export async function getPublicJson(path:string,timeout=8000,signal?:AbortSignal):Promise<unknown>{
  if(!path.startsWith("/api/"))throw Error("Invalid API path");
  const controller=new AbortController();
  const abort=()=>controller.abort();
  if(signal?.aborted)abort();
  signal?.addEventListener("abort",abort,{once:true});
  const timer=setTimeout(abort,timeout);
  try{
    const response=await fetch(path,{headers:{Accept:"application/json"},signal:controller.signal});
    if(!response.ok)throw Error("Public API unavailable");
    return await response.json();
  }finally{clearTimeout(timer);signal?.removeEventListener("abort",abort);}
}
