---
title: "API throttling và signed URL: quota, scope và threat model"
excerpt: "Thiết kế rate limit phân tán và link có chữ ký với giới hạn thời gian, quyền truy cập, cache và khả năng thu hồi."
date: 2026-04-18
category: API
image: /prezet/img/ogimages/blogs-api-throttling-signed-urls.webp
tags: [api, security, rate-limiting, signed-urls]
---

Rate limiting và signed URL giải quyết hai vấn đề khác nhau: quota giới hạn tốc độ/khối lượng thao tác; chữ ký phát hiện URL bị sửa và có thể ràng buộc tài nguyên/thời hạn. Chữ ký hợp lệ không tự chứng minh người dùng còn được quyền truy cập, và rate limit không thay authorization.

## Thiết kế quota

Chọn key theo threat model: user/account cho quota nghiệp vụ, IP cho abuse trước authentication, tenant/API key cho giới hạn hợp đồng. Có thể phối hợp nhiều limiter. IP chịu NAT/proxy và chỉ đáng tin khi reverse proxy được cấu hình trusted đúng; không lấy header do client tự gửi làm danh tính đáng tin.

Limiter phân tán cần shared atomic store hoặc primitive tương đương để nhiều app instance cùng thấy quota. In-memory/file limiter trên từng node tạo nhiều quota riêng và có thể bị reset khi restart. Redis là lựa chọn thường gặp, nhưng consistency, eviction, outage và atomicity phụ thuộc cách triển khai. Không có fallback in-memory “trong suốt”: fallback có thể mở rộng quota tổng theo số node hoặc tạo bất đồng nhất; chọn fail-open/fail-closed theo mức độ nhạy cảm và có observability.

Trả `429 Too Many Requests`, cân nhắc `Retry-After` và giới hạn cả burst lẫn sustained rate. Đo false positive, key cardinality và chi phí Redis; rate limit login/payment/export nên khác nhau theo rủi ro và khả năng downstream.

## Signed URL

Chữ ký bảo vệ tính toàn vẹn của các tham số được ký; thời hạn hết hạn giới hạn cửa sổ sử dụng nhưng không thu hồi URL tức thời. Ai có URL có thể dùng nó trong phạm vi quyền được cấp, nên tránh ghi URL vào log/referrer, đặt TTL ngắn, giới hạn method/resource và yêu cầu authorization bổ sung nếu nội dung cần danh tính.

Laravel signed route có thể kiểm tra signature và expiration bằng middleware/URL validation theo API framework. Khi tạo URL, canonicalization phải nhất quán; query parameter được thêm sau khi ký có thể làm chữ ký không hợp lệ, trừ các parameter được cho phép bỏ qua một cách tường minh. Token reset password/email verification còn cần ràng buộc user, mục đích, nonce hoặc trạng thái tiêu thụ một lần ở tầng domain; signed URL thuần không tự đảm bảo one-time use.

Với file trên object storage, presigned URL thường được xác thực bởi storage provider và chịu policy/TTL riêng. Không giả định thu hồi tức thời nếu URL đã phát; có thể dùng proxy authorization hoặc revoke credential/policy tùy hệ thống. Kiểm tra expiration, clock skew, method, resource và quyền ở cả luồng thành công lẫn bị sửa URL.
