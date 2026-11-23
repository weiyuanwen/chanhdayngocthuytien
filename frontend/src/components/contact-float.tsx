import { MessageCircle, Phone } from "lucide-react";

function TikTokIcon() {
  return <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16.6 5.82A4.3 4.3 0 0 1 14.04 3h-2.78v12.15a2.34 2.34 0 1 1-2.02-2.32V10a5.17 5.17 0 1 0 4.8 5.15V9a7.05 7.05 0 0 0 4.12 1.32V7.56a4.35 4.35 0 0 1-1.56-.36z" /></svg>;
}

export function ContactFloat() {
  return <aside className="contact-float" aria-label="Liên hệ nhanh">
    <a className="float-social tiktok" href="https://www.tiktok.com/@mr_ngocchanhday" target="_blank" rel="noopener noreferrer" aria-label="TikTok"><span><TikTokIcon /></span><b>TikTok</b></a>
    <a className="float-social messenger" href="https://m.me/chanhdayngocthuytien" target="_blank" rel="noopener noreferrer" aria-label="Messenger"><span><MessageCircle fill="currentColor" strokeWidth={1.5} /></span><b>Messenger</b></a>
    <a className="float-social zalo" href="https://zalo.me/0987358181" target="_blank" rel="noopener noreferrer" aria-label="Chat Zalo"><span>Zalo</span><b>Chat Zalo</b></a>
    <a className="float-phone" href="tel:0987358181" aria-label="Gọi 0987 35 81 81"><span><Phone fill="currentColor" /></span><strong>0987 35 81 81</strong></a>
  </aside>;
}
