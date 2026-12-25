import Link from "next/link";
import { description, products, type RecordItem } from "@/data/storefront";
import { responsiveProductEditorial } from "@/data/product-editorial";
import { productPath } from "@/data/seedling-navigation";
import { siteUrl } from "@/lib/site-seo";
import { Breadcrumb, StorefrontShell } from "@/components/storefront-shell";
import { ProductGallery } from "@/components/product-gallery";
import { ProductPurchase } from "@/components/commerce-cart";
import { ProductOrderLauncher } from "@/components/product-order-launcher";
import { JsonLd } from "@/components/json-ld";

const cardProducts=products.map(p=>({slug:p.slug,title:p.title,image:p.image,price:p.price||0,regularPrice:p.regularPrice||0}));
const money = new Intl.NumberFormat("vi-VN");
const short = (value: string) => value.length <= 210 ? value : value.slice(0, 210).replace(/\s+\S*$/, "") + "…";

export const publishedProductCopy: Record<string, { description: string }> = {
  "giong-chanh-day-ntt-one": {
    description: "Tìm hiểu NTT ONE, dòng giống cải tiến từ Đài Nông 1. Xem ảnh cây, quy cách 102 cây mỗi thùng và cách gửi yêu cầu đặt giống.",
  },
  "giong-chanh-day-ntt-gold": {
    description: "Xem đặc điểm cây NTT GOLD, hình ảnh trái vỏ cứng và dịch vàng sánh, cùng quy cách đóng thùng và thông tin đặt cây giống.",
  },
  "giong-chanh-day-dai-nong-1": {
    description: "Tìm hiểu Đài Nông 1, giống chanh dây quả tím, ruột vàng dùng cho thị trường trái tươi và chế biến. Xem hình ảnh cây và quy cách thùng.",
  },
  "giong-chanh-day-summit": {
    description: "Xem đặc điểm giống SUMMIT với trái to, vỏ cứng và ruột vàng sánh. Tìm hiểu hình ảnh cây giống, quy cách và cách đặt theo thùng.",
  },
};

export function PublishedProductDetail({ product, showCart = true }: { product: RecordItem; showCart?: boolean }) {
  const { slug } = product;
  return <StorefrontShell><JsonLd data={{
   "@context": "https://schema.org",
   "@type": "Product",
   name: product.title,
   url: siteUrl(productPath(slug)),
   description: description(product),
   ...(product.sku ? { sku: product.sku } : {}),
   ...(product.image ? { image: siteUrl(product.image) } : {}),
   ...(["giong-chanh-day-ntt-one", "giong-chanh-day-ntt-gold"].includes(slug)
     ? { brand: { "@type": "Brand", name: "Ngọc Thủy Tiên" } }
     : {}),
   ...(product.price && product.price > 0
     ? { offers: { "@type": "Offer", url: siteUrl(productPath(slug)), price: product.price, priceCurrency: "VND" } }
     : {}),
 }}/><div className="store-wrap"><Breadcrumb section="Cây giống" href="/cua-hang" title={product.title}/><div className="store-product-detail"><header className="store-product-heading"><p className="store-kicker">CÂY GIỐNG · {product.sku}</p><h1>{product.title}</h1></header>{product.gallery.length > 0 && <ProductGallery images={product.gallery} title={product.title}/>}<div className="store-product-buy">{showCart ? <ProductPurchase product={cardProducts.find(p=>p.slug===slug)!}/> : <>
  <p className="seedling-price">{product.price && product.price > 0
    ? <><strong>{money.format(product.price)} ₫</strong> / thùng</>
    : "Liên hệ để biết giá"}</p>
  <ProductOrderLauncher product={{slug,name:product.title,image:product.image,price:product.price||0}}/>
</>}{product.summary && <p className="store-product-short">{short(product.summary)}{" "}
  {product.summary.length > 210 && <a className="premium-link" href="#thong-tin-chi-tiet">Xem thêm</a>}
</p>}</div></div><section className="store-editorial store-product-editorial" id="thong-tin-chi-tiet"><h2>Hiểu rõ giống trước khi xuống cây</h2><p className="store-product-overview">{product.summary}</p><div className="store-prose" dangerouslySetInnerHTML={{__html:responsiveProductEditorial(product.html)}}/></section><section className="store-related"><h2>Khám phá các giống khác</h2>{products.filter(p=>p.slug!==slug).map(p=><Link prefetch={false} key={p.slug} href={productPath(p.slug)}>{p.title}</Link>)}</section></div></StorefrontShell>;
}
