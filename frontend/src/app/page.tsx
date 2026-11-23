"use client";

import { FormEvent, useEffect, useState } from "react";
import Image from "next/image";
import Link from "next/link";
import { Handshake, Leaf, Sprout } from "lucide-react";
import { HeroCarousel } from "@/components/hero-carousel";
import { ContactFloat } from "@/components/contact-float";
import { articles } from "@/data/articles";

const products = [
  { name: "Chanh dây NTT One", category: "seedlings", tag: "ĐƯỢC NHÀ VƯỜN TIN CHỌN", price: 2250000, old: 2700000, image: "https://chanhdayngocthuytien.vn/wp-content/uploads/2026/06/giong-chanh-day-NTT-ONE-300x300.jpg", note: "Giống chanh dây NTT ONE · tư vấn tại vườn" },
  { name: "Chanh dây NTT Gold", category: "seedlings", tag: "DÒNG GIỐNG CAO CẤP", price: 2600000, old: 3000000, image: "https://chanhdayngocthuytien.vn/wp-content/uploads/2026/06/cay-giong-chanh-day-ntt-gold-ngoc-thuy-tien-300x300.jpg", note: "Dịch vàng sánh · hương thơm đậm" },
  { name: "Chanh dây Đài Nông 1", category: "seedlings", tag: "GIỐNG PHỔ BIẾN", price: 2000000, old: 2300000, image: "https://chanhdayngocthuytien.vn/wp-content/uploads/2026/06/cay-giong-chanh-day-dai-nong-1-ngoc-thuy-tien-300x300.jpg", note: "Được cung cấp tại nhà vườn Ngọc Thủy Tiên" },
  { name: "Chanh dây SUMMIT", category: "seedlings", tag: "TƯ VẤN CHỌN GIỐNG", price: 2200000, old: 2400000, image: "https://chanhdayngocthuytien.vn/wp-content/uploads/2026/06/cay-giong-chanh-day-summit-ngoc-thuy-tien-300x300.jpg", note: "Liên hệ để chọn giống theo điều kiện vườn" },
];

type ApiProduct = { name: string; category: string; description: string | null; price: number; compare_price: number | null; image_url: string | null; tag: string | null };

const money = (value: number) => new Intl.NumberFormat("vi-VN").format(value) + "₫";

