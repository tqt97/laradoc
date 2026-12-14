---
title: "Technical SEO Checklist: Những yếu tố kỹ thuật không thể bỏ qua"
excerpt: "Đảm bảo website của bạn được Google lập chỉ mục chính xác và hiệu quả nhất với danh sách kiểm tra SEO kỹ thuật toàn diện."
date: "2026-04-27"
image: "/prezet/img/ogimages/blogs-features-seo.webp"
tags: ["seo", "technical", "web"]
category: seo
---

## Bắt đầu từ crawl, index và canonical

Kiểm tra theo URL thật sau deploy, không chỉ file cấu hình. `robots.txt` điều khiển crawl, không phải access control và không bảo đảm URL bị loại khỏi index. Trang cần loại index phải cho crawler đọc directive `noindex`; không chặn chính URL đó bằng robots. Sitemap chỉ liệt kê URL canonical, có thể index và trả status phù hợp; gửi sitemap giúp discovery nhưng không bảo đảm crawl/index.

Với mỗi template, kiểm response status, title/description, canonical tự tham chiếu, robots meta/header, hreflang nếu có, internal links và nội dung render. Dùng Search Console URL Inspection hoặc crawler để so sánh HTML server với rendered page. Tránh canonical tất cả filter/pagination về một URL nếu mỗi URL đại diện nội dung khác.

## URL, redirect và lỗi vận hành

URL ổn định, nhất quán về host/protocol/trailing slash và không tạo vô hạn tổ hợp query. Khi đổi URL, redirect trực tiếp sang URL thay thế gần nhất, cập nhật internal links, canonical và sitemap. 301/308 phù hợp cho chuyển đổi bền vững; 302/307 cho tạm thời theo semantics. Không redirect mọi URL đã xóa về homepage: trả 404/410 khi không có tương đương. Redirect không bảo đảm giữ nguyên toàn bộ tín hiệu xếp hạng.

Theo dõi 5xx, redirect chain/loop, soft 404, orphan pages, duplicate canonical và crawl trap từ filter/search. Chỉ số “found but not indexed” cần phân tích chất lượng/nội dung và tín hiệu, không thể chữa bằng tăng crawl budget cho mọi site.

## Structured data và HTTPS

JSON-LD phải khớp nội dung nhìn thấy và loại entity thực tế. Structured data giúp máy hiểu entity/quan hệ nhưng không bảo đảm rich result; chỉ khai báo type đủ điều kiện và validate lỗi trước publish. Không gắn review/FAQ markup để xin hiển thị khi trang không đáp ứng policy/eligibility.

HTTPS bảo vệ kết nối và là tín hiệu xếp hạng nhẹ, nhưng không thay nội dung hữu ích hay indexability. Kiểm chứng certificate chain/expiry, redirect HTTP→HTTPS, mixed content, canonical và sitemap đều dùng HTTPS.

## Checklist phát hành

- [ ] URL mới trả status đúng, được link nội bộ và có canonical phù hợp.
- [ ] robots/noindex không vô tình chặn hoặc cho index staging/private content.
- [ ] Sitemap chỉ chứa URL canonical, status 200 và thời điểm cập nhật có ý nghĩa.
- [ ] Redirect không loop, không chain dài, không đưa trang không tương đương về homepage.
- [ ] Structured data validate và phản ánh nội dung thật; không kỳ vọng rich result được bảo đảm.
- [ ] Search Console/crawler theo dõi sau deploy và có owner xử lý lỗi.
