# Rà soát lập chỉ mục và kế hoạch SEO — 14/12/2026

## Phạm vi và dữ liệu

- Property Search Console: `https://chanhdayngocthuytien.vn/`.
- Báo cáo Lập chỉ mục trang cập nhật lần cuối 11/12/2026; sitemap được Google đọc lần cuối 12/12/2026. Vì vậy số liệu tổng nhóm có độ trễ so với URL Inspection và production hiện tại.
- Sitemap production có 205 URL. Đã tải và kiểm tra HTTP/canonical/meta robots/title/H1: 205/205 trả 200, không có `noindex`, có title, H1 và canonical về URL `.vn` tương ứng (chuẩn hóa dấu `/` cuối trang chủ).
- Search Console: 175 URL đã lập chỉ mục, 532 chưa lập chỉ mục trong toàn bộ URL đã biết; các nhóm chính gồm 289 URL chuyển hướng, 127 đã thu thập dữ liệu nhưng chưa lập chỉ mục, 48 đã phát hiện nhưng chưa lập chỉ mục, 28 URL thay thế canonical hợp lệ, 16 URL trùng chưa khai báo canonical, 13 URL 404, 5 `noindex`, 3 Google chọn canonical khác, 1 lỗi 4xx khác, 2 lỗi chuyển hướng đã xác thực đạt và 0 lỗi 5xx. Đây là báo cáo toàn bộ URL đã biết, không chỉ sitemap.
- Sitemap subset trên GSC hiển thị 113 indexed + 89 not indexed cho 205 URL (chênh 3 URL); coi URL Inspection là nguồn trạng thái đáng tin hơn cho từng URL.

## Kết quả và nguyên nhân

### Đã xử lý

- Thêm redirect vĩnh viễn cho 9 URL cũ/feed đã có trang đích tương đương qua các commit `4907ee7` và `f3045bb`. Commit `f3045bb` đã ở trạng thái Production Ready trên Vercel; cả ba feed mới được kiểm tra trực tiếp tới đúng bài `.vn`.
- Các ví dụ 404 liên quan sản phẩm NTT ONE, bài thối rễ/đốm nâu, danh mục thương hiệu và feed bài viết đã được nối về URL hiện hành.
- Các URL kỹ thuật rác từ WordPress, đường dẫn không có nội dung tương đương và URL scan không được redirect sang trang không liên quan; giữ 404 để tránh soft-404.
- Đã gửi tổng cộng 10 yêu cầu thu thập lại trong URL Inspection, gồm một yêu cầu cho `/giong-chanh-day-ngoc-thuy-tien` sau khi host `.com` được chuyển hướng; GSC xác nhận URL vào hàng đợi ưu tiên. Một số URL khác đã có trạng thái “URL nằm trên Google” khi kiểm tra trực tiếp. Hai bài `bon-npk-day-du-nhung-chanh-day-van-vang-la` và `phong-nam-cho-chanh-day` đã được xác nhận nằm trên Google; không gửi yêu cầu trùng. Yêu cầu crawl chỉ đưa URL vào hàng đợi, không đảm bảo Google lập chỉ mục.

### Cần sửa — mức ưu tiên cao

