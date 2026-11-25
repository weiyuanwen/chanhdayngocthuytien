export type GardenPlan={area:string;unit:string;row:string;plant:string;reserve:string};
export function estimateGarden(plan:GardenPlan){
  const {area,unit,row,plant,reserve}=plan;
  const a=Number(area),r=Number(row),p=Number(plant),extra=Number(reserve);
  if(!["ha","m2"].includes(unit)||![a,r,p].every(n=>Number.isFinite(n)&&n>0)||r<.1||p<.1||![0,5,10,15].includes(extra))return null;
  const squareMeters=a*(unit==="ha"?10000:1);
  const base=Math.floor(squareMeters/(r*p));
  const total=Math.ceil(base*(1+extra/100));
  if(!Number.isSafeInteger(total)||total<=0||squareMeters>1e9)return null;
  return {base,reserve:total-base,total};
}
export function gardenPlanHref(plan:GardenPlan){
  return "/lien-he?"+new URLSearchParams({plan:"1",...plan}).toString()+"#form-lien-he";
}
export function gardenPlanMessage(search:string){
  const q=new URLSearchParams(search);
  if(q.get("plan")!=="1")return "";
  const plan={area:q.get("area")||"",unit:q.get("unit")||"",row:q.get("row")||"",plant:q.get("plant")||"",reserve:q.get("reserve")||""};
  const estimate=estimateGarden(plan);
  if(!estimate)return "";
  const fmt=(n:number)=>n.toLocaleString("vi-VN");
  return "Tôi muốn tư vấn chọn giống cho vườn "+fmt(Number(plan.area))+" "+(plan.unit==="ha"?"ha":"m²")+
    ", khoảng cách hàng "+fmt(Number(plan.row))+" m, cây "+fmt(Number(plan.plant))+" m. Dự phòng "+Number(plan.reserve)+
    "%; ước tính "+fmt(estimate.total)+" cây (chưa trừ lối đi). Xin tư vấn giống phù hợp và báo giá.";
}
