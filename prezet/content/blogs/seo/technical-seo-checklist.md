---
title: "Technical SEO Checklist: Những yếu tố kỹ thuật không thể bỏ qua"
excerpt: "Chẩn đoán crawl, index, canonical, render JavaScript và URL lifecycle bằng dữ liệu Search Console, response thực và log crawler."
date: "2026-04-27"
image: "/prezet/img/ogimages/blogs-features-seo.webp"
tags: ["seo", "technical", "web"]
category: seo
---

## Bắt đầu từ crawl, index và canonical

Kiểm tra theo URL thật sau deploy, không chỉ file cấu hình. `robots.txt` điều khiển crawl, không phải access control và không bảo đảm URL bị loại khỏi index. Trang cần loại index phải cho crawler đọc directive `noindex`; không chặn chính URL đó bằng robots. Sitemap chỉ liệt kê URL canonical, có thể index và trả status phù hợp; gửi sitemap giúp discovery nhưng không bảo đảm crawl/index.

Với mỗi template, kiểm response status, title/description, canonical tự tham chiếu, robots meta/header, hreflang nếu có, internal links và nội dung render. Dùng Search Console URL Inspection hoặc crawler để so sánh HTML server với rendered page. Tránh canonical tất cả filter/pagination về một URL nếu mỗi URL đại diện nội dung khác.

Phân biệt ba trạng thái thường bị gộp: crawler có thể fetch URL, URL có thể được index, và URL có thể được chọn làm canonical. `robots.txt` chỉ điều phối crawl; `noindex` cần crawler truy cập để đọc; canonical là tín hiệu hợp nhất chứ không phải lệnh bắt buộc. Nếu URL bị chặn crawl đồng thời cần xóa khỏi index, crawler có thể không thấy `noindex`. Với trang cần bảo mật, dùng authentication/authorization, không dùng robots hay `noindex` như access control.

Kiểm HTML response ban đầu và DOM sau render cho template có JavaScript. Nội dung/link quan trọng chỉ xuất hiện sau client fetch có thể phụ thuộc khả năng render, API availability và thời điểm thực thi. Đảm bảo link điều hướng là anchor có `href` crawl được; trạng thái tải lỗi không được trả trang rỗng với 200. Kiểm bằng URL Inspection/rendered HTML trên mẫu URL thực tế thay vì suy từ source component.

## URL, redirect và lỗi vận hành

URL ổn định, nhất quán về host/protocol/trailing slash và không tạo vô hạn tổ hợp query. Khi đổi URL, redirect trực tiếp sang URL thay thế gần nhất, cập nhật internal links, canonical và sitemap. 301/308 phù hợp cho chuyển đổi bền vững; 302/307 cho tạm thời theo semantics. Không redirect mọi URL đã xóa về homepage: trả 404/410 khi không có tương đương. Redirect không bảo đảm giữ nguyên toàn bộ tín hiệu xếp hạng.

Theo dõi 5xx, redirect chain/loop, soft 404, orphan pages, duplicate canonical và crawl trap từ filter/search. Chỉ số “found but not indexed” cần phân tích chất lượng/nội dung và tín hiệu, không thể chữa bằng tăng crawl budget cho mọi site.

Faceted navigation có thể tạo tổ hợp URL gần như vô hạn. Xác định filter nào tạo trang có nhu cầu tìm kiếm và nội dung đủ khác biệt; chuẩn hóa thứ tự query, giới hạn tổ hợp, tránh link nội bộ tới mọi hoán vị và quy định canonical/indexability theo từng lớp. Không blanket-block toàn bộ parameter nếu parameter đó cần crawl để phát hiện sản phẩm hoặc directive; chọn policy dựa trên log crawl, landing page và mục tiêu nội dung.

Khi URL biến mất, quyết định theo tương đương nội dung: 301/308 tới trang thay thế gần nhất nếu người dùng thực sự được phục vụ cùng nhu cầu; 404/410 nếu không có thay thế; giữ 200 nếu nội dung vẫn hữu ích. Redirect hàng loạt về trang chủ tạo trải nghiệm sai và có thể bị xem là soft 404. Lập bản đồ URL cũ → mới, cập nhật link nội bộ/sitemap/canonical, rồi theo dõi crawl log và lỗi sau phát hành.

## Structured data và HTTPS

JSON-LD phải khớp nội dung nhìn thấy và loại entity thực tế. Structured data giúp máy hiểu entity/quan hệ nhưng không bảo đảm rich result; chỉ khai báo type đủ điều kiện và validate lỗi trước publish. Không gắn review/FAQ markup để xin hiển thị khi trang không đáp ứng policy/eligibility.

Hreflang chỉ dùng khi tồn tại các phiên bản ngôn ngữ/khu vực tương ứng; URL phải canonical hợp lệ và các phiên bản cần tham chiếu qua lại nhất quán. Đừng dùng hreflang để thay canonical hoặc chuyển hướng theo IP/language mà chặn người dùng xem phiên bản khác. Với pagination, filter và biến thể sản phẩm, xác định nội dung chính và quan hệ giữa trang trước khi phát sinh markup.

HTTPS bảo vệ kết nối và là tín hiệu xếp hạng nhẹ, nhưng không thay nội dung hữu ích hay indexability. Kiểm chứng certificate chain/expiry, redirect HTTP→HTTPS, mixed content, canonical và sitemap đều dùng HTTPS.

## Checklist phát hành

- [ ] URL mới trả status đúng, được link nội bộ và có canonical phù hợp.
- [ ] robots/noindex không vô tình chặn hoặc cho index staging/private content.
- [ ] Sitemap chỉ chứa URL canonical, status 200 và thời điểm cập nhật có ý nghĩa.
- [ ] Redirect không loop, không chain dài, không đưa trang không tương đương về homepage.
- [ ] Structured data validate và phản ánh nội dung thật; không kỳ vọng rich result được bảo đảm.
- [ ] Search Console/crawler theo dõi sau deploy và có owner xử lý lỗi.

## Điều tra khi index không như kỳ vọng

Chọn URL đại diện theo template, kiểm status và robots directive trong HTTP response, sau đó kiểm canonical đã render, internal link, sitemap, redirect chain và nội dung chính. So sánh URL Inspection với log server để biết crawler có fetch hay không; nếu fetch được nhưng không index, xem duplicate/soft-404, chất lượng và canonical được chọn thay vì chỉ gửi sitemap lại. Theo dõi cohort URL sau mỗi template release để tìm regression có phạm vi, không suy nguyên nhân từ một URL đơn lẻ.
