import { PageLoaderMark } from "@/components/page-loader";
import type { CSSProperties, ReactNode } from "react";

export type SkeletonVariant =
  | "home" | "article" | "listing" | "product" | "cart" | "checkout" | "content";

const pulse=(className:string,style?:CSSProperties)=>
  <span aria-hidden="true" className={"page-skeleton-shape "+className} style={style}/>;

function SkeletonHeader({title=true}:{title?:boolean}) {
  return <div aria-hidden="true" className="page-skeleton-header">
    <div className="page-skeleton-header-brand">
      {pulse("page-skeleton-circle")}
      <div>{pulse("page-skeleton-line page-skeleton-brand-name")}{pulse("page-skeleton-line page-skeleton-brand-tagline")}</div>
    </div>
    <div className="page-skeleton-header-actions">
      {title&&pulse("page-skeleton-line page-skeleton-nav-placeholder")}
      {pulse("page-skeleton-circle page-skeleton-action")}
      {pulse("page-skeleton-circle page-skeleton-action")}
      {pulse("page-skeleton-circle page-skeleton-action")}
    </div>
  </div>;
}

function SkeletonBreadcrumb() {
  return <div className="page-skeleton-breadcrumb" aria-hidden="true">
    {pulse("page-skeleton-line page-skeleton-crumb-short")}
    {pulse("page-skeleton-line page-skeleton-crumb-long")}
  </div>;
}
function SkeletonTitle({compact=false}:{compact?:boolean}) {
  return <div aria-hidden="true" className="page-skeleton-heading">
    {pulse("page-skeleton-line page-skeleton-kicker")}
    {pulse("page-skeleton-line page-skeleton-title"+(compact?" is-compact":""))}
    {pulse("page-skeleton-line page-skeleton-subtitle")}
    {pulse("page-skeleton-line page-skeleton-subtitle is-narrow")}
  </div>;
}
function SkeletonCards({count=3,kind="article"}:{count?:number;kind?:"article"|"product"}) {
  return <div className={"page-skeleton-cards is-"+kind} aria-hidden="true">
    {Array.from({length:count},(_,index)=><div key={index} className="page-skeleton-card">
      {pulse("page-skeleton-photo")}
      <div className="page-skeleton-card-copy">
        {pulse("page-skeleton-line page-skeleton-kicker")}
        {pulse("page-skeleton-line page-skeleton-card-title")}
        {pulse("page-skeleton-line page-skeleton-card-description")}
        {pulse("page-skeleton-line page-skeleton-card-description is-short")}
      </div>
    </div>)}
  </div>;
}
function SkeletonArticle() {
  return <>
    <SkeletonTitle/>
    {pulse("page-skeleton-photo page-skeleton-cover")}
    <div className="page-skeleton-reading" aria-hidden="true">
      {Array.from({length:7},(_,index)=>pulse("page-skeleton-line page-skeleton-paragraph"+(index===6?" is-narrow":""),{animationDelay:index*45+"ms"}))}
    </div>
  </>;
}
function SkeletonListing(){
  return <>
    <SkeletonTitle/>
    <div className="page-skeleton-filters" aria-hidden="true">
      {Array.from({length:4},(_,index)=>pulse("page-skeleton-pill", {animationDelay:index*55+"ms"}))}
    </div>
    <SkeletonCards count={3}/>
  </>;
}
function SkeletonProduct(){
  return <>
    <SkeletonTitle compact/>
    <div className="page-skeleton-product" aria-hidden="true">
      <div>
        {pulse("page-skeleton-photo page-skeleton-product-photo")}
        <div className="page-skeleton-thumbnails">{Array.from({length:4},(_,index)=>pulse("page-skeleton-photo", {animationDelay:index*55+"ms"}))}</div>
      </div>
      <div className="page-skeleton-purchase">
        {pulse("page-skeleton-line page-skeleton-title is-compact")}
        {pulse("page-skeleton-line page-skeleton-subtitle")}
        {pulse("page-skeleton-line page-skeleton-price")}
        {pulse("page-skeleton-line page-skeleton-subtitle")}
        {pulse("page-skeleton-pill page-skeleton-button")}
        {pulse("page-skeleton-pill page-skeleton-button")}
      </div>
    </div>
  </>;
}
function SkeletonCheckout({checkout}:{checkout:boolean}){
  return <>
    <SkeletonTitle compact/>
    <div className="page-skeleton-cart" aria-hidden="true">
      <div className="page-skeleton-cart-lines">
        {Array.from({length:checkout?3:2},(_,index)=><div className="page-skeleton-cart-row" key={index}>
          {pulse("page-skeleton-photo")}
          <div>{pulse("page-skeleton-line page-skeleton-card-title")}{pulse("page-skeleton-line page-skeleton-subtitle")}{pulse("page-skeleton-line page-skeleton-crumb-short")}</div>
        </div>)}
      </div>
      <div className="page-skeleton-cart-summary">
        {pulse("page-skeleton-line page-skeleton-card-title")}
        {pulse("page-skeleton-line page-skeleton-subtitle")}
        {pulse("page-skeleton-line page-skeleton-subtitle")}
        {pulse("page-skeleton-line page-skeleton-price")}
        {pulse("page-skeleton-pill page-skeleton-button")}
      </div>
    </div>
  </>;
}
function SkeletonHome(){
  return <div className="page-skeleton-home">
    <div className="page-skeleton-home-hero" aria-hidden="true">
      <div className="page-skeleton-home-copy">
        {pulse("page-skeleton-line page-skeleton-kicker")}
        {pulse("page-skeleton-line page-skeleton-title")}
        {pulse("page-skeleton-line page-skeleton-title is-short")}
        {pulse("page-skeleton-line page-skeleton-subtitle")}
        {pulse("page-skeleton-line page-skeleton-subtitle is-narrow")}
        {pulse("page-skeleton-pill page-skeleton-button")}
      </div>
      {pulse("page-skeleton-photo page-skeleton-home-photo")}
    </div>
    <div className="page-skeleton-home-products">
      <SkeletonTitle compact/>
      <SkeletonCards kind="product" count={4}/>
    </div>
  </div>;
}

export function PageSkeleton({variant="content",embedded=false,headerless=false}:{variant?:SkeletonVariant;embedded?:boolean;headerless?:boolean}) {
  const ContentLandmark = embedded ? "div" : "main";
  const content:ReactNode=variant==="home"?<SkeletonHome/>:variant==="article"?<SkeletonArticle/>:variant==="listing"?<SkeletonListing/>:variant==="product"?<SkeletonProduct/>:(variant==="cart"||variant==="checkout")?<SkeletonCheckout checkout={variant==="checkout"}/>:<><SkeletonTitle/><div className="page-skeleton-reading" aria-hidden="true">{Array.from({length:6},(_,index)=>pulse("page-skeleton-line page-skeleton-paragraph"+(index===5?" is-narrow":""),{animationDelay:index*45+"ms"}))}</div></>;
  return <div className={"page-skeleton-root"+(embedded?" is-embedded":"")} data-page-skeleton={variant} aria-busy="true" aria-label="Đang tải nội dung">
    <span className="sr-only" role="status">Đang tải nội dung, vui lòng đợi…</span>
    {!embedded&&!headerless&&<SkeletonHeader/>}
    {!embedded && <div className="page-skeleton-loader"><PageLoaderMark /></div>}
    <ContentLandmark className="page-skeleton-main" id={embedded?undefined:"skeleton-content"}>
      {variant!=="home"&&!embedded&&<SkeletonBreadcrumb/>}
      {content}
    </ContentLandmark>
  </div>;
}
