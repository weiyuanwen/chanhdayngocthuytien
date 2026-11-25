import Link from "next/link";
import Image from "next/image";
import { CompanyMap } from "./premium-home";
export function SiteFooter(){return <footer className="footer">
      <div className="container footer-main">
        <div className="footer-brand">
          <Link prefetch={false} href="/" className="brand" aria-label="Giống Chanh Dây Ngọc Thủy Tiên">
            <Image className="footer-logo" src="/images/logo-ngoc-thuy-tien.png" alt="Logo Ngọc Thủy Tiên" width={499} height={500}/>
          </Link>
          <p>Ngọc Thủy Tiên chuyên sản xuất và cung cấp cây giống chanh dây khỏe mạnh, đồng đều; đồng hành cùng nhà vườn từ lựa chọn giống đến kỹ thuật canh tác.</p>
          <strong className="footer-company">CÔNG TY TNHH SX &amp; TM NGỌC THỦY TIÊN</strong>
          <span className="footer-tax">MSDN: 5901198058</span>
        </div>

        <div className="footer-group">
          <h3>CÂY GIỐNG CHANH DÂY</h3>
          <Link prefetch={false} href="/giong-chanh-day-ntt-one">Giống Chanh Dây NTT ONE</Link>
          <Link prefetch={false} href="/giong-chanh-day-ntt-gold">Giống Chanh Dây NTT GOLD</Link>
          <Link prefetch={false} href="/giong-chanh-day-dai-nong-1">Giống Chanh Dây Đài Nông 1</Link>
          <Link prefetch={false} href="/giong-chanh-day-summit">Giống Chanh Dây SUMMIT</Link>
          <Link prefetch={false} href="/cua-hang">Xem Tất Cả Cây Giống</Link>
          <Link prefetch={false} href="/khu-vuc">Khu vực cung ứng</Link>
          <Link prefetch={false} href="/gio-hang">Giỏ hàng</Link>
        </div>

        <div className="footer-group">
          <h3>KIẾN THỨC NHÀ VƯỜN</h3>
          <Link prefetch={false} href="/category/kinh-nghiem-trong-chanh-day">Kỹ Thuật Trồng Chanh Dây</Link>
          <Link prefetch={false} href="/category/kinh-nghiem-trong-chanh-day?tim=chăm sóc">Chăm Sóc Chanh Dây</Link>
          <Link prefetch={false} href="/category/kinh-nghiem-trong-chanh-day?tim=bệnh">Bệnh Hại Chanh Dây</Link>
          <Link prefetch={false} href="/category/kinh-nghiem-trong-chanh-day?tim=dinh dưỡng">Dinh Dưỡng Chanh Dây</Link>
          <Link prefetch={false} href="/video-ky-thuat">Video Kỹ Thuật</Link>
          <Link prefetch={false} href="/lien-he">Liên Hệ Kỹ Thuật</Link>
        </div>

        <div className="footer-group footer-contact-info">
          <h3>LIÊN HỆ NGỌC THỦY TIÊN</h3>
          <div className="footer-contact-item"><strong>ĐỊA CHỈ</strong><span>Thôn Hăngring, Xã Chư Sê, Tỉnh Gia Lai</span></div>
          <div className="footer-contact-item"><strong>CHĂM SÓC KHÁCH HÀNG</strong><a href="tel:0987358181">0987 35 81 81</a></div>
          <div className="footer-contact-item"><strong>HỖ TRỢ KỸ THUẬT</strong><a href="tel:0966926778">0966 92 6778</a></div>
          <div className="footer-contact-item"><strong>EMAIL</strong><a href="mailto:ngocthuytiengialai@gmail.com">ngocthuytiengialai@gmail.com</a></div>
          <div className="footer-socials">
            <a href="https://www.facebook.com/chanhdayngocthuytien/" target="_blank" rel="noreferrer">Facebook</a>
            <a href="https://zalo.me/0987358181" target="_blank" rel="noreferrer">Zalo</a>
            <Link prefetch={false} href="/video-ky-thuat">Video kỹ thuật</Link>
          </div>
        </div>

        <CompanyMap src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d11831.798014399657!2d108.07458915860833!3d13.713761926992506!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x316e831b721b9f7b:0x476dd776c7af1e6a!2zQ8O0bmcgdHkgVE5ISCBTWCAmIFRNIE5n4buNYyBUaHXhu7cgVGnDqm4!5e0!3m2!1svi!2s!4v1781403816412!5m2!1svi!2s"/>
      </div>

      <div className="container footer-legal"><Link prefetch={false} href="/gioi-thieu">Giới thiệu</Link><Link prefetch={false} href="/tai-khoan">Hỗ trợ đơn hàng</Link><Link prefetch={false} href="/kien-thuc">Tất cả bài viết</Link><Link prefetch={false} href="/chinh-sach-bao-hanh-va-doi-tra-cay-giong">Bảo hành cây giống</Link><Link prefetch={false} href="/thoa-thuan-nguoi-dung">Thỏa thuận</Link><Link prefetch={false} href="/giai-quyet-phan-anh-yeu-cau-khieu-nai">Khiếu nại</Link>
        <Link prefetch={false} href="/chinh-sach-bao-mat-thong-tin">Bảo mật</Link>
        <Link prefetch={false} href="/giao-hang-van-chuyen">Vận chuyển</Link>
        <Link prefetch={false} href="/chinh-sach-thanh-toan">Thanh toán</Link>
        <Link prefetch={false} href="/chinh-sach-doi-tra-hang">Đổi trả</Link>
        <Link prefetch={false} href="/chinh-sach-gia">Chính sách giá</Link>
        <Link prefetch={false} href="/lien-he">Liên hệ</Link>
      </div>
      <div className="container footer-bottom"><span>© 2026 <strong>Công Ty TNHH SX &amp; TM Ngọc Thủy Tiên</strong></span><Link prefetch={false} href="/">chanhdayngocthuytien.com</Link></div>
    </footer>;}