1. **Trùng host `.com`/`.vn` — đã xử lý frontend:** Người dùng xác nhận giữ `.vn` làm canonical. Commit `1f429d3` thêm redirect vĩnh viễn cho cả `.com` và `www.com`. Vercel Production đã Ready; kiểm tra HTTP trả 308 về đúng URL `.vn`, giữ nguyên path và query. `.vn` tiếp tục là host sitemap/canonical; các alias `www`/HTTP `.vn` đã hội tụ về host trần HTTPS.
2. **Host `staging.chanhdayngocthuytien.vn` — không dùng làm môi trường API:** Người dùng xác nhận đây là WordPress, không phải staging của Laravel. Vì vậy quan sát các URL trên host này không chứng minh được lỗi môi trường API; không truy cập host này trong đợt audit và không tự đổi URL WordPress sang `.vn` nếu chưa xác nhận từng đích tương ứng. Commit backend `7750240` trước đó có thêm host này vào bộ chuẩn hóa rich-text; checkout hiện đã gỡ riêng quy tắc này, chỉ còn chuẩn hóa `.com` sang `.vn`. Bản sửa cần được triển khai API rồi mới xác nhận production.
3. **127 crawled-not-indexed và 48 discovered-not-indexed — rà soát bảng đã xong, audit nội dung từng URL còn lại:** đã đọc hết 127 dòng. Phần lớn là URL RSS `/feed/` cũ; phần còn lại gồm bài/landing địa phương cũ, phân trang danh mục, trang thỏa thuận và vài URL WordPress preview có query. Các URL feed không có bài tương đương cần giữ 404. Feed `/chay-re-chanh-day/feed` được redirect chính xác trong `bb4fa15` tới bài đã xuất bản; production xác nhận 200 cuối cùng qua một redirect. URL `/ban-giong-chanh-day-tai-cu-mgar/feed` không được redirect: đích thử nghiệm `/bai-viet/ban-giong-chanh-day-tai-cu-mgar` thực tế là trang noindex không có canonical/H1 và không có trong sitemap; đây không phải bài đã xuất bản. Đã đọc hết 48 URL đã phát hiện: toàn bộ 48 đều có trong sitemap; crawl live toàn bộ trả 200, canonical tự trỏ `.vn`, có title/H1. Nhóm này chủ yếu là bài kiến thức/landing địa phương và danh mục; GSC không có lần crawl cuối cho chúng, nên không có bằng chứng về lỗi crawl/index kỹ thuật ở các URL này. Cần tiếp tục rà sự khác biệt nội dung và internal links của các cụm có intent gần nhau (ví dụ hai bài hướng dẫn trồng, các bài bán giống theo địa bàn), rồi ưu tiên URL có giá trị kinh doanh để kiểm tra URL Inspection/gửi crawl; không nên gửi hàng loạt chỉ vì GSC ghi “discovered”. Export CSV vẫn bị Chrome chặn nên review bảng trực tiếp trong GSC.

### Cụm bài địa phương gần trùng — đã chuẩn bị hợp nhất

- Trong sitemap có 31 bài “bán giống chanh dây tại [địa bàn]”. So sánh nội dung production cho thấy các cặp gần nhất giống nhau khoảng 97,6–97,9% theo chuỗi và 98,4–99,3% theo từ vựng. Dữ liệu Search Console 3 tháng: 6 click / 140 impression trên 27 URL; có click ở Pleiku 2, TP Kon Tum, Gia Nghĩa và An Khê.
- Giữ bốn URL có click; 27 URL còn lại chuyển hướng 308 một bước về `/khu-vuc`. Trang hub có liên kết đến bốn bài được giữ lại. Các URL chuyển hướng bị bỏ khỏi sitemap, tìm kiếm, danh sách bài và liên kết bài liên quan.
- Commit `3f92363` đã lên production ở trạng thái Ready. Đã mở trực tiếp cả 27 URL trong Chrome; mỗi URL chuyển thẳng về `/khu-vuc`. Sitemap production giảm từ 205 xuống 178 URL, không còn 27 URL chuyển hướng và vẫn có đủ bốn bài giữ lại. Trang `/khu-vuc` hiển thị liên kết đến cả bốn bài.
- URL Inspection ghi `/khu-vuc` là “Đã phát hiện thấy – hiện chưa được lập chỉ mục”; đã gửi yêu cầu và Search Console xác nhận URL vào hàng đợi ưu tiên. Bốn URL có click vẫn giữ nguyên URL và còn trong sitemap; không yêu cầu crawl lại vì đã có click trong khoảng báo cáo. Chưa có dữ liệu Page indexing mới để đo thay đổi số nhóm 127.

### Theo dõi Search Console — 14/12/2026

