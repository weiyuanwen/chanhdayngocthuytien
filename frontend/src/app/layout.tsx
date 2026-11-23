import type { Metadata } from "next";
import "./globals.css";

export const metadata: Metadata = {
  title: "Nhà vườn Ngọc Thủy Tiên | Giống chanh dây Gia Lai",
  description: "Cây giống chanh dây khỏe mạnh, tư vấn chọn giống và hỗ trợ kỹ thuật cùng nhà vườn Ngọc Thủy Tiên tại Gia Lai.",
};

export default function RootLayout({ children }: LayoutProps<"/">) {
  return (
    <html lang="vi">
      <body>{children}</body>
    </html>
  );
}
