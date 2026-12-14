---
title: "Web Performance & SEO: Tối ưu cho Người dùng và Search Engine"
description: "Bộ câu hỏi về Core Web Vitals, Page Speed Optimization, Technical SEO và chiến lược Rendering."
date: 2026-02-02
tags: [performance, seo, optimization, web-vitals]
image: /prezet/img/ogimages/knowledge-web-performance-seo.webp
---

> Tốc độ là tính năng. Một trang web nhanh không chỉ giữ chân người dùng mà còn là yếu tố xếp hạng quan trọng của Google.

## Người mới bắt đầu (Beginner)

<details>
  <summary>Q1: Web Performance là gì? Tại sao nó quan trọng?</summary>
  
  **Trả lời:**
  Là tốc độ tải và khả năng phản hồi của trang web. Quan trọng vì: tăng trải nghiệm người dùng, giảm tỷ lệ thoát trang (bounce rate), và tăng doanh số.
</details>

<details>
  <summary>Q2: SEO là gì?</summary>
  
  **Trả lời:**
  Search Engine Optimization. Là tập hợp các phương pháp giúp trang web xếp hạng cao hơn trên trang kết quả tìm kiếm (như Google).
</details>

<details>
  <summary>Q3: Thẻ `<title>` và `<meta description>` có tác dụng gì trong SEO?</summary>
  
  **Trả lời:**

- `title`: Hiện lên trên tab trình duyệt và tiêu đề kết quả tìm kiếm.
- `description`: gợi ý snippet; search engine có thể rewrite theo query/context và không bắt buộc hiển thị. Viết mô tả chính xác, hữu ích; không nhồi từ khóa.

</details>

<details>
  <summary>Q4: Tại sao ảnh lớn lại làm chậm trang web?</summary>
  
  **Trả lời:**
  Vì trình duyệt mất nhiều thời gian để tải dung lượng file lớn từ server về máy người dùng. Cần nén và resize ảnh trước khi dùng.
</details>

<details>
  <summary>Q5: ALT text của ảnh dùng để làm gì?</summary>
  
  **Trả lời:**
  Mô tả nội dung ảnh cho trình đọc màn hình (cho người khiếm thị) và cho Search Engine hiểu ảnh nói về cái gì.
</details>

<details>
  <summary>Q6: HTTPS có quan trọng cho SEO không?</summary>
  
  **Trả lời:**
  HTTPS bảo vệ dữ liệu trên đường truyền và là tín hiệu xếp hạng nhẹ; nó không bù được nội dung kém, UX yếu hoặc lỗi crawl/index. Khi chuyển HTTP sang HTTPS, cần redirect nhất quán, canonical/sitemap dùng URL mới và theo dõi Search Console để phát hiện mixed content hoặc chuỗi redirect.
</details>

<details>
  <summary>Q7: Robots.txt là gì?</summary>
  
  **Trả lời:**
  `robots.txt` điều khiển crawler có crawl URL path hay không; nó không phải access control và disallow không bảo đảm URL biến khỏi index nếu URL được biết qua link. Dùng authentication cho dữ liệu private; `noindex` cần crawler được đọc trang để thấy directive. Không block crawler khỏi trang cần render/index.
</details>

<details>
  <summary>Q8: Sitemap là gì?</summary>
  
  **Trả lời:**
  File liệt kê tất cả các URL của trang web giúp Search Engine tìm thấy nội dung dễ dàng và đầy đủ hơn.
</details>

<details>
  <summary>Q9: Phân biệt Heading H1, H2, H3...</summary>
  
  **Trả lời:**
  Là cấu trúc phân cấp nội dung. H1 là quan trọng nhất (thường là tiêu đề bài viết), H2 là các ý lớn, H3 là ý nhỏ hơn.
</details>

<details>
  <summary>Q10: Tốc độ tải trang lý tưởng là bao nhiêu?</summary>
  
  **Trả lời:**
  Không có một ngưỡng thời gian tải tổng thể phù hợp mọi trang hoặc thiết bị. Đặt SLO theo hành trình và phân khúc người dùng; theo dõi field data ở p75 cùng LCP, INP, CLS, TTFB và tỷ lệ hoàn thành tác vụ. Mốc 3 giây không phải ranh giới phổ quát giữa giữ chân và rời trang; đo trên dữ liệu thực và xác định phần gây chậm trước khi tối ưu.
</details>

## Trung cấp (Intermediate)

<details>
  <summary>Q1: Core Web Vitals là gì? Kể tên 3 chỉ số chính.</summary>
  
  **Trả lời:**
  Core Web Vitals đo loading, interactivity và visual stability. Đánh giá theo phân vị 75 của field data phù hợp, không chỉ một Lighthouse lab run:

  1. **LCP:** thời điểm phần tử nội dung lớn nhất được render; good ≤ 2.5s.
  2. **INP:** độ trễ tương tác quan sát xuyên phiên; good ≤ 200ms. FID là metric cũ đã được thay bằng INP.
  3. **CLS:** tổng dịch chuyển layout bất ngờ; good ≤ 0.1.

