import type { Metadata, Viewport } from "next";
import "./globals.css";
import "./premium.css";
import "./motion.css";
import { Be_Vietnam_Pro } from "next/font/google";

const beVietnamPro = Be_Vietnam_Pro({ subsets: ["latin", "vietnamese"], weight: ["300", "400", "500", "600", "700"], display: "swap", variable: "--font-be-vietnam-pro" });

export const viewport: Viewport = { width: "device-width", initialScale: 1, viewportFit: "cover", themeColor: "#f8f7f1" };

export const metadata: Metadata = {
  metadataBase: new URL(process.env.NEXT_PUBLIC_SITE_URL ?? "https://chanhdayngocthuytien.vercel.app"),
  title: "Nhà vườn Ngọc Thủy Tiên | Giống chanh dây Gia Lai",
  description: "Cây giống chanh dây khỏe mạnh, tư vấn chọn giống và hỗ trợ kỹ thuật cùng nhà vườn Ngọc Thủy Tiên tại Gia Lai.",
  openGraph: {
    type: "website",
    locale: "vi_VN",
    siteName: "Ngọc Thủy Tiên",
    title: "Nhà vườn Ngọc Thủy Tiên | Giống chanh dây Gia Lai",
    description: "Cây giống chanh dây khỏe mạnh, tư vấn chọn giống và hỗ trợ kỹ thuật cùng nhà vườn Ngọc Thủy Tiên tại Gia Lai.",
    images: [{
      url: "/images/social/og-home.jpg",
      width: 1200,
      height: 630,
      type: "image/jpeg",
      alt: "Vườn ươm cây giống chanh dây Ngọc Thủy Tiên",
    }],
  },
  twitter: {
    card: "summary_large_image",
    title: "Nhà vườn Ngọc Thủy Tiên | Giống chanh dây Gia Lai",
    description: "Cây giống chanh dây khỏe mạnh, tư vấn chọn giống và hỗ trợ kỹ thuật cùng nhà vườn Ngọc Thủy Tiên tại Gia Lai.",
    images: [{ url: "/images/social/og-home.jpg", alt: "Vườn ươm cây giống chanh dây Ngọc Thủy Tiên" }],
  },
};

export default function RootLayout({ children }: { children: React.ReactNode }) {
  return (
    <html lang="vi" className={beVietnamPro.variable}>
      <body>{children}</body>
    </html>
  );
}
