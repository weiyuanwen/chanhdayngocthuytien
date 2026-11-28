import { Breadcrumb } from "@/components/breadcrumb";
import type { Metadata } from "next";
import { PremiumHeader } from "@/components/premium-home";
import { VideoLibrary } from "@/components/video-library";

export const metadata: Metadata = {
  title: "Video kỹ thuật trồng chanh dây | Ngọc Thủy Tiên",
  description: "Video hướng dẫn cho người mới và kỹ thuật trồng chanh dây năng suất cao từ nhà vườn Ngọc Thủy Tiên.",
  alternates: { canonical: "/video-ky-thuat" },
};

export default function VideoPage() {
  return <div className="premium-home">
    <PremiumHeader home={false} />
    <main id="article-content" className="container video-library" tabIndex={-1}>
      <Breadcrumb current="Video kỹ thuật trồng chanh dây" />
      <header className="video-library-intro">
        <p className="premium-kicker">Kiến thức nhà vườn</p>
        <h1>Video kỹ thuật trồng chanh dây</h1>
        <p>Chọn chủ đề phù hợp với vườn của bạn, từ các bước bắt đầu đến kỹ thuật chăm sóc để nâng năng suất.</p>
      </header>
      <VideoLibrary />
    </main>
  </div>;
}
