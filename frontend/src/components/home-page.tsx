"use client";

import { OrderAddress } from "@/components/order-address";
import { FormEvent, memo, startTransition, useEffect, useMemo, useRef, useState } from "react";
import { TechnicalVideos } from "@/components/technical-videos";
import Image from "next/image";
import Link from "next/link";
import { X, Check } from "lucide-react";
import { PremiumHeader, PremiumHero, NurseryJourney, PlantCalculator } from "@/components/premium-home";
import { ContactFloat } from "@/components/contact-float";
import { fetchBlogPage } from "@/data/blog-api";
import type { HomepageContent } from "@/lib/homepage-content";
import { articles } from "@/data/articles";

const products = [
  { name: "Chanh dây NTT One", category: "seedlings", tag: "ĐỊNH HƯỚNG SỨC CÂY", price: 2250000, old: 2700000, image: "/images/nursery/ntt-one.jpg", note: "Dòng cải tiến từ Đài Nông 1; trao đổi thêm về sức cây và bộ rễ." },
  { name: "Chanh dây NTT Gold", category: "seedlings", tag: "DÒNG GIỐNG NTT GOLD", price: 2600000, old: 3000000, image: "/images/nursery/ntt-gold.jpg", note: "Tìm hiểu đặc tính dịch quả vàng và định hướng canh tác." },
  { name: "Chanh dây Đài Nông 1", category: "seedlings", tag: "DÒNG GIỐNG ĐÀI LOAN", price: 2000000, old: 2300000, image: "/images/nursery/dai-nong.jpg", note: "Dòng giống Đài Loan; cần đối chiếu điều kiện vùng trồng." },
  { name: "Chanh dây SUMMIT", category: "seedlings", tag: "TƯ VẤN CHỌN GIỐNG", price: 2200000, old: 2400000, image: "/images/nursery/summit.jpg", note: "Trao đổi với kỹ thuật viên để chọn giống theo khí hậu vườn." },
];

// Only substitute the original catalog's small thumbnails. Admin changes remain authoritative.
const seedMedia = [
  {
    "name": "Chanh dây NTT One",
    "url": "https://chanhdayngocthuytien.vn/wp-content/uploads/2026/06/giong-chanh-day-NTT-ONE-300x300.jpg",
    "description": "Giống chanh dây NTT One từ nhà vườn Ngọc Thủy Tiên.",
    "tag": "Được nhà vườn tin chọn"
  },
  {
    "name": "Chanh dây NTT Gold",
    "url": "https://chanhdayngocthuytien.vn/wp-content/uploads/2026/06/cay-giong-chanh-day-ntt-gold-ngoc-thuy-tien-300x300.jpg",
    "description": "Giống chanh dây NTT Gold.",
    "tag": "Giống vàng"
  },
  {
    "name": "Chanh dây Đài Nông 1",
    "url": "https://chanhdayngocthuytien.vn/wp-content/uploads/2026/06/cay-giong-chanh-day-dai-nong-1-ngoc-thuy-tien-300x300.jpg",
    "description": "Giống chanh dây Đài Nông 1.",
    "tag": "Sinh trưởng khỏe"
  },
  {
    "name": "Chanh dây SUMMIT",
    "url": "https://chanhdayngocthuytien.vn/wp-content/uploads/2026/06/cay-giong-chanh-day-summit-ngoc-thuy-tien-300x300.jpg",
    "description": "Giống chanh dây SUMMIT.",
    "tag": "Chất lượng cao"
  }
];

const gardeningVideos = [
  { id: "iKYG2vasDdE", title: "Vườn chanh dây sai trĩu quả nhờ áp dụng 3 bước làm hoa đỉnh cao của các chuyên gia Đài Loan" },
  { id: "fkDlVBM36lQ", title: "Bí quyết trồng chanh dây đạt năng suất cao: Đất, nước và khí hậu quyết định 90%!" },
  { id: "emDGl8COKws", title: "5 lưu ý quan trọng giúp chanh dây vượt qua mùa mưa không bị vàng lá" },
  { id: "7qzlY5lnhho", title: "90% người mới trồng chanh dây đều mắc sai lầm này" },
] as const;

type ApiProduct = { slug: string; image_alt?: string | null; name: string; category: string; description: string | null; price: number; compare_price: number | null; image_url: string | null; tag: string | null };

