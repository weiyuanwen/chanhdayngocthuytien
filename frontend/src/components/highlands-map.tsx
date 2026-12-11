import Image from "next/image";
import styles from "./highlands-map.module.css";

export function HighlandsMap() {
  return (
    <section id="tay-nguyen" className={styles.section} aria-labelledby="tay-nguyen-title">
      <header className={styles.intro}>
        <h2 id="tay-nguyen-title">Phân phối cây giống tại Tây Nguyên</h2>
        <p>Từ vườn ươm tại Gia Lai, Ngọc Thủy Tiên đưa cây giống chanh dây đến nhà vườn Kon Tum, Đắk Lắk, Đắk Nông và Lâm Đồng.</p>
      </header>
      <picture className={styles.map}>
        <source media="(max-width: 600px)" srcSet="/images/maps/tay-nguyen.svg#regional-view" />
        <Image
          src="/images/maps/tay-nguyen.svg"
          alt="Trụ sở chính tại Gia Lai phân phối đến Kon Tum, Đắk Lắk, Đắk Nông và Lâm Đồng"
          width={620}
          height={365}
          unoptimized
        />
      </picture>
    </section>
  );
}
