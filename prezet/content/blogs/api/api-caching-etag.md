---
title: "API Performance: Chiến lược Cache & ETag"
excerpt: "Sử dụng Cache layer để tối ưu API và dùng ETag để client không cần tải lại dữ liệu không thay đổi."
date: 2026-04-18
category: API
image: /prezet/img/ogimages/blogs-api-api-caching-etag.webp
tags: [api, performance, cache, etag, http]
---

## Validator và conditional request

ETag là validator cho một representation cụ thể, không nhất thiết phải là hash của bản ghi DB. Client gửi `If-None-Match`; nếu representation vẫn tương đương theo validator, server có thể trả `304 Not Modified` không kèm body. Với `GET`/`HEAD`, điều này giảm bytes truyền nhưng vẫn có request round trip. So sánh ETag phải tuân theo HTTP validator semantics, bao gồm weak/strong validator khi yêu cầu byte-for-byte hay semantic equivalence.

```http
GET /api/catalog?locale=vi HTTP/1.1
If-None-Match: W/"catalog-v42-vi"
```

```http
HTTP/1.1 304 Not Modified
ETag: W/"catalog-v42-vi"
Cache-Control: private, max-age=0, must-revalidate
```

Client cần giữ representation và metadata cache tương ứng. Server vẫn phải thực hiện đủ công việc để xác định validator; ETag không tự giảm DB/CPU nếu tính hash bằng cách serialize toàn bộ payload mỗi request.

## Chọn policy theo quyền và độ tươi

`Cache-Control: public` cho phép shared cache lưu response; chỉ dùng nếu representation không phụ thuộc credential/cá nhân. Với dữ liệu user-specific, dùng policy phù hợp như `private` hoặc `no-store` theo độ nhạy. `Vary: Authorization` không phải giải pháp mặc định cho cache dữ liệu riêng tư: nó có thể tạo nhiều cache variant nhưng không thay thế kiểm soát cache key và policy an toàn.

Cache key phải bao gồm các dimension ảnh hưởng response: tenant/user, locale, filter, sort, API version và quyền truy cập. Bỏ một dimension có thể trả dữ liệu sai người. Sau write, chọn invalidation/versioning theo consistency requirement; TTL chỉ giới hạn thời gian stale chứ không đảm bảo cập nhật ngay.

## Kiểm chứng và vận hành

Test cache miss, hit, conditional `304`, representation đổi sau write, locale/filter khác nhau, session/token khác nhau và response lỗi. Theo dõi hit ratio, stale window, kích thước key và cost tạo validator. Với endpoint cần dữ liệu realtime, cân nhắc không cache hoặc định nghĩa rõ mức staleness chấp nhận được thay vì mặc định cấm cache theo tên nghiệp vụ.
