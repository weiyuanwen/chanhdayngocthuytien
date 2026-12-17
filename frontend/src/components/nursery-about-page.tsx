import Image from "next/image";
import Link from "next/link";
import { Breadcrumb } from "@/components/breadcrumb";
import { PremiumHeader } from "@/components/premium-header";
import { ContactFloat } from "@/components/contact-float";
import styles from "./about-page.module.css";

export function NurseryAboutPage() {
  return <div className="premium-home">
    <PremiumHeader home={false} />
    <main className={styles.page} id="noi-dung-bai-viet" tabIndex={-1}>
      <div className={styles.container}>
        <Breadcrumb current="Giới thiệu nhà vườn" />
        <article>
          <header className={styles.hero}>
            <div className={styles.intro}>
              <h1>Nhà vườn <span>Ngọc Thủy Tiên</span></h1>
              <p>Chúng tôi là nhà vườn sản xuất và cung cấp cây giống chanh dây tại Chư Sê, Gia Lai, đồng hành cùng bà con trong việc lựa chọn cây cho mùa vụ.</p>
              <div className={styles.actions}>
                <Link href="/giong-chanh-day-ngoc-thuy-tien">Xem danh mục cây giống</Link>
                <Link href="/lien-he">Liên hệ nhà vườn</Link>
              </div>
            </div>
            <Image className={styles.photo} src="/images/nursery/support.jpg" alt="Chăm sóc cây giống chanh dây tại vườn ươm" width={800} height={800} sizes="(max-width: 760px) 100vw, 56vw" preload />
          </header>
          <section className={styles.story}>
            <h2>Về công ty</h2>
            <p>Công ty TNHH SX &amp; TM Ngọc Thủy Tiên chuyên sản xuất và phân phối cây giống chanh dây cho nhà vườn. Từ vườn ươm tại Gia Lai, chúng tôi hỗ trợ bà con tìm hiểu giống và trao đổi nhu cầu trồng trước khi đặt cây.</p>
            <dl className={styles.facts}>
              <div><dt>Địa chỉ vườn ươm</dt><dd>Thôn Hăngring, xã Chư Sê, tỉnh Gia Lai</dd></div>
              <div><dt>Mã số doanh nghiệp</dt><dd>5901198058</dd></div>
              <div><dt>Chăm sóc khách hàng</dt><dd><a href="tel:0987358181">0987 35 81 81</a></dd></div>
            </dl>
            <h2>Hỗ trợ nhà vườn</h2>
            <p>Bà con có thể trao đổi với bộ phận chăm sóc khách hàng về nhu cầu cây giống, số lượng và việc giao nhận. Xem <Link href="/lien-he">thông tin liên hệ</Link> để chọn kênh hỗ trợ phù hợp.</p>
          </section>
        </article>
      </div>
    </main>
    <ContactFloat />
  </div>;
}
