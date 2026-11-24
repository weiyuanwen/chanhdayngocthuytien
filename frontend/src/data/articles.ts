export type ArticleSection = {
  title: string;
  paragraphs?: string[];
  bullets?: string[];
};

export type JournalArticle = {
  slug: string;
  title: string;
  category: string;
  summary: string;
  image: string;
  shareImage: string;
  imageWidth: number;
  imageHeight: number;
  imageAlt: string;
  sourceUrl: string;
  readingTime: string;
  sections: ArticleSection[];
};

export const articles: JournalArticle[] = [
  {
    slug: "cach-trong-chanh-day-dung-ky-thuat",
    title: "Cách trồng chanh dây đúng kỹ thuật cho người mới bắt đầu",
    category: "BẮT ĐẦU VỤ MỚI",
    summary: "Chuẩn bị đất, chọn cây giống và xuống giống đúng cách giúp cây chanh dây bén rễ thuận lợi, sẵn sàng cho giai đoạn chăm sóc đầu tiên.",
    image: "/images/articles/cach-trong-chanh-day.webp",
    shareImage: "/images/social/og-cach-trong-chanh-day.jpg",
    imageWidth: 1536,
    imageHeight: 1024,
    imageAlt: "Infographic hướng dẫn chuẩn bị đất, chọn cây giống, trồng và chăm sóc chanh dây 30 ngày đầu",
    sourceUrl: "https://chanhdayngocthuytien.vn/cach-trong-chanh-day-dung-ky-thuat/",
    readingTime: "6 phút đọc",
    sections: [
      {
        title: "Bắt đầu từ đất trồng và khâu chuẩn bị",
        paragraphs: [
          "Chanh dây phát triển tốt hơn khi đất tơi xốp, thoát nước và có điều kiện phù hợp với bộ rễ. Trước khi trồng, nên vệ sinh khu vực, kiểm tra nguy cơ sâu hại trong đất và chuẩn bị hố cùng lớp đất mặt đã được xử lý.",
          "Khu vườn dễ đọng nước cần được lưu ý trước khi xuống giống. Thoát nước kém kéo dài có thể ảnh hưởng đến rễ, vì vậy hãy chuẩn bị luống hoặc hệ thống thoát nước phù hợp với địa hình vườn."
        ],
        bullets: ["Chọn khu vực có khả năng thoát nước tốt.", "Dọn tàn dư cây trồng và kiểm tra đất trước khi đào hố.", "Chuẩn bị đất và dinh dưỡng lót theo điều kiện thực tế của vườn."]
      },
      {
        title: "Chọn cây khỏe và thao tác xuống giống nhẹ nhàng",
        paragraphs: [
          "Ưu tiên cây giống khỏe, thân lá cân đối, không có dấu hiệu sâu bệnh và bầu rễ còn nguyên vẹn. Khi trồng, đào hố vừa với bầu, tháo túi bầu cẩn thận để hạn chế làm vỡ bầu hoặc tổn thương rễ.",
          "Đặt cây thẳng, lấp đất vừa kín bầu rồi cố định cây nếu cần. Tưới nước sau khi trồng để đất tiếp xúc với bầu rễ; tránh lấp cây quá sâu hoặc dồn phân sát rễ non."
        ]
      },
      {
        title: "Chăm sóc cây trong 30 ngày đầu",
        paragraphs: [
          "Giai đoạn đầu cần theo dõi cây thường xuyên để điều chỉnh nước theo độ ẩm đất và thời tiết. Giữ vùng rễ đủ ẩm nhưng không để đất sũng nước; sau mưa cần kiểm tra khả năng thoát nước quanh gốc.",
          "Quan sát sự hồi phục của cây, màu lá và độ vững của thân. Tưới dồn sau thời gian đất khô, bón quá nhiều phân ngay khi vừa trồng hoặc bỏ qua việc kiểm tra sâu bệnh là những lỗi nên tránh."
        ],
        bullets: ["Kiểm tra độ ẩm đất trước khi tưới.", "Theo dõi lá và gốc để phát hiện sớm dấu hiệu bất thường.", "Chuẩn bị giàn đúng thời điểm để cây có điểm leo khi phát triển."]
      },
      {
        title: "Những điểm cần nhớ trước khi trồng",
        paragraphs: [
          "Thời điểm xuống giống, khoảng cách trồng và cách làm giàn cần được cân nhắc theo giống, đất, địa hình và điều kiện chăm sóc của từng vườn. Không nên áp dụng một thông số cố định cho mọi khu đất.",
          "Bài viết này tóm lược các bước chính từ nội dung hướng dẫn của Ngọc Thủy Tiên. Nếu vườn có đất nặng, dễ úng hoặc đang gặp vấn đề về rễ, hãy trao đổi với kỹ thuật viên trước khi xuống giống."
        ]
      }
    ]
  },
  {
    slug: "vai-tro-cua-canxi-bo-va-magie-2",
    title: "Vai trò của Canxi, Bo và Magie đối với cây chanh dây",
    category: "DINH DƯỠNG CÂY TRỒNG",
    summary: "Canxi, Bo và Magie tham gia vào những quá trình khác nhau của cây. Bổ sung cần dựa trên giai đoạn sinh trưởng và tình trạng thực tế của vườn.",
    image: "/images/articles/canxi-bo-magie.webp",
    shareImage: "/images/social/og-canxi-bo-magie.jpg",
    imageWidth: 900,
    imageHeight: 500,
    imageAlt: "Infographic vai trò của Canxi, Bo và Magie đối với cây chanh dây",
    sourceUrl: "https://chanhdayngocthuytien.vn/vai-tro-cua-canxi-bo-va-magie-2/",
    readingTime: "5 phút đọc",
    sections: [
      {
        title: "Canxi: hỗ trợ mô non và bộ rễ",
        paragraphs: [
          "Canxi góp phần hình thành cấu trúc tế bào và hỗ trợ các mô đang phát triển. Với chanh dây, dinh dưỡng này liên quan đến sự phát triển của rễ, đọt non và các bộ phận đang lớn.",
          "Canxi di chuyển trong cây hạn chế hơn một số dinh dưỡng khác, nên việc theo dõi cây và duy trì cung cấp cân đối quan trọng hơn xử lý vội khi đã thấy biểu hiện bất thường."
        ]
      },
      {
        title: "Bo: liên quan đến ra hoa và đậu trái",
        paragraphs: [
          "Bo tham gia vào quá trình sinh trưởng của mô non và các hoạt động sinh sản của cây, trong đó có sự phát triển của hoa và quá trình đậu trái. Nhu cầu cần được cân nhắc theo giai đoạn và tình trạng dinh dưỡng.",
          "Không nên xem mọi trường hợp rụng hoa là thiếu Bo. Thời tiết, nước tưới, sức khỏe bộ rễ và nhiều yếu tố khác cũng có thể ảnh hưởng đến hoa và trái; dùng Bo quá liều còn có thể gây hại cho cây."
        ]
      },
      {
        title: "Magie: thành phần quan trọng của diệp lục",
        paragraphs: [
          "Magie là thành phần trung tâm của diệp lục, hỗ trợ lá thực hiện quang hợp. Khi đánh giá tình trạng cây, nên quan sát biểu hiện trên lá kết hợp với lịch sử bón phân và tình trạng bộ rễ.",
          "Mất cân đối giữa các dinh dưỡng, kể cả khi bón nhiều một loại phân, có thể làm cây khó hấp thu các chất khác. Vì vậy, không nên bổ sung Magie chỉ dựa trên một dấu hiệu đơn lẻ."
        ]
      },
      {
        title: "Bổ sung theo giai đoạn, không phối trộn tùy tiện",
        paragraphs: [
          "Nhu cầu của cây con, giai đoạn leo giàn, chuẩn bị ra hoa và nuôi trái không giống nhau. Có thể cân nhắc cách bổ sung qua gốc hoặc qua lá theo khuyến cáo trên nhãn sản phẩm và điều kiện vườn.",
          "Trước khi phối trộn nhiều loại phân, hãy kiểm tra hướng dẫn tương thích của nhà sản xuất. Nếu cây có triệu chứng kéo dài, cần kiểm tra cả rễ, nước và đất thay vì chỉ tăng liều Canxi-Bo hoặc Magie."
        ],
        bullets: ["Dùng đúng liều trên nhãn sản phẩm.", "Tránh phun hoặc bón Bo quá mức.", "Đánh giá tổng thể cây, đất, nước và các lần bón trước đó."]
      }
    ]
  },
  {
    slug: "ky-thuat-quan-ly-nuoc-tuoi",
    title: "Kỹ thuật quản lý nước tưới trong sản xuất chanh dây hiệu quả",
    category: "TƯỚI & QUẢN LÝ VƯỜN",
    summary: "Giữ ẩm ổn định cho vùng rễ nhưng tránh úng nước. Cách tưới nên thay đổi theo giai đoạn cây, đất và diễn biến thời tiết.",
    image: "/images/articles/quan-ly-nuoc-tuoi.webp",
    shareImage: "/images/social/og-quan-ly-nuoc-tuoi.jpg",
    imageWidth: 900,
    imageHeight: 500,
    imageAlt: "Infographic kỹ thuật quản lý nước tưới trong vườn chanh dây",
    sourceUrl: "https://chanhdayngocthuytien.vn/ky-thuat-quan-ly-nuoc-tuoi/",
    readingTime: "6 phút đọc",
    sections: [
      {
        title: "Giữ ẩm vùng rễ, đồng thời bảo đảm thoát nước",
        paragraphs: [
          "Nước cần thiết cho sinh trưởng, ra hoa và nuôi trái. Mục tiêu là duy trì độ ẩm phù hợp trong vùng rễ, không để đất khô kiệt kéo dài và cũng không để nước đọng khiến rễ thiếu thông thoáng.",
          "Đất, độ dốc, lượng mưa, nắng và tuổi cây khiến nhu cầu tưới khác nhau giữa các vườn. Vì vậy, một lịch tưới cố định có thể không phù hợp khi thời tiết hoặc độ ẩm đất thay đổi."
        ]
      },
      {
        title: "Điều chỉnh cách tưới theo giai đoạn cây",
        paragraphs: [
          "Cây mới trồng cần được theo dõi sát để bầu rễ không bị khô, nhưng vẫn phải tránh tưới quá nhiều. Khi cây phát triển, leo giàn, ra hoa hoặc mang trái, hãy tiếp tục điều chỉnh lượng và vị trí tưới theo độ ẩm vùng rễ cùng điều kiện thực tế.",
          "Trước khi tưới, kiểm tra đất ở nhiều điểm quanh vùng rễ thay vì chỉ nhìn mặt đất. Cách kiểm tra đơn giản bằng tay giúp nhận biết đất còn ẩm hay đã khô hơn ở lớp đất bên dưới."
        ],
        bullets: ["Tưới chậm và phân bố nước quanh vùng rễ.", "Kiểm tra độ ẩm ở nhiều vị trí trong vườn.", "Sau mưa, xem nước có thoát khỏi vùng rễ hay không."]
      },
      {
        title: "Mùa nắng và mùa mưa cần cách quản lý khác nhau",
        paragraphs: [
          "Trong mùa nắng, theo dõi tốc độ khô của đất và cân nhắc che phủ phù hợp để hạn chế mất ẩm. Không nên chờ đất khô kiệt rồi tưới dồn một lượng lớn.",
          "Mùa mưa cần ưu tiên thoát nước và hạn chế tưới khi đất còn ẩm. Kiểm tra hệ thống thoát nước sau mưa giúp giảm tình trạng nước đọng lâu quanh gốc."
        ]
      },
      {
        title: "Nhận biết cây thiếu hoặc thừa nước",
        paragraphs: [
          "Cây có biểu hiện héo, sinh trưởng chậm hoặc lá thay đổi có thể liên quan đến nước, nhưng cũng có thể do rễ, dinh dưỡng hay sâu bệnh. Đất ẩm kéo dài và nước đọng là dấu hiệu cần kiểm tra thoát nước, không nên xử lý bằng cách tưới thêm.",
          "Hãy kiểm tra độ ẩm đất trước, đánh giá thời tiết và quan sát cây trên nhiều vị trí. Kết hợp các dấu hiệu này giúp chọn thời điểm tưới phù hợp hơn cho từng khu vực trong vườn."
        ]
      }
    ]
  }
];

export function getArticle(slug: string) {
  return articles.find((article) => article.slug === slug);
}
