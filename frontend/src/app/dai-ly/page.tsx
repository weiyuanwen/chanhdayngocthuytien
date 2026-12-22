import Link from "next/link";
import { StorefrontShell, Breadcrumb } from "@/components/storefront-shell";
import { pageMetadata } from "@/lib/site-seo";

export const metadata = pageMetadata({
  path: "/dai-ly",
  title: "Thông tin đại lý cây giống chanh dây",
  description: "Tìm hiểu cách trao đổi nhu cầu hợp tác đại lý cây giống với Ngọc Thủy Tiên và liên hệ bộ phận chăm sóc khách hàng.",
});

export default function DealerInformationPage() {
  return <StorefrontShell><div className="store-wrap">
    <Breadcrumb title="Thông tin đại lý"/>
    <header className="store-intro">
      <h1>Thông tin đại lý cây giống chanh dây</h1>
      <p>Dành cho điểm bán và nhà vườn muốn trao đổi nhu cầu phân phối cây giống Ngọc Thủy Tiên.</p>
    </header>
    <article className="store-editorial"><div className="store-prose">
      <h2>Chuẩn bị thông tin khi liên hệ</h2>
      <p>Để nhà vườn có thể tư vấn phù hợp, bạn có thể cung cấp tên điểm bán, khu vực hoạt động, số lượng cây dự kiến và thời gian cần nhận cây.</p>
      <h2>Trao đổi giống và giao nhận</h2>
      <p>Xem thông tin từng giống trước khi trao đổi về quy cách, số lượng và lịch giao dự kiến. Bộ phận chăm sóc khách hàng sẽ xác nhận các điều kiện cụ thể khi liên hệ.</p>
      <p><Link href="/cua-hang">Xem cây giống chanh dây</Link></p>
      <h2>Liên hệ hợp tác</h2>
      <p>Gọi <a href="tel:0987358181">0987 35 81 81</a> hoặc <Link href="/lien-he">gửi yêu cầu tư vấn</Link> cho nhà vườn.</p>
    </div></article>
  </div></StorefrontShell>;
}