const formatMoney = new Intl.NumberFormat("vi-VN");
const money = (value: number) => formatMoney.format(value) + " ₫";
const StableHero = memo(PremiumHero);
const StableJourney = memo(NurseryJourney);
const StableVideos = memo(TechnicalVideos);
const StableContact = memo(ContactFloat);
const StableCalculator = memo(PlantCalculator);
// Contained portrait/square photos occupy less horizontal space in a 4:3 frame.
const productImageSizes = (image: string) => {
  const mobile = image === "/images/nursery/ntt-gold.jpg" ? "calc((100vw - 38px) * 0.5625)" : image === "/images/nursery/ntt-one.jpg" ? "calc((100vw - 38px) * 0.75)" : "calc(100vw - 38px)";
  return "(max-width: 520px) " + mobile + ", (max-width: 1200px) 46vw, 24vw";
};
const fold = (value: string) => value.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "").replace(/đ/g,"d");

export default function Home() {
  const [content, setContent] = useState<HomepageContent>();
  useEffect(() => {
    const controller = new AbortController();
    fetch("/api/homepage", { signal: controller.signal })
      .then((response) => response.ok ? response.json() : null)
      .then((result) => { if (result) setContent(result); })
      .catch(() => {});
    return () => controller.abort();
  }, []);

  const [visibleArticles, setVisibleArticles] = useState(articles.slice(0, 6));
  useEffect(() => {
    let active = true;
    fetchBlogPage("", 1, 6).then(({ articles: posts }) => { if (active) setVisibleArticles(posts); }).catch(() => {});
    return () => { active = false; };
  }, []);

  const [visibleProducts, setVisibleProducts] = useState<(typeof products[number] & { slug?: string; imageAlt?: string })[]>(products);
  const [query, setQuery] = useState("");
  const [compare, setCompare] = useState<string[]>([]);
  const [selected, setSelected] = useState<(typeof products)[number] | null>(null);
  const [orderOpen, setOrderOpen] = useState(false);
  const [orderSession, setOrderSession] = useState(0);
  const dialogRef = useRef<HTMLDialogElement>(null);
  const busyRef = useRef(false);
  const backdropDown = useRef(false);
  const [sent, setSent] = useState(false);
  const [quantity, setQuantity] = useState("1");
  const [error, setError] = useState("");
  const [busy, setBusy] = useState(false);
  const modalCloseRef = useRef<HTMLButtonElement | null>(null);
  const orderTrigger = useRef<HTMLElement | null>(null);

  useEffect(() => {
    const controller=new AbortController();
    const timeout=setTimeout(()=>controller.abort(),10000);
    let disposed=false;
    fetch("/api/products?per_page=12",{signal:controller.signal}).then((response) => response.ok ? response.json() as Promise<{ data: ApiProduct[] }> : Promise.reject()).then(({ data: rows }) => {
      if(disposed)return;
      const nextProducts=rows.map((row) => { const known=products.find(p=>fold(p.name)===fold(row.name)); const seed=seedMedia.find(p=>p.name===row.name); return { slug: row.slug, imageAlt: row.image_alt ?? undefined, name: row.name, category: row.category, tag: row.tag===seed?.tag ? known?.tag ?? row.tag ?? "Cây giống" : row.tag ?? "Cây giống", price: Number(row.price), old: Number(row.compare_price ?? row.price), image: row.image_url===seed?.url ? known?.image ?? row.image_url ?? "/images/logo-ngoc-thuy-tien.png" : row.image_url ?? "/images/logo-ngoc-thuy-tien.png", note: row.description===seed?.description ? known?.note ?? row.description ?? "Liên hệ để được tư vấn thêm" : row.description ?? "Liên hệ để được tư vấn thêm" }; });
      startTransition(()=>{
        setVisibleProducts(current=>JSON.stringify(current)===JSON.stringify(nextProducts)?current:nextProducts);
      });
    }).catch(() => undefined).finally(()=>clearTimeout(timeout));
    return()=>{disposed=true;clearTimeout(timeout);controller.abort();};
  }, []);

  useEffect(() => {
    const dialog=dialogRef.current;
    if(!dialog)return;
    if(orderOpen) {
      if(!dialog.open)dialog.showModal();
      modalCloseRef.current?.focus({preventScroll:true});
      const syncViewport=()=>{
        const v=window.visualViewport;
        dialog.style.setProperty("--dialog-height",(v?.height??window.innerHeight)+"px");
        dialog.style.setProperty("--dialog-top",(v?.offsetTop??0)+"px");
      };
      syncViewport();
      window.visualViewport?.addEventListener("resize",syncViewport);
      window.visualViewport?.addEventListener("scroll",syncViewport);
      window.addEventListener("resize",syncViewport);
      return()=>{window.visualViewport?.removeEventListener("resize",syncViewport);window.visualViewport?.removeEventListener("scroll",syncViewport);window.removeEventListener("resize",syncViewport);};
    }
    if(dialog.open) {
      dialog.close();
      const trigger=orderTrigger.current;
      requestAnimationFrame(()=>{if(!dialog.open&&trigger?.isConnected)trigger.focus({preventScroll:true});});
    }
  }, [orderOpen]);

  useEffect(()=>{
    if(sent&&orderOpen)dialogRef.current?.querySelector<HTMLElement>("#order-title")?.focus({preventScroll:true});
  },[sent,orderOpen]);

  function closeOrder() {
    if(!busyRef.current)setOrderOpen(false);
  }

  function openOrder(product: (typeof products)[number], trigger: HTMLElement) {
    orderTrigger.current=trigger;
    setSelected(product);
    setOrderSession(n=>n+1);
    setOrderOpen(true);
    setQuantity("1");
    setSent(false);
    setError("");
  }

  const seedlingProducts = useMemo(()=>visibleProducts.filter(product=>product.category==="seedlings"),[visibleProducts]);
  const shownProducts = seedlingProducts.filter(p=>fold(p.name).includes(fold(query.trim())));

  async function submitOrder(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (!selected || busyRef.current) return;
    const form = new FormData(event.currentTarget);
    if (!String(form.get("address") ?? "").trim()) {
      setError("Bạn vui lòng nhập địa chỉ nhận hàng.");
      return;
    }
    busyRef.current=true;
    setBusy(true); setError("");
    const payload = { customer_name: form.get("customer_name"), phone: form.get("phone"), address: String(form.get("address") ?? "").trim(),
      address_only: form.get("address_only") === "1",
      province_code: form.get("province_code") || null, district_code: form.get("district_code") || null,
      ward_code: form.get("ward_code") || null, items: [{ product_name: selected.name, quantity: Number(form.get("quantity")), unit_price: selected.price }] };
    try {
      const response = await fetch(`/api/orders`, { method: "POST", headers: { "Content-Type": "application/json", Accept: "application/json" }, body: JSON.stringify(payload) });
      if (!response.ok) throw new Error("Chưa gửi được yêu cầu. Vui lòng thử lại hoặc gọi 0987 35 81 81.");
      setSent(true);
    } catch (e) { setError(e instanceof Error ? e.message : "Có lỗi kết nối. Vui lòng gọi 0987 35 81 81."); }
    finally { busyRef.current=false; setBusy(false); }
  }

  return <div className="premium-home">
    <PremiumHeader onCatalogNavigate={href=>{setQuery("");if(href==="#compare")setCompare(seedlingProducts.map(p=>p.name));}}/>
    <main>
    <StableHero content={content} />

    <section className="products section-pad" id="products">
      <div className="container">
        <div className="section-head"><div><div className="section-kicker">KHÁM PHÁ BỘ GIỐNG</div><h2>Mỗi vườn, một lựa chọn.</h2></div><a className="premium-link" href="#calculator">Chưa biết chọn giống?</a></div>
        <p className="section-description">Bốn dòng cây giống, bốn định hướng canh tác. Tìm hiểu sự khác biệt trước khi đặt cây.</p>
        <div className="premium-product-tools"><label><span className="sr-only">Tìm tên giống</span><input type="search" value={query} onChange={e=>setQuery(e.target.value)} placeholder="Tìm tên giống"/></label><button type="button" className="premium-link" onClick={()=>setCompare(compare.length===seedlingProducts.length?[]:seedlingProducts.map(p=>p.name))}>{compare.length===seedlingProducts.length&&compare.length>0?"Bỏ chọn tất cả":"So sánh cả "+seedlingProducts.length+" giống"}</button></div>
        <div className="product-grid">{shownProducts.map(product=><article className="product-card" id={"product-"+fold(product.name).replace(/^chanh day /,"").replace(/[^a-z0-9]+/g,"-")} key={product.name}>
          <div className="product-photo"><Image unoptimized={!product.image.startsWith("/") && !product.image.startsWith("https://chanhdayngocthuytien.vn/wp-content/uploads/")} src={product.image} alt={product.imageAlt ?? product.name} fill quality={65} sizes={productImageSizes(product.image)}/>{product.old > product.price && <span className="product-sale-tag">GIẢM GIÁ</span>}</div>
          <div className="product-info"><p className="premium-product-tag">{product.tag}</p><h3>{product.slug ? <Link href={`/san-pham/${product.slug}`}>{product.name}</Link> : product.name}</h3><p>{product.note}</p><div className="price-row"><div>{product.old>product.price&&<span className="old-price">{money(product.old)}</span>}<strong>{money(product.price)}</strong><small> / thùng</small></div></div><button type="button" className="buy-button" onClick={e=>openOrder(product,e.currentTarget)}>Đặt hàng</button><label className="premium-compare-check"><input type="checkbox" checked={compare.includes(product.name)} onChange={e=>setCompare(e.target.checked?[...compare,product.name]:compare.filter(n=>n!==product.name))}/> So sánh giống</label></div>
        </article>)}</div>
        {shownProducts.length===0&&<p className="premium-empty" role="status">Không tìm thấy giống phù hợp. Hãy thử tên khác.</p>}
        <div id="compare">{compare.length>0&&<section className="premium-comparison"><div className="premium-compare-heading"><h3>So sánh {compare.length} giống đã chọn</h3><button onClick={()=>setCompare([])} className="premium-link">Bỏ chọn</button></div><div className="premium-compare-grid">{seedlingProducts.filter(p=>compare.includes(p.name)).map(p=><div key={p.name}><h4>{p.name}</h4><strong>{money(p.price)} / thùng</strong><p>{p.note}</p><button className="premium-link" onClick={e=>openOrder(p,e.currentTarget)}>Tư vấn giống này</button></div>)}</div></section>}</div>
        <p className="premium-order-note">CSKH xác nhận quy cách, số lượng và phí vận chuyển trước khi gửi COD. <a href="/trang/chinh-sach-doi-tra-hang">Xem chính sách đổi trả.</a></p>
        {(content?.videos ?? gardeningVideos).length > 0 && <section id="videos"><StableVideos videos={(content?.videos ?? gardeningVideos).slice(0, 6)}/><Link className="premium-link technical-view-all" href="/video-ky-thuat">Xem tất cả video kỹ thuật</Link></section>}
      </div>
    </section>

    <StableJourney content={content} />
    <StableCalculator key={`${content?.row_spacing ?? 3}:${content?.plant_spacing ?? 3}`} content={content} onConsult={() => window.location.assign(`tel:${content?.contact_phone ?? "0987358181"}`)}/>
    <section className="premium-assurance container"><div><p className="premium-kicker">AN TÂM ĐẦU TƯ</p><h2>{content?.support_title ?? "Đồng hành cả sau khi xuống giống."}</h2></div><div><h3>Hỗ trợ kỹ thuật</h3><p>{content?.support_description ?? "Trao đổi điều kiện đất, nguồn nước và cách chăm sóc với đội ngũ kỹ thuật."}</p><a className="premium-link" href={`tel:${content?.technical_phone ?? "0966926778"}`}>{content?.technical_phone ?? "0966 92 6778"}</a></div><div><h3>Chính sách giao nhận</h3><p>{content?.shipping_description ?? "Kiểm tra cây khi nhận và thông báo hư hại trong vòng 24 giờ theo điều kiện công bố."}</p><a className="premium-link" href="/trang/chinh-sach-doi-tra-hang">Xem điều kiện đổi trả</a></div></section>

    <section className="journal section-pad" id="journal"><div className="container"><div className="section-head"><div><div className="section-kicker">03 / GÓC KIẾN THỨC NHÀ VƯỜN</div><h2>Chia sẻ từ <em>đồng đất.</em></h2></div><Link href="/bai-viet" className="arrow-link">Xem tất cả bài viết</Link></div><div className="article-grid">{visibleArticles.map((article, i) => <Link href={`/bai-viet/${article.slug}`} className="article-card" key={article.slug}><div className="article-image"><Image unoptimized={!article.image.startsWith("/")} src={article.image} alt={article.imageAlt} width={article.imageWidth} height={article.imageHeight} sizes="(max-width: 640px) calc(100vw - 38px), (max-width: 900px) calc(50vw - 48px), 448px"/><span>0{i + 1}</span></div><div className="article-meta"><span>{article.category}</span><span>{article.readingTime}</span></div><h3>{article.title}</h3><p className="article-summary">{article.summary}</p><span className="article-link">Đọc bài viết</span></Link>)}</div></div></section>

    <section className="contact-band" id="contact"><div className="container contact-inner"><div><div className="section-kicker">CÙNG BẮT ĐẦU MỘT VỤ MÙA TỐT</div><h2>{content?.contact_title ?? "Vườn mình đang cần"}<br/><em>{content?.contact_subtitle ?? "giống nào nhỉ?"}</em></h2></div><a href={`tel:${content?.contact_phone ?? "0987358181"}`} className="contact-call"><span>Gọi đội ngũ Ngọc Thủy Tiên</span><strong>{content?.contact_phone && content.contact_phone !== "0987358181" ? content.contact_phone : "0987 35 81 81"}</strong></a></div></section>

    </main>


    <StableContact content={content} />
    <dialog ref={dialogRef} className="order-modal premium-order-dialog" aria-labelledby="order-title" onCancel={e=>{e.preventDefault();closeOrder();}} onPointerDown={e=>{backdropDown.current=e.target===e.currentTarget;}} onClick={e=>{if(backdropDown.current&&e.target===e.currentTarget)closeOrder();backdropDown.current=false;}}><div className="premium-dialog-content" key={orderSession}>{selected&&<><button ref={modalCloseRef} type="button" disabled={busy} className="modal-close" onClick={closeOrder} aria-label="Đóng"><X size={23}/></button>{sent ? <div className="success-state"><span className="success-icon"><Check size={24}/></span><div className="section-kicker">ĐÃ GỬI YÊU CẦU</div><h2 id="order-title" tabIndex={-1}>Cảm ơn bạn đã<br/><em>tin tưởng Ngọc Thủy Tiên.</em></h2><p>Đội ngũ chăm sóc khách hàng sẽ liên hệ để xác nhận sản phẩm, số lượng và phí vận chuyển trước khi gửi hàng COD.</p><button type="button" className="button button-primary" onClick={closeOrder}>Hoàn tất</button></div> : <><div className="section-kicker">CHÚNG TÔI SẼ GỌI XÁC NHẬN</div><h2 id="order-title" className="order-form-title">Nhập thông tin đặt hàng</h2><div className="selected-product"><div className="selected-thumb" style={{ backgroundImage: `url("${selected.image}")` }}/><div><small>SẢN PHẨM BẠN CHỌN</small><strong>{selected.name}</strong><span>{money(selected.price)} / thùng</span></div></div><form onSubmit={submitOrder}><label>Họ và tên<input name="customer_name" maxLength={160} required placeholder="Tên của bạn" autoComplete="name"/></label><div className="form-row"><label>Số điện thoại (bắt buộc)<input name="phone" required type="tel" minLength={9} maxLength={18} placeholder="09xx xxx xxx" autoComplete="tel"/></label><label>Số thùng<input name="quantity" inputMode="numeric" type="number" min="1" max="999" value={quantity} onChange={e=>setQuantity(e.target.value)} required/></label></div><OrderAddress/>{error && <p className="form-error" role="alert">{error}</p>}<div className="premium-order-total"><span>Tạm tính tiền giống</span><strong>{Number(quantity)>=1&&Number(quantity)<=999&&Number.isInteger(Number(quantity))?money(selected.price*Number(quantity)):"—"}</strong></div><button className="button button-primary submit-button" disabled={busy} aria-busy={busy}>{busy ? "Đang gửi yêu cầu…" : "Gửi yêu cầu"}</button></form></>}</>}</div></dialog>
  </div>;
}
