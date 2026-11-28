import type { Metadata } from "next";
import { Breadcrumb } from "@/components/breadcrumb";
import { PremiumHeader } from "@/components/premium-home";
import { ContactForm } from "./contact-form";
import "../dang-ky-dai-ly/dealer.css";
import "./contact-form.css";

export const metadata: Metadata = {
  title: "Liên hệ | Ngọc Thủy Tiên",
  description: "Gửi câu hỏi về cây giống, giao hàng, đại lý hoặc kỹ thuật trồng chanh dây cho Ngọc Thủy Tiên.",
  alternates: { canonical: "/lien-he" },
};

export default function ContactPage() {
  return <div className="premium-home">
    <PremiumHeader home={false} />
    <main id="article-content" className="dealer-page contact-page" tabIndex={-1}>
      <div className="contact-wrap">
        <Breadcrumb current="Liên hệ" />
        <div className="contact-layout">
          <header className="contact-intro">
            <h1>Liên hệ nhà vườn</h1>
            <p>Gửi thông tin để được tư vấn chọn giống và số lượng phù hợp với vườn của bạn.</p>
            <address>
              <a className="contact-hotline" href="tel:0987358181">0987 35 81 81</a>
              <a href="mailto:ngocthuytiengialai@gmail.com">ngocthuytiengialai@gmail.com</a>
              <span>Thôn Hăngring, xã Chư Sê, tỉnh Gia Lai</span>
            </address>
          </header>
          <ContactForm />
        </div>
      </div>
    </main>
  </div>;
}