- Báo cáo Page indexing tổng thể vẫn ghi lần cập nhật gần nhất 11/12/2026 với 289 URL chuyển hướng, 13 URL 404 và 127 URL đã thu thập nhưng chưa lập chỉ mục. Chưa thể dùng các số này để kết luận các thay đổi production đã được phản ánh.
- Sitemap production hiện có 178 URL sau khi gộp các trang địa phương. Đã gửi lại `/sitemap.xml` trong Search Console ngày 14/12 và nhận xác nhận gửi thành công; lần Google đọc cuối vẫn là 12/12 với 205 URL, nên chờ lượt đọc mới trước khi đánh giá.
- Đã bắt đầu lại xác thực nhóm 127 trong Search Console vào 14/12/2026; Google đang chờ kiểm tra 127 URL. Trong hai URL từng không đạt, `/giong-chanh-day-dak-lak` hiện được URL Inspection xác nhận “URL nằm trên Google”, còn `/bai-viet/vuon-chanh-day-nang-suat-cao-2` hiện chuyển hướng về `/khu-vuc`. Hai URL này cho thấy báo cáo nhóm có dữ liệu cũ; chờ Google cập nhật kết quả xác thực.
- Kiểm tra thêm `/nhen-do-hai-chanh-day/feed/` cho thấy chuyển hướng một lần tới bài canonical `/bai-viet/nhen-do-hai-chanh-day`. Các URL feed tương đương đang được chuyển về bài phù hợp; feed không có đích nội dung tương ứng vẫn giữ 404.
- Tìm bài trong thư viện hiện hành cho URL 404 `/benh-virus-gay-cung-trai-chanh-day/` chỉ thấy các bài virus khác chủ đề; không có nội dung tương đương để chuyển hướng. Giữ URL đó 404. Các URL WordPress scanner, `/*`, `/uu` và đường dẫn ngẫu nhiên cũng tiếp tục trả 404/4xx thay vì chuyển sang trang không liên quan.
- URL Inspection cho mẫu `/bai-viet/tia-canh-chanh-day-mua-mua-cat-canh-nao-giu-canh-nao-de-gian-thong-thoang` báo Google chưa biết URL và chưa ghi nhận sitemap/trang giới thiệu; tuy nhiên URL đang có trong sitemap production 178 URL và trang chuyên mục trả link bài. Live test ngày 14/12 xác nhận trang có thể lập chỉ mục; yêu cầu lập chỉ mục đã được chấp nhận vào hàng đợi ưu tiên.
- Kiểm tra lại khoảng 10:05 UTC: Page indexing vẫn cập nhật đến 11/12 (532 chưa lập chỉ mục, 175 đã lập chỉ mục), lượt xác thực nhóm 127 bắt đầu 14/12 vẫn có 127 đang chờ và 0 thất bại. Chưa có thay đổi đủ mới để kết luận Google đã xử lý xong.
- Không bắt đầu xác thực nhóm 404 vì nhóm còn các URL rác cần trả 404; 289 URL chuyển hướng phần lớn là alias cũ có đích hợp lệ, nên không cần làm cho URL nguồn được lập chỉ mục. Theo dõi trạng thái và loại trừ hợp lệ này riêng với việc sửa lỗi thật.

### Cập nhật production sau rà soát