Threshold là rating boundary, không phải guarantee ranking hay target tối ưu cho mọi route. Phân đoạn field data theo page/device/network và kết hợp trace để tìm cause.

</details>

<details>
  <summary>Q2: Minification và Bundling (JS/CSS) hoạt động như thế nào?</summary>
  
  **Trả lời:**

- **Minification:** Xóa khoảng trắng, comment, rút ngắn tên biến để giảm dung lượng file.
- **Bundling:** Gộp nhiều file nhỏ thành 1 file lớn để giảm số lượng request HTTP.

</details>

<details>
  <summary>Q3: Lazy Loading ảnh là gì? Tại sao nên dùng?</summary>
  
  **Trả lời:**
  Lazy-load ảnh ngoài viewport để giảm initial network/decoding work; tránh lazy-load LCP/hero image vì có thể làm chậm nội dung chính. Khai báo width/height hoặc aspect ratio để giảm layout shift; dùng responsive source/sizes theo viewport.
</details>

<details>
  <summary>Q4: Giải thích khái niệm Browser Caching qua Header `Cache-Control`.</summary>
  
  **Trả lời:**
  Cho phép trình duyệt lưu lại các file tĩnh (ảnh, CSS, JS) vào ổ cứng máy người dùng để lần sau không cần tải lại từ server.
</details>

<details>
  <summary>Q5: WebP là gì và tại sao nó tốt hơn JPEG/PNG?</summary>
  
  **Trả lời:**
  WebP hỗ trợ lossy/lossless, alpha và animation trong browser ecosystem rộng. So sánh quality/bytes/encode cost trên asset thật; không có tỷ lệ tiết kiệm cố định so với JPEG/PNG vì phụ thuộc source, encoder và quality.
</details>

<details>
  <summary>Q6: Canonical URL là gì và tại sao cần nó?</summary>
  
  **Trả lời:**
  `rel=canonical` là signal giúp search engine chọn preferred URL trong nhóm duplicate/near-duplicate; không phải directive tuyệt đối và không "tránh bị phạt" tự động. Chọn target crawlable, tương đương nội dung, consistent với internal links/sitemap/redirect; canonical sai hoặc xung đột có thể bị bỏ qua.
</details>

<details>
  <summary>Q7: Schema.org (Structured Data) giúp ích gì cho SEO?</summary>
  
  **Trả lời:**
  Giúp Search Engine hiểu ngữ cảnh nội dung (ví dụ: đây là công thức nấu ăn, đây là sản phẩm có giá X). Giúp hiển thị "Rich Snippets" (sao đánh giá, giá tiền) trên Google.
</details>

<details>
  <summary>Q8: Mobile-First Indexing là gì?</summary>
  
  **Trả lời:**
  Mobile-first indexing nghĩa là Google chủ yếu dùng mobile-rendered content để indexing; đảm bảo content, metadata, robots directives và structured data cần index tương đương giữa mobile/desktop. Responsive design giúp parity nhưng không tự đảm bảo crawl/index.
</details>

<details>
  <summary>Q9: Gzip và Brotli compression khác nhau như thế nào?</summary>
  
  **Trả lời:**
  Cả hai nén representation trước truyền tải. Brotli thường nén text hiệu quả trong nhiều workload nhưng tỷ lệ/CPU phụ thuộc content và quality setting; benchmark latency, CPU và cache variants. Response phải chọn encoding client hỗ trợ và `Vary: Accept-Encoding` phù hợp.
</details>

<details>
  <summary>Q10: Sự khác biệt giữa Internal Link và External Link?</summary>
  
  **Trả lời:**

- Internal: Link tới các trang khác trong cùng domain (giúp bot crawl dễ hơn).
- External: Link từ trang mình ra ngoài hoặc từ trang khác trỏ về (Backlink - cực kỳ quan trọng cho Authority).

</details>

## Nâng cao (Advanced)

<details>
  <summary>Q1: Giải thích cơ chế "Critical Path Rendering" và cách tối ưu.</summary>
  
  **Trả lời:**
  Là chuỗi các bước trình duyệt thực hiện để hiển thị trang: HTML -> DOM -> CSSOM -> Render Tree -> Layout -> Paint.
  **Tối ưu:** Inline CSS quan trọng, trì hoãn JS không cần thiết, dùng `font-display: swap`.
</details>

<details>
  <summary>Q2: Preload, Prefetch, và Preconnect khác nhau như thế nào?</summary>
  
  **Trả lời:**

