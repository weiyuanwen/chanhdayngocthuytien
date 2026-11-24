"use client";

import { FormEvent, useEffect, useRef, useState } from "react";
import { createPortal } from "react-dom";
import Image from "next/image";
import Link from "next/link";
import { ArrowLeft, ArrowRight, X, Check } from "lucide-react";
import { PremiumHeader, PremiumHero, NurseryJourney, PlantCalculator, CompanyMap } from "@/components/premium-home";
import { ContactFloat } from "@/components/contact-float";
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

type ApiProduct = { name: string; category: string; description: string | null; price: number; compare_price: number | null; image_url: string | null; tag: string | null };

const money = (value: number) => new Intl.NumberFormat("vi-VN").format(value) + " ₫";
const fold = (value: string) => value.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "").replace(/đ/g,"d");

export default function Home() {
  const [visibleProducts, setVisibleProducts] = useState(products);
  const [query, setQuery] = useState("");
  const [compare, setCompare] = useState<string[]>([]);
  const [catalogReady, setCatalogReady] = useState(false);
  const [selected, setSelected] = useState<(typeof products)[number] | null>(null);
  const [sent, setSent] = useState(false);
  const [quantity, setQuantity] = useState("1");
  const [error, setError] = useState("");
  const [busy, setBusy] = useState(false);
  const [activeVideo, setActiveVideo] = useState(0);
  const [videoSliderPaused, setVideoSliderPaused] = useState(false);
  const [videoSliderVisible, setVideoSliderVisible] = useState(false);
  const videoSliderRef = useRef<HTMLDivElement | null>(null);
  const modalCloseRef = useRef<HTMLButtonElement | null>(null);
  const orderTrigger = useRef<HTMLElement | null>(null);

  useEffect(() => {
    const api = process.env.NEXT_PUBLIC_API_URL ?? "http://127.0.0.1:8000";
    fetch(`${api}/api/products`).then((response) => response.ok ? response.json() as Promise<ApiProduct[]> : Promise.reject()).then((rows) => {
      setVisibleProducts(rows.map((row) => { const known=products.find(p=>fold(p.name)===fold(row.name)); const seed=seedMedia.find(p=>p.name===row.name); return { name: row.name, category: row.category, tag: row.tag===seed?.tag ? known?.tag ?? row.tag ?? "Cây giống" : row.tag ?? "Cây giống", price: Number(row.price), old: Number(row.compare_price ?? row.price), image: row.image_url===seed?.url ? known?.image ?? row.image_url ?? "/images/logo-ngoc-thuy-tien.png" : row.image_url ?? "/images/logo-ngoc-thuy-tien.png", note: row.description===seed?.description ? known?.note ?? row.description ?? "Liên hệ để được tư vấn thêm" : row.description ?? "Liên hệ để được tư vấn thêm" }; })); setCatalogReady(true);
    }).catch(() => undefined);
  }, []);

  useEffect(() => {
    const slider = videoSliderRef.current;
    if (!slider) return;
    const observer = new IntersectionObserver(([entry]) => setVideoSliderVisible(entry.isIntersecting), { threshold: 0.25 });
    observer.observe(slider);
    return () => observer.disconnect();
  }, []);

  useEffect(() => {
    const mobile = window.matchMedia("(max-width: 640px)");
    let timer: number | undefined;
    const syncTimer = () => {
      if (timer !== undefined) window.clearInterval(timer);
      if (mobile.matches && videoSliderVisible && !videoSliderPaused && !window.matchMedia("(prefers-reduced-motion: reduce)").matches && document.visibilityState === "visible") {
        timer = window.setInterval(() => setActiveVideo((current) => (current + 1) % gardeningVideos.length), 8000);
      }
    };
    syncTimer();
    mobile.addEventListener("change", syncTimer);
    document.addEventListener("visibilitychange", syncTimer);
    return () => {
      if (timer !== undefined) window.clearInterval(timer);
      mobile.removeEventListener("change", syncTimer);
      document.removeEventListener("visibilitychange", syncTimer);
    };
  }, [activeVideo, videoSliderPaused, videoSliderVisible]);

  useEffect(() => {
    if (!selected) return;
    const previousOverflow = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    modalCloseRef.current?.focus();
    const closeOnEscape = (event: KeyboardEvent) => {
      if (event.key === "Escape" && !modalCloseRef.current?.disabled) setSelected(null);
      if (event.key === "Tab") { const dialog = modalCloseRef.current?.closest("[role=dialog]"); const nodes = Array.from(dialog?.querySelectorAll<HTMLElement>("button:not([disabled]), input:not([disabled]), textarea:not([disabled]), a[href]") ?? []); const first=nodes[0],last=nodes.at(-1); if(event.shiftKey&&document.activeElement===first){event.preventDefault();last?.focus()} else if(!event.shiftKey&&document.activeElement===last){event.preventDefault();first?.focus()} }
    };
    window.addEventListener("keydown", closeOnEscape);
    return () => {
      document.body.style.overflow = previousOverflow;
      window.removeEventListener("keydown", closeOnEscape);
      orderTrigger.current?.focus();
    };
  }, [selected]);

  function openOrder(product: (typeof products)[number]) {
    if (!catalogReady) { window.location.assign("tel:0987358181"); return; }
    orderTrigger.current=document.activeElement instanceof HTMLElement?document.activeElement:null;
    setSelected(product);
    setQuantity("1");
    setSent(false);
    setError("");
  }

  const seedlingProducts = visibleProducts.filter((product) => product.category === "seedlings");
  const shownProducts = seedlingProducts.filter(p=>fold(p.name).includes(fold(query.trim())));

  async function submitOrder(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (!selected || busy) return;
    setBusy(true); setError("");
    const form = new FormData(event.currentTarget);
    const payload = { customer_name: form.get("customer_name"), phone: form.get("phone"), address: form.get("address"), note: form.get("note"), items: [{ product_name: selected.name, quantity: Number(form.get("quantity")), unit_price: selected.price }] };
    try {
      const response = await fetch(`${process.env.NEXT_PUBLIC_API_URL ?? "http://127.0.0.1:8000"}/api/orders`, { method: "POST", headers: { "Content-Type": "application/json", Accept: "application/json" }, body: JSON.stringify(payload) });
      if (!response.ok) throw new Error("Chưa gửi được yêu cầu. Vui lòng thử lại hoặc gọi 0987 35 81 81.");
      setSent(true);
    } catch (e) { setError(e instanceof Error ? e.message : "Có lỗi kết nối. Vui lòng gọi 0987 35 81 81."); }
    finally { setBusy(false); }
  }

  return <div className="premium-home" inert={selected!==null}>
    <PremiumHeader />
    <main>
    <PremiumHero />

    <section className="products section-pad" id="products">
      <div className="container">
        <div className="section-head"><div><div className="section-kicker">KHÁM PHÁ BỘ GIỐNG</div><h2>Mỗi vườn, một lựa chọn.</h2></div><a className="premium-link" href="#calculator">Chưa biết chọn giống?</a></div>
        <p className="section-description">Bốn dòng cây giống, bốn định hướng canh tác. Tìm hiểu sự khác biệt trước khi đặt cây.</p>
        <div className="premium-product-tools"><label><span className="sr-only">Tìm tên giống</span><input type="search" value={query} onChange={e=>setQuery(e.target.value)} placeholder="Tìm tên giống"/></label><button type="button" className="premium-link" onClick={()=>setCompare(compare.length===seedlingProducts.length?[]:seedlingProducts.map(p=>p.name))}>{compare.length===seedlingProducts.length&&compare.length>0?"Bỏ chọn tất cả":"So sánh cả "+seedlingProducts.length+" giống"}</button></div>
        {!catalogReady && <p className="premium-catalog-notice" role="status">Đang hiển thị thông tin tham khảo. Gọi CSKH nếu chưa kết nối được hệ thống đặt hàng.</p>}
        <div className="product-grid">{shownProducts.map(product=><article className="product-card" key={product.name}>
          <div className="product-photo"><Image src={product.image} alt={product.name} fill sizes="(max-width: 1200px) 46vw, 24vw"/></div>
          <div className="product-info"><p className="premium-product-tag">{product.tag}</p><h3>{product.name}</h3><p>{product.note}</p><div className="price-row"><div>{product.old>product.price&&<span className="old-price">{money(product.old)}</span>}<strong>{money(product.price)}</strong><small> / thùng</small></div></div><button type="button" className="buy-button" onClick={()=>openOrder(product)}>{catalogReady?"Đặt mua":"Gọi tư vấn"}</button><label className="premium-compare-check"><input type="checkbox" checked={compare.includes(product.name)} onChange={e=>setCompare(e.target.checked?[...compare,product.name]:compare.filter(n=>n!==product.name))}/> So sánh giống</label></div>
        </article>)}</div>
        {shownProducts.length===0&&<p className="premium-empty">Không tìm thấy giống phù hợp. Hãy thử tên khác.</p>}
        <div id="compare">{compare.length>0&&<section className="premium-comparison"><div className="premium-compare-heading"><h3>So sánh {compare.length} giống đã chọn</h3><button onClick={()=>setCompare([])} className="premium-link">Bỏ chọn</button></div><div className="premium-compare-grid">{seedlingProducts.filter(p=>compare.includes(p.name)).map(p=><div key={p.name}><h4>{p.name}</h4><strong>{money(p.price)} / thùng</strong><p>{p.note}</p><button className="premium-link" onClick={()=>openOrder(p)}>Tư vấn giống này</button></div>)}</div></section>}</div>
        <p className="premium-order-note">CSKH xác nhận quy cách, số lượng và phí vận chuyển trước khi gửi COD. <a href="https://chanhdayngocthuytien.vn/chinh-sach-doi-tra-hang/">Xem chính sách đổi trả.</a></p>
        <div className="catalog-label video-section-label" id="videos"><span>KINH NGHIỆM TRỒNG CHANH DÂY</span><i>04 — VIDEO KỸ THUẬT</i></div>
        <div className="video-grid">
          {gardeningVideos.map((video) => <article className="video-card" key={video.id}>
            <div className="video-frame"><iframe src={`https://www.youtube.com/embed/${video.id}`} title={video.title} loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerPolicy="strict-origin-when-cross-origin" allowFullScreen/></div>
            <h3>{video.title}</h3>
          </article>)}
        </div>
        <div className="video-slider" ref={videoSliderRef}>
          <article className="video-card" key={gardeningVideos[activeVideo].id}>
            <div className="video-frame" onPointerDown={() => setVideoSliderPaused(true)} onFocus={() => setVideoSliderPaused(true)}><iframe src={`https://www.youtube.com/embed/${gardeningVideos[activeVideo].id}`} title={gardeningVideos[activeVideo].title} loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerPolicy="strict-origin-when-cross-origin" allowFullScreen/></div>
            <h3>{gardeningVideos[activeVideo].title}</h3>
          </article>
          <div className="video-slider-nav">
            <button type="button" className="video-slider-arrow" aria-label="Video trước" onClick={() => setActiveVideo((current) => (current + gardeningVideos.length - 1) % gardeningVideos.length )}><ArrowLeft size={20}/></button>
            <button type="button" className="video-slider-arrow" aria-label="Video tiếp theo" onClick={() => setActiveVideo((current) => (current + 1) % gardeningVideos.length )}><ArrowRight size={20}/></button>
          </div>
        </div>
      </div>
    </section>

    <NurseryJourney />
    <PlantCalculator onConsult={()=>{window.location.assign("tel:0987358181")}}/>
    <section className="premium-assurance container"><div><p className="premium-kicker">AN TÂM ĐẦU TƯ</p><h2>Đồng hành cả sau khi xuống giống.</h2></div><div><h3>Hỗ trợ kỹ thuật</h3><p>Trao đổi điều kiện đất, nguồn nước và cách chăm sóc với đội ngũ kỹ thuật.</p><a className="premium-link" href="tel:0966926778">0966 92 6778</a></div><div><h3>Chính sách giao nhận</h3><p>Kiểm tra cây khi nhận và thông báo hư hại trong vòng 24 giờ theo điều kiện công bố.</p><a className="premium-link" href="https://chanhdayngocthuytien.vn/chinh-sach-doi-tra-hang/">Xem điều kiện đổi trả</a></div></section>

    <section className="journal section-pad" id="journal"><div className="container"><div className="section-head"><div><div className="section-kicker">03 / GÓC KIẾN THỨC NHÀ VƯỜN</div><h2>Chia sẻ từ <em>đồng đất.</em></h2></div><a href="https://chanhdayngocthuytien.vn/" className="arrow-link" target="_blank" rel="noreferrer">Xem thêm bài viết</a></div><div className="article-grid">{articles.map((article, i) => <Link href={`/bai-viet/${article.slug}`} className="article-card" key={article.slug}><div className="article-image"><Image src={article.image} alt={article.imageAlt} width={article.imageWidth} height={article.imageHeight} sizes="(max-width: 640px) calc(100vw - 38px), (max-width: 900px) calc(50vw - 48px), 448px"/><span>0{i + 1}</span></div><div className="article-meta"><span>{article.category}</span><span>{article.readingTime}</span></div><h3>{article.title}</h3><p className="article-summary">{article.summary}</p><span className="article-link">Đọc bài viết</span></Link>)}</div><p className="source-note">Nội dung được biên soạn từ các bài hướng dẫn của <a href="https://chanhdayngocthuytien.vn/" target="_blank" rel="noreferrer">Ngọc Thủy Tiên</a>.</p></div></section>

    <section className="contact-band" id="contact"><div className="container contact-inner"><div><div className="section-kicker">CÙNG BẮT ĐẦU MỘT VỤ MÙA TỐT</div><h2>Vườn mình đang cần<br/><em>giống nào nhỉ?</em></h2></div><a href="tel:0987358181" className="contact-call"><span>Gọi đội ngũ Ngọc Thủy Tiên</span><strong>0987 35 81 81</strong></a></div></section>

    </main>
    <footer className="footer">
      <div className="container footer-main">
        <div className="footer-brand">
          <a href="https://chanhdayngocthuytien.vn/" className="brand" target="_blank" rel="noreferrer" aria-label="Giống Chanh Dây Ngọc Thủy Tiên">
            <Image className="footer-logo" src="/images/logo-ngoc-thuy-tien.png" alt="Logo Ngọc Thủy Tiên" width={499} height={500}/>
          </a>
          <p>Ngọc Thủy Tiên chuyên sản xuất và cung cấp cây giống chanh dây khỏe mạnh, đồng đều; đồng hành cùng nhà vườn từ lựa chọn giống đến kỹ thuật canh tác.</p>
          <strong className="footer-company">CÔNG TY TNHH SX &amp; TM NGỌC THỦY TIÊN</strong>
          <span className="footer-tax">MSDN: 5901198058</span>
        </div>

        <div className="footer-group">
          <h4>CÂY GIỐNG CHANH DÂY</h4>
          <a href="https://chanhdayngocthuytien.vn/giong-chanh-day-ntt-one/" target="_blank" rel="noreferrer">Giống Chanh Dây NTT ONE</a>
          <a href="https://chanhdayngocthuytien.vn/giong-chanh-day-ntt-gold/" target="_blank" rel="noreferrer">Giống Chanh Dây NTT GOLD</a>
          <a href="https://chanhdayngocthuytien.vn/giong-chanh-day-dai-nong-1/" target="_blank" rel="noreferrer">Giống Chanh Dây Đài Nông 1</a>
          <a href="https://chanhdayngocthuytien.vn/giong-chanh-day-summit/" target="_blank" rel="noreferrer">Giống Chanh Dây SUMMIT</a>
          <a href="https://chanhdayngocthuytien.vn/cua-hang/" target="_blank" rel="noreferrer">Xem Tất Cả Cây Giống</a>
        </div>

        <div className="footer-group">
          <h4>KIẾN THỨC NHÀ VƯỜN</h4>
          <a href="https://chanhdayngocthuytien.vn/category/kinh-nghiem-trong-chanh-day/" target="_blank" rel="noreferrer">Kỹ Thuật Trồng Chanh Dây</a>
          <a href="https://chanhdayngocthuytien.vn/category/kinh-nghiem-trong-chanh-day/" target="_blank" rel="noreferrer">Chăm Sóc Chanh Dây</a>
          <a href="https://chanhdayngocthuytien.vn/category/kinh-nghiem-trong-chanh-day/" target="_blank" rel="noreferrer">Bệnh Hại Chanh Dây</a>
          <a href="https://chanhdayngocthuytien.vn/category/kinh-nghiem-trong-chanh-day/" target="_blank" rel="noreferrer">Dinh Dưỡng Chanh Dây</a>
          <a href="https://chanhdayngocthuytien.vn/video-ky-thuat/" target="_blank" rel="noreferrer">Video Kỹ Thuật</a>
          <a href="https://chanhdayngocthuytien.vn/lien-he/" target="_blank" rel="noreferrer">Liên Hệ Kỹ Thuật</a>
        </div>

        <div className="footer-group footer-contact-info">
          <h4>LIÊN HỆ NGỌC THỦY TIÊN</h4>
          <div className="footer-contact-item"><strong>ĐỊA CHỈ</strong><span>Thôn Hăngring, Xã Chư Sê, Tỉnh Gia Lai</span></div>
          <div className="footer-contact-item"><strong>CHĂM SÓC KHÁCH HÀNG</strong><a href="tel:0987358181">0987 35 81 81</a></div>
          <div className="footer-contact-item"><strong>HỖ TRỢ KỸ THUẬT</strong><a href="tel:0966926778">0966 92 6778</a></div>
          <div className="footer-contact-item"><strong>EMAIL</strong><a href="mailto:ngocthuytiengialai@gmail.com">ngocthuytiengialai@gmail.com</a></div>
          <div className="footer-socials">
            <a href="https://www.facebook.com/chanhdayngocthuytien/" target="_blank" rel="noreferrer">Facebook</a>
            <a href="https://zalo.me/0987358181" target="_blank" rel="noreferrer">Zalo</a>
            <a href="https://chanhdayngocthuytien.vn/video-ky-thuat/" target="_blank" rel="noreferrer">Video kỹ thuật</a>
          </div>
        </div>

        <CompanyMap src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d11831.798014399657!2d108.07458915860833!3d13.713761926992506!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x316e831b721b9f7b:0x476dd776c7af1e6a!2zQ8O0bmcgdHkgVE5ISCBTWCAmIFRNIE5n4buNYyBUaHXhu7cgVGnDqm4!5e0!3m2!1svi!2s!4v1781403816412!5m2!1svi!2s"/>
      </div>

      <div className="container footer-legal">
        <a href="https://chanhdayngocthuytien.vn/chinh-sach-bao-mat-thong-tin/" target="_blank" rel="noreferrer">Bảo mật</a>
        <a href="https://chanhdayngocthuytien.vn/giao-hang-van-chuyen/" target="_blank" rel="noreferrer">Vận chuyển</a>
        <a href="https://chanhdayngocthuytien.vn/chinh-sach-thanh-toan/" target="_blank" rel="noreferrer">Thanh toán</a>
        <a href="https://chanhdayngocthuytien.vn/chinh-sach-doi-tra-hang/" target="_blank" rel="noreferrer">Đổi trả</a>
        <a href="https://chanhdayngocthuytien.vn/chinh-sach-gia/" target="_blank" rel="noreferrer">Chính sách giá</a>
        <a href="https://chanhdayngocthuytien.vn/lien-he/" target="_blank" rel="noreferrer">Liên hệ</a>
      </div>
      <div className="container footer-bottom"><span>© 2026 <strong>Công Ty TNHH SX &amp; TM Ngọc Thủy Tiên</strong></span><a href="https://chanhdayngocthuytien.vn/" target="_blank" rel="noreferrer">chanhdayngocthuytien.vn</a></div>
    </footer>

    <ContactFloat />
    {selected && typeof document !== "undefined" && createPortal(<div className="modal-backdrop" onClick={() => {if(!busy)setSelected(null)}}><section className="order-modal" role="dialog" aria-modal="true" aria-labelledby="order-title" onClick={(e) => e.stopPropagation()}><button ref={modalCloseRef} type="button" disabled={busy} className="modal-close" onClick={() => setSelected(null)} aria-label="Đóng"><X size={23}/></button>{sent ? <div className="success-state"><span className="success-icon"><Check size={24}/></span><div className="section-kicker">ĐÃ GỬI YÊU CẦU</div><h2 id="order-title">Cảm ơn bạn đã<br/><em>tin tưởng Ngọc Thủy Tiên.</em></h2><p>Đội ngũ chăm sóc khách hàng sẽ liên hệ để xác nhận sản phẩm, số lượng và phí vận chuyển trước khi gửi hàng COD.</p><button type="button" className="button button-primary" onClick={() => setSelected(null)}>Hoàn tất</button></div> : <><div className="section-kicker">ĐẶT HÀNG · THANH TOÁN KHI NHẬN</div><h2 id="order-title">Để lại thông tin,<br/><em>chúng tôi gọi xác nhận.</em></h2><div className="selected-product"><div className="selected-thumb" style={{ backgroundImage: `url("${selected.image}")` }}/><div><small>SẢN PHẨM BẠN CHỌN</small><strong>{selected.name}</strong><span>{money(selected.price)} / thùng</span></div></div><form onSubmit={submitOrder}><label>Họ và tên<input name="customer_name" maxLength={160} required placeholder="Tên của bạn" autoComplete="name"/></label><div className="form-row"><label>Số điện thoại<input name="phone" required type="tel" minLength={9} maxLength={18} placeholder="09xx xxx xxx" autoComplete="tel"/></label><label>Số thùng<input name="quantity" type="number" min="1" max="999" value={quantity} onChange={e=>setQuantity(e.target.value)} required/></label></div><label>Địa chỉ nhận hàng<textarea name="address" maxLength={1000} required placeholder="Thôn/xã, huyện/tỉnh" autoComplete="street-address" rows={2}/></label><label>Ghi chú <span className="optional">(không bắt buộc)</span><textarea name="note" maxLength={2000} placeholder="Thời gian nhận hàng, nhu cầu tư vấn..." rows={2}/></label>{error && <p className="form-error" role="alert">{error}</p>}<div className="premium-order-total"><span>Tạm tính tiền giống</span><strong>{Number(quantity)>=1&&Number(quantity)<=999&&Number.isInteger(Number(quantity))?money(selected.price*Number(quantity)):"—"}</strong></div><p className="cod-note">Chưa phát sinh thanh toán. CSKH sẽ gọi xác nhận đơn và phí ship trước khi gửi COD.</p><button className="button button-primary submit-button" disabled={busy}>{busy ? "Đang gửi yêu cầu…" : "Gửi thông tin đặt mua"}</button></form></>}</section></div>, document.body)}
  </div>;
}