- URL bài chưa xuất bản `/bai-viet/ban-giong-chanh-day-tai-cu-mgar` từng trả HTTP 200 kèm trang not-found/noindex do Next.js bắt đầu stream trước khi API báo thiếu bài. Frontend proxy hiện kiểm tra API cho slug bài viết và trả HTTP 404 khi API xác nhận 404; commit `afc1eb5` đã push lên `main` và Vercel Production Ready.
- Kiểm tra live sau deploy: URL thiếu bài trả 404 cho trình duyệt và Googlebot; bài `/bai-viet/chay-re-chanh-day` trả 200; feed tương đương `/chay-re-chanh-day/feed` chuyển một lần tới bài đó và kết thúc 200.
- Bản frontend `f14ab94` đã triển khai Production Ready: crawl lại 205 URL sitemap vẫn trả 200; trong 307 URL liên kết nội bộ tương đối duy nhất, 165 URL điều hướng trực tiếp 200, 142 URL là Cloudflare email-obfuscation endpoint (không phải trang điều hướng), không còn URL điều hướng thường nào bị redirect/lỗi. Đồ thị liên kết cho thấy cả 205 URL sitemap đều có liên kết nội bộ.
- URL Inspection mới nhất: `/giong-chanh-day-dak-lak` và `/bai-viet/vuon-chanh-day-nang-suat-cao-2` đều đang “URL nằm trên Google” dù báo cáo nhóm 127 còn hiển thị. Alias `/nang-phan-tren-chanh-day` tự chuyển tới `/bai-viet/nang-phan-tren-chanh-day`; URL canonical có trong sitemap, GSC ghi “Đã phát hiện thấy – hiện chưa được lập chỉ mục”, kiểm tra trực tiếp cho phép lập chỉ mục. Đã yêu cầu lập chỉ mục cho URL canonical và GSC xác nhận vào hàng đợi ưu tiên. Crawl production cũng tìm thấy liên kết nội bộ tới URL canonical này. URL `/bai-viet/phytophthora-tren-chanh-day-dau-hieu-thoi-re-lo-co-re-va-cach-phong-tri` đang được phát hiện qua sitemap nhưng chưa crawl; live test xác nhận Google có thể lập chỉ mục và yêu cầu crawl đã vào hàng đợi. Bài Fusarium canonical cũng có trong sitemap nhưng URL Inspection báo Google chưa biết URL; yêu cầu lập chỉ mục đã được GSC xác nhận vào hàng đợi ưu tiên. Kiểm tra HTML production của cả ba bài cho thấy H1 đúng tiêu đề, H2 rõ cấu trúc (10–16 mục), nội dung khoảng 2.100–2.440 từ, canonical tự trỏ và không có meta noindex. Không phát hiện lỗi kỹ thuật/độ mỏng; cần theo dõi lại sau Google recrawl để đánh giá quyết định lập chỉ mục.
- Báo cáo tổng thể chưa hoàn tất: còn đánh giá chất lượng/khác biệt nội dung cho các URL canonical thực sự chưa được lập chỉ mục, xác nhận triển khai API của commit `ad6b0b2`, xác nhận deploy frontend hợp nhất 27 trang địa phương, và đợi Google recrawl rồi đối chiếu Search Console. Search Console đã xác nhận cả ba yêu cầu crawl đã vào hàng đợi. Số liệu Page indexing hiện cập nhật 11/12/2026 nên chưa phản ánh hết các crawl và sửa đổi gần đây.
- CI run `49250734226` vẫn đỏ ở hai gate độc lập với SEO: `audit-assets.mjs --budget` báo 80.01 MiB vượt ngưỡng 80 MiB; `composer audit` báo 17 advisory ở 4 package Laravel. Local ESLint và `next build` đạt, còn deployment Vercel Production Ready.
- Báo cáo tổng thể chưa hoàn tất: Page indexing còn stale (cập nhật 11/12/2026); cần đợi Google recrawl để đối chiếu nhóm 127 sau khi hợp nhất 27 bài và yêu cầu crawl hub. Còn xác nhận API đã triển khai commit `ad6b0b2`, theo dõi ba yêu cầu crawl bài kỹ thuật đã vào hàng đợi, và tiếp tục phân loại các URL canonical thực sự chưa được lập chỉ mục. Không thể cam kết Google sẽ lập chỉ mục mọi URL.

### Bình thường hoặc không cần ép lập chỉ mục

- 289 URL redirect là URL cũ/biến thể; Google không cần lập chỉ mục URL nguồn nếu trang đích đúng.
- 28 trang thay thế có canonical đúng là bản tham số hoặc duplicate; đây là loại trừ dự kiến.
- 5 `noindex` gồm tài khoản, giỏ hàng, thanh toán và trang tác giả; giữ như hiện trạng.
- Các URL `/wp-*`, `/wp-content/*`, feed không có nội dung, `/uu` và đường dẫn không còn tương đương nên giữ 404/4xx. Không xác thực toàn bộ nhóm 404 khi còn các URL scan hợp lệ phải trả 404.
- 0 lỗi 5xx hiện tại; 2 lỗi redirect đã được GSC xác thực đạt. Không có bằng chứng lỗi máy chủ đang chặn crawl toàn site.

## GEO / khả năng được trích dẫn