- **Preload:** Load tài nguyên cần thiết cho trang hiện tại ngay lập tức.
- **Prefetch:** Load tài nguyên có thể dùng ở trang tiếp theo.
- **Preconnect:** Thiết lập kết nối (DNS, TCP, TLS) tới domain khác trước khi cần load dữ liệu.

</details>

<details>
  <summary>Q3: Cách xử lý Web Fonts để không gây ra Layout Shift (CLS)?</summary>
  
  **Trả lời:**
  Dùng `font-display: swap`, cung cấp size dự phòng khớp với font hệ thống, hoặc dùng font hệ thống cho phần text quan trọng.
</details>

<details>
  <summary>Q4: HTTP/2 Server Push có thực sự hiệu quả không?</summary>
  
  **Trả lời:**
  Server Push có thể gửi resource trước request riêng nhưng khó tránh gửi thừa/cache duplication và support qua browser/CDN/proxy khác nhau; không thiết kế core delivery phụ thuộc capability này nếu chưa verify toàn path. `103 Early Hints` cho phép client bắt đầu preload trước final response nhưng cần chọn đúng critical resources và đo.
</details>

<details>
  <summary>Q5: Phân tích ảnh hưởng của Hydration trong React đối với chỉ số FID/INP.</summary>
  
  **Trả lời:**
  Hydration parse/execute JS và attach handlers; nếu main thread bị chiếm, visual render có thể xuất hiện trước khi interaction sẵn sàng, ảnh hưởng INP. Đo long tasks/interaction traces; giảm JS/hydration scope, defer non-critical work hoặc chọn islands/partial hydration theo framework. Đổi framework không tự chữa bottleneck nếu vẫn tải/execute nhiều code.
</details>

<details>
  <summary>Q6: Làm thế nào để SEO cho Single Page Application (SPA)?</summary>
  
  **Trả lời:**
  SPA có thể được crawl/render tùy bot, resource budget và application behavior. SSR/SSG/prerender cung cấp meaningful initial HTML, cải thiện robustness/perceived load và metadata control, nhưng không bảo đảm indexing/ranking. Dùng canonical URLs, status codes, internal links, hydration parity và monitor crawl/index signals; dynamic rendering là compatibility workaround cần cân nhắc staleness/maintenance.
</details>

<details>
  <summary>Q7: Kỹ thuật Image Sprites còn hữu dụng trong thời đại HTTP/2 không?</summary>
  
  **Trả lời:**
  Ít hữu dụng hơn vì HTTP/2 hỗ trợ multiplexing (nhiều file trên 1 kết nối). Tuy nhiên, sprites vẫn giúp giảm tổng overhead của header và giúp nén hiệu quả hơn với các icon nhỏ.
</details>

<details>
  <summary>Q8: Giải thích về "Budgeting Performance".</summary>
  
  **Trả lời:**
  Đặt ra giới hạn cho các chỉ số (ví dụ: JS bundle < 200KB, LCP < 2.5s). Nếu code mới làm vượt quá budget, CI/CD sẽ báo lỗi.
</details>

<details>
  <summary>Q9: Tối ưu hóa Database cho Performance ở mức Application.</summary>
  
  **Trả lời:**
  Eager loading (fix N+1), chỉ lấy các cột cần thiết (`select('id', 'name')`), sử dụng Database Index đúng cách, caching kết quả query.
</details>

<details>
  <summary>Q10: SSR vs SSG vs ISR (Incremental Static Regeneration)?</summary>
  
  **Trả lời:**
  ISR là giải pháp cân bằng nhất: Trang được generate tĩnh nhưng có thể tự động cập nhật ngầm sau một khoảng thời gian nhất định mà không cần rebuild toàn bộ app.
</details>

## Kiến trúc sư (Architect)

<details>
  <summary>Q1: Thiết kế chiến lược Caching đa tầng cho một trang tin tức lớn.</summary>
  
  **Trả lời:**

  1. **CDN:** Cache HTML tĩnh và ảnh tại Edge.
  2. **Reverse Proxy (Varnish/Nginx):** Cache toàn bộ trang cho người dùng chưa login.
  3. **Application Cache (Redis):** Cache kết quả query và fragment HTML.
  4. **Browser Cache:** Cache file tĩnh lâu dài.

</details>

<details>
  <summary>Q2: Làm thế nào để scale Performance cho hệ thống có hàng triệu sản phẩm và Search liên tục?</summary>
  
  **Trả lời:**
  Dùng Search Engine chuyên dụng như **Elasticsearch** hoặc **Algolia**. Sử dụng kiến trúc **CQRS**: tách biệt Database ghi (MySQL) và Database đọc (Elasticsearch).
</details>