export default function Home() {
  const [visibleProducts, setVisibleProducts] = useState(products);
  const [selected, setSelected] = useState<(typeof products)[number] | null>(null);
  const [sent, setSent] = useState(false);
  const [error, setError] = useState("");
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    const api = process.env.NEXT_PUBLIC_API_URL ?? "http://127.0.0.1:8000";
    fetch(`${api}/api/products`).then((response) => response.ok ? response.json() as Promise<ApiProduct[]> : Promise.reject()).then((rows) => {
      if (rows.length) setVisibleProducts(rows.map((row) => ({ name: row.name, category: row.category, tag: row.tag ?? "SẢN PHẨM NHÀ VƯỜN", price: row.price, old: row.compare_price ?? row.price, image: row.image_url ?? products[0].image, note: row.description ?? "Liên hệ để được tư vấn thêm" })));
    }).catch(() => undefined);
  }, []);

  const seedlingProducts = visibleProducts.filter((product) => product.category === "seedlings");
  const supplyProducts = visibleProducts.filter((product) => product.category === "fertilizer" || product.category === "supplies");

  async function submitOrder(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    if (!selected) return;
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

  return <main>
    <div className="topbar"><div className="container topbar-inner"><span>Ươm mầm vườn khỏe · Đồng hành cùng nhà nông</span><div><a href="mailto:ngocthuytiengialai@gmail.com">✉ ngocthuytiengialai@gmail.com</a><a href="tel:0987358181">☎ 0987 35 81 81</a></div></div></div>
    <header className="header"><div className="container nav"><a href="#home" className="brand"><Image className="brand-logo" src="/images/logo-ngoc-thuy-tien.png" alt="Ngọc Thủy Tiên" width={96} height={96}/><span><strong>NGỌC THỦY TIÊN</strong><small>GIỐNG CHANH DÂY GIA LAI</small></span></a><nav><a href="#home">Trang chủ</a><a href="#about">Về chúng tôi</a><a href="#products">Sản phẩm</a><a href="#journal">Kiến thức nhà vườn</a><a href="#contact">Liên hệ</a></nav><a className="nav-cta" href="#products">Khám phá giống</a><button className="mobile-menu" onClick={() => document.querySelector("nav")?.classList.toggle("nav-open")} aria-label="Mở menu">☰</button></div></header>

    <HeroCarousel />

    <section className="intro section-pad" id="about"><div className="container intro-grid"><div className="section-kicker">01 / CÂU CHUYỆN NHÀ VƯỜN</div><div className="intro-content"><h2>Không chỉ trao cây giống.<br/><em>Cùng bạn vun vườn.</em></h2><div className="intro-bottom"><p>Công ty TNHH SX &amp; TM Ngọc Thủy Tiên chuyên sản xuất và cung cấp cây giống chanh dây tại Gia Lai. Chúng tôi tin một mùa vụ tốt bắt đầu từ giống cây khỏe và sự chăm sóc đúng lúc.</p><a className="arrow-link" href="#contact">Tìm hiểu về chúng tôi</a></div></div></div><div className="container value-row"><div><span className="value-icon"><Sprout size={21}/></span><div><strong>Giống khỏe mạnh</strong><p>Cây giống được chăm sóc kỹ, sẵn sàng cho hành trình mới.</p></div></div><div><span className="value-icon"><Handshake size={21}/></span><div><strong>Tư vấn tận tâm</strong><p>Lắng nghe điều kiện vườn để cùng bạn chọn hướng đi phù hợp.</p></div></div><div><span className="value-icon"><Leaf size={21}/></span><div><strong>Đồng hành kỹ thuật</strong><p>Chia sẻ kiến thức canh tác thực tế cùng nhà vườn.</p></div></div></div></section>

    <section className="products section-pad" id="products">
      <div className="container">
        <div className="section-head">
          <div><div className="section-kicker">02 / DANH MỤC NHÀ VƯỜN</div><h2>Sẵn sàng cho một <em>khởi đầu tốt.</em></h2></div>
          <a className="arrow-link" href="tel:0987358181">Chưa biết chọn? Gọi tư vấn</a>
        </div>
        <p className="section-description">Giá cây giống là giá tham khảo trên website Ngọc Thủy Tiên. CSKH sẽ xác nhận quy cách, số lượng và phí vận chuyển trước khi gửi hàng.</p>
        <div className="catalog-label"><span>CÂY GIỐNG CHANH DÂY</span><i>01 — {String(seedlingProducts.length).padStart(2, "0")}</i></div>
        <div className="product-grid">{seedlingProducts.map((product, index) => <article className="product-card" key={product.name}>
          <div className="product-photo" style={{ backgroundImage: `url("${product.image}")` }}><span className="product-index">{String(index + 1).padStart(2, "0")} / {String(seedlingProducts.length).padStart(2, "0")}</span><span className="product-badge">{product.tag}</span><button className="quick-buy" aria-label={`Đặt mua ${product.name}`} onClick={() => { setSelected(product); setSent(false); setError(""); }}>+</button></div>
          <div className="product-info"><div className="product-meta"><span>CÂY GIỐNG CHANH DÂY</span><span>✳</span></div><h3>{product.name}</h3><p>{product.note}</p><div className="price-row"><div><span className="old-price">{money(product.old)}</span><strong>{money(product.price)}</strong></div><button className="buy-button" onClick={() => { setSelected(product); setSent(false); setError(""); }}>Đặt mua</button></div></div>
        </article>)}</div>
        <div className="catalog-label supply-label"><span>PHÂN BÓN &amp; VẬT TƯ NHÀ VƯỜN</span><i>02 — HỎI CSKH</i></div>
        {supplyProducts.length > 0 ? <div className="product-grid">{supplyProducts.map((product, index) => <article className="product-card" key={product.name}>
          <div className="product-photo" style={{ backgroundImage: `url("${product.image}")` }}><span className="product-index">{String(index + 1).padStart(2, "0")}</span><span className="product-badge">{product.tag}</span><button className="quick-buy" aria-label={`Đặt mua ${product.name}`} onClick={() => { setSelected(product); setSent(false); setError(""); }}>+</button></div>
          <div className="product-info"><div className="product-meta"><span>{product.category === "fertilizer" ? "PHÂN BÓN" : "VẬT TƯ"}</span><span>✳</span></div><h3>{product.name}</h3><p>{product.note}</p><div className="price-row"><div><span className="old-price">{money(product.old)}</span><strong>{money(product.price)}</strong></div><button className="buy-button" onClick={() => { setSelected(product); setSent(false); setError(""); }}>Đặt mua</button></div></div>
        </article>)}</div> : <div className="supply-categories"><article><span>✳</span><div><small>DINH DƯỠNG CHO VƯỜN</small><h3>Phân bón</h3><p>Hỏi CSKH về danh mục, giá và tư vấn theo giai đoạn cây.</p><a href="tel:0987358181">Gọi hỏi sản phẩm</a></div></article><article><span>⌁</span><div><small>CHUẨN BỊ CANH TÁC</small><h3>Vật tư nhà vườn</h3><p>Liên hệ để xác nhận mặt hàng, quy cách và tình trạng cung ứng.</p><a href="tel:0987358181">Gọi hỏi sản phẩm</a></div></article></div>}
      </div>
    </section>

    <section className="field-note"><div className="container field-grid"><div className="field-photo"><span className="photo-note">TỪ VƯỜN ƯƠM GIA LAI</span></div><div className="field-copy"><div className="section-kicker">VỮNG TỪ GỐC RỄ</div><h2>Vườn khỏe bắt đầu bằng những điều <em>đúng đắn.</em></h2><p>Điều kiện đất, nguồn nước và cách chăm sóc ở mỗi vườn đều khác nhau. Đội ngũ Ngọc Thủy Tiên sẵn sàng lắng nghe để cùng bạn chuẩn bị cho một khởi đầu phù hợp.</p><a className="button button-light" href="tel:0987358181">Trò chuyện với kỹ thuật viên</a><div className="field-quote">“Chăm cây từ gốc, vững vàng mùa vụ.”</div></div></div></section>

    <section className="journal section-pad" id="journal"><div className="container"><div className="section-head"><div><div className="section-kicker">03 / GÓC KIẾN THỨC NHÀ VƯỜN</div><h2>Chia sẻ từ <em>đồng đất.</em></h2></div><a href="https://chanhdayngocthuytien.vn/" className="arrow-link" target="_blank" rel="noreferrer">Xem thêm bài viết</a></div><div className="article-grid">{articles.map((article, i) => <Link href={`/bai-viet/${article.slug}`} className="article-card" key={article.slug}><div className="article-image"><Image src={article.image} alt={article.imageAlt} width={article.imageWidth} height={article.imageHeight} sizes="(max-width: 640px) calc(100vw - 38px), (max-width: 900px) calc(50vw - 48px), 448px"/><span>0{i + 1}</span></div><div className="article-meta"><span>{article.category}</span><span>{article.readingTime}</span></div><h3>{article.title}</h3><p className="article-summary">{article.summary}</p><span className="article-link">Đọc bài viết</span></Link>)}</div><p className="source-note">Nội dung được biên soạn từ các bài hướng dẫn của <a href="https://chanhdayngocthuytien.vn/" target="_blank" rel="noreferrer">Ngọc Thủy Tiên</a>.</p></div></section>

    <section className="contact-band" id="contact"><div className="container contact-inner"><div><div className="section-kicker">CÙNG BẮT ĐẦU MỘT VỤ MÙA TỐT</div><h2>Vườn mình đang cần<br/><em>giống nào nhỉ?</em></h2></div><a href="tel:0987358181" className="contact-call"><span>Gọi đội ngũ Ngọc Thủy Tiên</span><strong>0987 35 81 81</strong></a></div></section>

    <footer className="footer"><div className="container footer-main"><div className="footer-brand"><a href="#home" className="brand"><Image className="brand-logo" src="/images/logo-ngoc-thuy-tien.png" alt="Ngọc Thủy Tiên" width={96} height={96}/><span><strong>NGỌC THỦY TIÊN</strong><small>GIỐNG CHANH DÂY GIA LAI</small></span></a><p>Cùng nhà vườn vun trồng những mùa vụ khỏe mạnh và bền vững.</p></div><div><h4>KHÁM PHÁ</h4><a href="#about">Về chúng tôi</a><a href="#products">Các giống chanh dây</a><a href="#journal">Kiến thức nhà vườn</a></div><div><h4>KẾT NỐI</h4><a href="tel:0987358181">CSKH: 0987 35 81 81</a><a href="tel:0966926778">Kỹ thuật: 0966 92 6778</a><a href="mailto:ngocthuytiengialai@gmail.com">ngocthuytiengialai@gmail.com</a></div><div><h4>NHÀ VƯỜN</h4><p>Thôn Hăngring, Xã Chư Sê<br/>Tỉnh Gia Lai, Việt Nam</p><span>MST: 5901198058</span></div></div><div className="container footer-bottom"><span>© 2026 Công ty TNHH SX &amp; TM Ngọc Thủy Tiên</span><span>Ảnh và nội dung tham khảo: chanhdayngocthuytien.vn</span></div></footer>

    <ContactFloat />
    {selected && <div className="modal-backdrop" onClick={() => setSelected(null)}><section className="order-modal" role="dialog" aria-modal="true" aria-labelledby="order-title" onClick={(e) => e.stopPropagation()}><button className="modal-close" onClick={() => setSelected(null)} aria-label="Đóng">×</button>{sent ? <div className="success-state"><span className="success-icon">✓</span><div className="section-kicker">ĐÃ GỬI YÊU CẦU</div><h2>Cảm ơn bạn đã<br/><em>tin tưởng Ngọc Thủy Tiên.</em></h2><p>Đội ngũ chăm sóc khách hàng sẽ liên hệ để xác nhận sản phẩm, số lượng và phí vận chuyển trước khi gửi hàng COD.</p><button className="button button-primary" onClick={() => setSelected(null)}>Hoàn tất</button></div> : <><div className="section-kicker">ĐẶT HÀNG · THANH TOÁN KHI NHẬN</div><h2 id="order-title">Để lại thông tin,<br/><em>chúng tôi gọi xác nhận.</em></h2><div className="selected-product"><div className="selected-thumb" style={{ backgroundImage: `url("${selected.image}")` }}/><div><small>SẢN PHẨM BẠN CHỌN</small><strong>{selected.name}</strong><span>Giá tham khảo: {money(selected.price)}</span></div></div><form onSubmit={submitOrder}><label>Họ và tên<input name="customer_name" required placeholder="Tên của bạn" autoComplete="name"/></label><div className="form-row"><label>Số điện thoại<input name="phone" required type="tel" pattern="[0-9+(). -]{9,18}" placeholder="09xx xxx xxx" autoComplete="tel"/></label><label>Số lượng<input name="quantity" type="number" min="1" max="999" defaultValue="1" required/></label></div><label>Địa chỉ nhận hàng<textarea name="address" required placeholder="Thôn/xã, huyện/tỉnh" autoComplete="street-address" rows={2}/></label><label>Ghi chú <span className="optional">(không bắt buộc)</span><textarea name="note" placeholder="Thời gian nhận hàng, nhu cầu tư vấn..." rows={2}/></label>{error && <p className="form-error" role="alert">{error}</p>}<p className="cod-note">Chưa phát sinh thanh toán. CSKH sẽ gọi xác nhận đơn và phí ship trước khi gửi COD.</p><button className="button button-primary submit-button" disabled={busy}>{busy ? "Đang gửi yêu cầu…" : "Gửi thông tin đặt mua"}</button></form></>}</section></div>}
  </main>;
}