- `robots.txt` trên `.vn` cho phép `search`, đặt `ai-train=no` và `use=reference`. Các crawler tìm kiếm AI như `OAI-SearchBot`, `Claude-SearchBot`, `PerplexityBot` không bị chặn riêng và kế thừa `Allow: /`; các bot training như `GPTBot`, `ClaudeBot`, `Google-Extended` bị chặn. `Google-Extended` không điều khiển khả năng xuất hiện trong Google Search/AI Overviews.
- Các bot lấy trang theo yêu cầu người dùng như `ChatGPT-User`, `Claude-User`, `Google-Agent` đang bị chặn riêng. Điều này giới hạn một số lượt mở trang theo yêu cầu người dùng, không đồng nghĩa chặn bot tìm kiếm/citation.
- `/llms.txt` trả 403 trên `.vn` và 404 trên `.com`; đây là hạng mục discovery phụ, không phải nguyên nhân lập chỉ mục Google. Cần kiểm tra Cloudflare rule/route nếu muốn công bố tệp này; không ưu tiên hơn nội dung, internal links và canonical.
- Kế hoạch nội dung nên tăng bằng chứng trải nghiệm thật và khả năng trích dẫn: tác giả/kỹ thuật viên chịu trách nhiệm, ngày cập nhật, ảnh/quy trình tại vườn, dữ liệu giống có nguồn, đoạn trả lời trực tiếp cho câu hỏi kỹ thuật và liên kết nguồn chính thống. Không tạo trang chỉ để lặp từ khóa hoặc dùng `llms.txt` như giải pháp xếp hạng.

## Kế hoạch SEO 90 ngày

| Giai đoạn | Việc làm | Cách đo |
|---|---|---|
| 0–7 ngày: hợp nhất tín hiệu | Đã redirect `.com`/`www.com` sang `.vn`; giữ nguyên các đích WordPress cho tới khi xác minh mapping; xác nhận redirect cũ/feed 1–2 bước tối đa; giữ sitemap 178 URL canonical | Kiểm tra host variants, canonical, liên kết nội bộ; GSC URL Inspection cho URL ưu tiên |
| 1–3 tuần: xử lý cụm chưa index | Tiếp tục review đủ 127 + 48 (đọc toàn bộ bảng GSC do export CSV bị Chrome chặn), sửa feed 404 có bài tương đương, phân loại theo article/product/location/duplicate; kiểm tra URL Inspection và referring links; sửa/gộp nội dung gần trùng; bổ sung liên kết hub → bài → sản phẩm | Tỷ lệ URL ưu tiên có internal link; GSC indexed/not indexed theo sitemap; số trang có canonical ngoài host chính = 0 |
| 3–6 tuần: nội dung theo intent | Cụm mua giống (`NTT One/Gold/Summit/Đài Nông 1`); cụm kỹ thuật (bệnh, dinh dưỡng, giàn, tưới); cụm khu vực chỉ giữ trang có dữ liệu địa phương thật. Mỗi nội dung phải giải quyết intent riêng, dẫn sản phẩm/liên hệ phù hợp | Click/impression/query/page trong GSC; số landing có chuyển đổi tư vấn/đơn |
| 6–12 tuần: tín nhiệm và GEO | Thêm tác giả/chuyên gia rà soát, minh chứng vườn ươm và quy trình, hình/video gốc có mô tả; cập nhật nội dung theo mùa vụ; duy trì quyền crawl cho bot citation và theo dõi GSC | GSC Search/AI reports nếu có; referring queries, branded impressions, organic leads |

## KPI và điều kiện hoàn tất

- Kỹ thuật: sitemap production sau hợp nhất có 178 URL, các URL đã kiểm tra trả 200 và self-canonical; host website `.com`/`www` chuyển về `.vn`; không dùng host WordPress `staging` làm API hoặc tự viết lại URL ở host đó; sitemap không chứa redirect/noindex/404.
- Indexing: theo dõi URL Inspection cho nhóm ưu tiên thay vì đặt mục tiêu lập chỉ mục 100% URL đã biết. GSC coverage tổng cần được đọc lại sau lần cập nhật kế tiếp; Google quyết định chọn URL theo chất lượng và canonical.
- Nội dung: trước khi giữ mỗi trang địa phương, yêu cầu có khác biệt hữu ích, có nguồn/kinh nghiệm thật và có liên kết tới hub/đích chuyển đổi; nếu không, hợp nhất trang.