<details>
  <summary>Q3: Giải thích về "Edge Computing" (Cloudflare Workers) và ứng dụng trong tối ưu Performance.</summary>
  
  **Trả lời:**
  Chạy code JS ngay tại server CDN. Ứng dụng: A/B Testing, nén ảnh theo thiết bị, cá nhân hóa nội dung mà không cần quay về server gốc (Origin).
</details>

<details>
  <summary>Q4: Thiết kế hệ thống tự động tối ưu hóa hình ảnh (Image Processing Pipeline).</summary>
  
  **Trả lời:**
  User upload -> Lambda function/Worker -> Resize nhiều kích thước -> Nén WebP/Avif -> Lưu S3 -> Phân phối qua CloudFront. Dùng thư viện như Sharp hoặc công cụ Cloudinary.
</details>

<details>
  <summary>Q5: Phân tích sự khác biệt giữa Page Speed (Lab Data) và User Experience (Field Data).</summary>
  
  **Trả lời:**
  Lab Data (Lighthouse): Chạy trong môi trường giả lập lý tưởng. Field Data (CrUX): Dữ liệu thực tế từ hàng triệu người dùng thật với thiết bị và mạng khác nhau. Field Data mới là yếu tố Google dùng để xếp hạng.
</details>

<details>
  <summary>Q6: Thiết kế kiến trúc "Resilient Asset Delivery".</summary>
  
  **Trả lời:**
  Dùng Multi-CDN để tránh trường hợp 1 nhà cung cấp sập. Tự động chuyển đổi URL sang CDN dự phòng nếu phát hiện lỗi.
</details>

<details>
  <summary>Q7: Tối ưu hóa Third-party Scripts (GTM, Facebook Pixel) để không làm hỏng Page Speed.</summary>
  
  **Trả lời:**
  Dùng `defer` hoặc `async`, giới hạn số lượng script, sử dụng **Partytown** để chạy các script này trong Web Worker (tách khỏi Main Thread).
</details>

<details>
  <summary>Q8: Làm thế nào để duy trì SEO khi migrate một website từ PHP cũ sang Next.js?</summary>
  
  **Trả lời:**
  Map 1-1 tất cả URL cũ sang mới qua 301 Redirect. Đảm bảo cấu trúc Heading và Meta không đổi. Kiểm tra kỹ Search Console để phát hiện lỗi 404 sau khi chuyển đổi.
</details>

<details>
  <summary>Q9: Phân tích hiệu quả của "Island Architecture" (Astro) so với Traditional SPA.</summary>
  
  **Trả lời:**
  Astro gửi 0KB JS mặc định. Chỉ các "Island" nào cần tương tác mới được gửi JS. Giúp đạt điểm Lighthouse 100/100 cực kỳ dễ dàng.
</details>

<details>
  <summary>Q10: Thiết kế hệ thống Dashboard theo dõi Core Web Vitals realtime.</summary>
  
  **Trả lời:**
  Dùng thư viện `web-vitals` gửi dữ liệu từ browser về một Logging Service (như Datadog hoặc tự xây bằng InfluxDB + Grafana). Cảnh báo khi CLS hoặc LCP tăng đột biến sau một bản deploy.
</details>

## Tình huống thực tế (Practical Scenarios)

<details>
  <summary>S1: Điểm Lighthouse của trang chủ chỉ đạt 40/100. Các bước đầu tiên bạn sẽ làm?</summary>
  
  **Xử lý:** 1. Xem mục "Opportunities". 2. Nén ảnh. 3. Bật nén Gzip/Brotli. 4. Xóa các JS/CSS không dùng. 5. Kiểm tra thời gian phản hồi server (TTFB).
</details>

<details>
  <summary>S2: Sau khi thêm banner quảng cáo mới, chỉ số CLS bị đỏ lòm. Cách khắc phục?</summary>
  
  **Xử lý:** Đặt kích thước cố định (`width`, `height`) cho vùng chứa quảng cáo. Dùng `aspect-ratio` CSS để trình duyệt giữ chỗ trước khi ảnh quảng cáo load xong.
</details>

## Nên biết

- Sự khác biệt giữa LCP, FID, CLS.
- Cách hoạt động của Browser Cache.
- Tầm quan trọng của thẻ Canonical.

## Lưu ý

- Sử dụng quá nhiều font chữ khác nhau (gây chậm trang).
- Chèn các script quảng cáo trực tiếp vào `<head>` mà không dùng `async/defer`.
- Bỏ qua dung lượng ảnh trên Mobile.

## Mẹo và thủ thuật

- Luôn kiểm tra trang web trên mạng "Slow 3G" để thấy nỗi đau của người dùng.
- Dùng `purgecss` để tự động xóa bỏ toàn bộ CSS thừa không được sử dụng trong codebase.
