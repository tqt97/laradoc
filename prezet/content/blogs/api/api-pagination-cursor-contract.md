---
title: "API Cursor Pagination: keyset, thứ tự ổn định và dữ liệu thay đổi"
excerpt: "Thiết kế cursor pagination an toàn từ sort key, index và token integrity đến insert/update giữa các trang và consistency contract."
date: 2026-12-15
category: API
image: /prezet/img/ogimages/blogs-api-api-optimization-tips.webp
tags: [api, pagination, cursor, database, consistency]
---

Cursor pagination không chỉ thay `page=1000` bằng một token. Nó định nghĩa cách API tiếp tục một traversal trên tập dữ liệu có thứ tự, có thể thay đổi, dưới một authorization scope. Muốn tránh bỏ sót/trùng record, thứ tự phải xác định duy nhất và truy vấn phải tiếp tục đúng sau tuple cuối của trang trước.

## Dùng keyset trên thứ tự toàn phần

Giả sử feed được sắp mới nhất trước theo `created_at`, nhưng nhiều record có cùng timestamp. Chỉ dùng timestamp làm cursor không xác định vị trí trong nhóm đồng hạng. Thêm khóa duy nhất `id` làm tie-breaker:

```sql
SELECT id, created_at, title
FROM posts
WHERE tenant_id = :tenant_id
  AND status = :status
  AND (
      created_at < :last_created_at
      OR (created_at = :last_created_at AND id < :last_id)
  )
ORDER BY created_at DESC, id DESC
LIMIT :page_size_plus_one;
```

Trang đầu bỏ điều kiện cursor. Lấy `page_size + 1` hàng để biết còn trang kế tiếp; chỉ trả `page_size` hàng và tạo cursor từ **hàng cuối được trả**, không phải hàng lookahead. Với filter bằng nhau, index ứng viên thường đặt filter trước sort keys, ví dụ `(tenant_id, status, created_at, id)`; hướng index, selectivity và query planner phụ thuộc engine. Kiểm `EXPLAIN` cùng số rows examined và latency trên dữ liệu thật.

Quy tắc tiếp tục phải đảo đúng cho ascending order. Nếu sort gồm nhiều cột, NULL, collation hoặc expression, cursor phải chứa đủ giá trị đã chuẩn hóa và predicate continuation phải mô phỏng chính xác thứ tự DB. Thứ tự không toàn phần, sort key thay đổi giữa các lần đọc hoặc tie-breaker không unique đều có thể tạo record trùng/bị bỏ. Join một-nhiều cũng có thể nhân một resource thành nhiều dòng; paginate resource identity sau khi xác định đúng cardinality, không đặt cursor tùy tiện trên joined rows.

## Cursor là token của query contract

Token nên mã hóa phiên bản cursor, sort tuple và query dimensions cần giữ nguyên như filter/sort. Encode Base64 chỉ làm token khó đọc hơn một chút; nó không chống sửa. Nếu client không được đổi cursor fields, ký payload bằng HMAC và so chữ ký constant-time. Ký không mã hóa: không đưa secret hoặc dữ liệu nhạy cảm vào token. Có thể thêm expiry khi schema/contract đổi nhanh, nhưng expiry không thay authorization.

Server vẫn phải lấy tenant/principal từ identity đã xác thực và kiểm quyền mỗi request. Không tin `tenant_id` trong cursor như bằng chứng quyền. Nếu cursor được bind với filter, canonicalize filter trước khi ký; nếu client đổi filter, trả lỗi cursor không tương thích hoặc bắt đầu traversal mới theo contract. Giới hạn page size ở server, kiểm kiểu/range cursor và trả lỗi client ổn định cho token sai/hết hạn.

Cursor không nhất thiết là snapshot. Nếu insert mới có sort key nằm trước cursor hiện tại, các trang tiếp theo thường không thấy record mới; đây thường là hành vi chấp nhận được cho feed. Nếu sort key của record có thể đổi, record có thể di chuyển qua ranh cursor gây lặp hoặc bỏ sót. Delete làm kết quả ngắn hơn. Một `as_of` cutoff giảm một số thay đổi nhưng không tạo snapshot đầy đủ khi filter hoặc sort fields còn mutable. Export cần một tập nhất quán tại một thời điểm nên dùng transaction snapshot phù hợp, materialized ID set hoặc job tạo artifact; đừng hứa snapshot chỉ từ cursor.

## Offset vẫn có chỗ dùng

Offset pagination dễ nhảy tới trang bất kỳ và hiển thị tổng trang, nhưng chi phí lớn ở offset sâu phụ thuộc DB/index; insert/delete trước offset cũng làm dịch vị trí. Keyset phù hợp khi đi tuần tự theo thứ tự và có sort key/index hỗ trợ, nhưng không hỗ trợ nhảy trang tùy ý tự nhiên. Nếu UI bắt buộc `page=37`, offset hoặc một index/materialization riêng có thể là contract phù hợp hơn.

Không tính `COUNT(*)` trên mọi request chỉ để trả `total` nếu count đắt hoặc không cần thiết. Có thể trả `has_more` dựa trên lookahead và `next_cursor`; nếu total là yêu cầu sản phẩm, đo/định nghĩa freshness của count riêng. Cursor opaque giúp API tiến hóa nhưng vẫn cần versioning và quy tắc client khởi tạo lại traversal khi token không còn tương thích.

## Ma trận kiểm chứng

Kiểm trang rỗng, trang cuối, đúng `page_size`, timestamp trùng, ID biên, filter đổi, sort đổi, cursor bị sửa, cursor thuộc version cũ và tenant khác. Tạo insert/delete/update sort key giữa hai request rồi xác nhận hành vi đúng với consistency contract đã công bố. So danh sách ID qua toàn traversal: không lặp và không bỏ record trong fixture bất biến; đồng thời kiểm execution plan, index usage, rows examined và latency ở offset sâu tương ứng.

Xem [API Performance](/blogs/api/api-optimization-tips) để đặt pagination trong critical path tổng thể và [API Security](/blogs/api/api-security-best-practices) cho authorization theo resource/tenant.