## Theo dõi Search Console — 14/12/2026

- Google đã đọc lại `/sitemap.xml` ngày 14/12/2026 với trạng thái **Thành công** và phát hiện **178 URL**, đúng với sitemap production sau khi loại 27 trang địa phương trùng.
- Page indexing vẫn dùng dữ liệu đến 11/12/2026: 532 chưa lập chỉ mục, 175 đã lập chỉ mục; nhóm redirect còn 289, 404 còn 13, crawled-not-indexed còn 127. Đây là độ trễ của báo cáo, chưa phải bằng chứng các sửa đổi production thất bại.
- Xác thực nhóm 127 đã bắt đầu ngày 14/12: 127 đang chờ, 0 thất bại. URL tỉa cành mùa mưa đã được yêu cầu crawl và vào hàng đợi ưu tiên.
- Redirect validation của 289 URL thất bại ngày 12/12. Nhiều URL ví dụ là alias/slash variant được giữ chuyển hướng có chủ đích; nguồn redirect không nên được lập chỉ mục. Giữ đích đúng, một bước và loại URL nguồn khỏi sitemap/liên kết nội bộ thay vì cố đưa số này về 0.
- 404 validation thất bại ngày 12/12. Kiểm tra production các ví dụ alias thối rễ, thương hiệu, feed nhện đỏ, feed pH, sản phẩm NTT One và bài đốm nâu cho thấy chúng hiện kết thúc HTTP 200 ở URL đích đúng. `/benh-virus-gay-cung-trai-chanh-day` và `/uu` vẫn 404; không tìm thấy nội dung tương đương cho URL virus, còn đường dẫn WordPress là scan rác. Giữ 404 với URL không tồn tại để tránh soft-404; không chạy lại xác thực trộn các URL chủ ý 404.
- Không sử dụng `staging.chanhdayngocthuytien.vn`: đó là WordPress. Canonical website vẫn là `.vn`.
- Việc chờ Google cập nhật báo cáo và xác thực vẫn mở; không tuyên bố 127 URL đã được lập chỉ mục chỉ từ việc gửi yêu cầu crawl.

## Sửa URL feed và alias địa phương — 14/12/2026

- Mở toàn bộ 127 ví dụ trong báo cáo GSC; dữ liệu báo cáo vẫn cập nhật 11/12 và xác thực nhóm 127 đang chờ, 0 thất bại.
- Kiểm tra live thấy nhiều URL `/slug/feed` cho bài đã xuất bản hiện 404 dù có bài đích tương đương. Frontend thêm route xử lý feed: bài còn tồn tại chuyển 308 một bước tới `/bai-viet/{slug}`; URL thuộc nhóm trang địa phương đã gộp chuyển thẳng `/khu-vuc`; feed không có bài tương đương trả 404; API lỗi tạm thời trả 503 để Google thử lại.
- Bổ sung redirect trực tiếp cho root/feed alias của 27 bài địa phương đã hợp nhất và feed alias của bốn bài được giữ lại. URL Cư M’gar cũ cùng feed trước đây 404; hiện chuyển tới trang `/giong-chanh-day-dak-lak`, nơi có nội dung nói rõ khu vực Cư M’gar.
- Build production frontend thành công, ESLint các file sửa đổi đạt. Chạy `next start` local với API Laravel production để kiểm tra phản hồi: bài/feed đã xuất bản trả 308 đúng canonical; trang địa phương gộp trả 308 `/khu-vuc`; alias Cư M’gar trả 308 trang Đắk Lắk; feed slug không có bài trả 404. Chưa xác minh production cho các redirect mới cho tới khi deploy.
- Trang `/giong-chanh-day-dak-lak` giữ HTTP 200, title/description/H1 và canonical tự trỏ; nội dung liệt kê khu vực gồm Cư M’gar. Giữ trang này và chưa gộp vì có nội dung phục vụ Đắk Lắk riêng.

## Theo dõi sau deploy và đối chiếu mẫu 404 — 14/12/2026

- Frontend fix feed/alias được commit `2a475d7` và Vercel báo deploy Production thành công. Các URL feed bài đã xuất bản chuyển tới URL bài viết `.vn`; feed không có bài đích vẫn trả 404. Feed của 27 bài địa phương đã gộp chuyển tới `/khu-vuc`; Cư M’gar cũ chuyển tới trang Đắk Lắk.
- Đối chiếu trực tiếp 13 mẫu của nhóm 404 trên Search Console: các alias thối rễ, danh mục thương hiệu, feed nhện đỏ, feed pH đất, bản sao sản phẩm NTT ONE và bài đốm nâu hiện tới đúng trang thay thế và kết thúc HTTP 200. URL gốc có dấu `/` đôi khi qua thêm một redirect chuẩn hóa dấu `/`; redirect cuối vẫn đúng đích canonical.
- Các mẫu `/benh-virus-gay-cung-trai-chanh-day/`, `/uu`, `/te-bao-goc-crx/` cùng các mẫu quét `wp-*` không có nội dung tương đương trong website hiện tại và tiếp tục 404. Không chuyển các URL này sang trang chủ hoặc trang không liên quan; nhóm 404 sẽ còn cho đến khi Google làm mới dữ liệu, và không nên xác thực nhóm 404 hỗn hợp khi những URL này còn được kỳ vọng 404.
- Search Console vẫn hiển thị Page indexing cập nhật lần cuối 11/12/2026: 289 redirect, 13 404, 127 crawled-not-indexed. Đây là số liệu cũ sau deploy; xác thực nhóm 127 bắt đầu 14/12 vẫn đang chờ 127 URL, 0 thất bại. Các URL redirect nguồn là alias, không cần biến thành trang 200; đảm bảo đích chính xác và URL nguồn không xuất hiện trong sitemap/liên kết nội bộ.
- URL Inspection trực tiếp hiện báo cả `/giong-chanh-day-dak-lak` và `/bai-viet/vuon-chanh-day-nang-suat-cao-2` là “URL nằm trên Google”; cả hai hiện trả HTTP 200. Điều này thay thế ghi chú cũ trong báo cáo rằng bài năng suất cao chuyển hướng `/khu-vuc`.
- Đã xử lý các alias có đích phù hợp và phân loại các URL 404 không có trang thay thế. Với nhóm 127, feed cũ và các bài địa phương trùng đã được xử lý; chưa thể khẳng định mọi URL canonical còn lại đã đủ giá trị để lập chỉ mục. Chờ Google cập nhật báo cáo/xác thực, rồi kiểm tra riêng từng URL canonical còn chưa index và bổ sung nội dung/liên kết nội bộ khi có bằng chứng cần thiết.

## Tham khảo

- [Báo cáo Page indexing của Search Console](https://support.google.com/webmasters/answer/7440203?hl=vi)
- [URL Inspection và yêu cầu lập chỉ mục](https://support.google.com/webmasters/answer/9012289/)
- [Google: hợp nhất URL trùng lặp bằng canonical](https://developers.google.com/search/docs/crawling-indexing/consolidate-duplicate-urls)
- [Google: hướng dẫn cho AI features trong Search](https://developers.google.com/search/docs/fundamentals/ai-optimization-guide)
- [Thạch Trường An Gia Lai](https://thachtruongangialai.com.vn/), [Chanh Leo Bazan](https://chanhleobazan.com/), [DOVECO Gia Lai](https://www.doveco.com.vn/blogs/su-kien/doveco-gia-lai-gan-ma-qr-code-len-cay-giong-chanh-day), [Red Pine International — đại lý](https://redpineinternational.vn/tin-tuc/danh-sach-dai-ly-giong-chanh-day-rp9/). Đây là các đối thủ/thực thể xuất hiện trong tìm kiếm tham khảo; kiểm tra theo thời điểm, không phải thứ hạng SERP đo lường.
