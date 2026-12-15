---
title: "API Security: identity, object authorization và trust boundary"
excerpt: "Thiết kế identity, object-level authorization, browser boundary và validation cho API; tách quota thành policy theo threat model."
date: 2026-04-18
category: API
image: /prezet/img/ogimages/blogs-api-api-security-best-practices.webp
tags: [api, security, sanctum, rate-limiting]
---

## Bắt đầu từ threat model của endpoint

Với mỗi route, ghi rõ principal, resource owner, hành động, trust boundary và dữ liệu được trả. Authentication xác định principal; authorization phải kiểm tra quyền trên đúng resource/tenant ở mỗi request. Có token hợp lệ không đồng nghĩa được xem `order_id` bất kỳ. CORS chỉ điều khiển browser cross-origin access, không xác thực caller và không chặn server-to-server request.

Đừng dùng ID khó đoán như hàng rào quyền truy cập. Với `/orders/{id}`, resolve resource trong scope của account đã xác thực hoặc gọi policy trên cả user và model; kiểm tra riêng quyền xem field nhạy cảm nếu response có dữ liệu theo role. OAuth scope thường mô tả nhóm capability ở mức API, không thay quyết định “user này có quyền trên record này không?”.

Sanctum phù hợp với first-party SPA dùng session/cookie hoặc personal access token theo mô hình sản phẩm. OAuth server cần grant/scopes và lifecycle cho bên thứ ba thì đánh giá Passport hoặc provider phù hợp; không chọn JWT chỉ vì API là mobile.

## Browser boundary và quota

CORS chỉ ảnh hưởng browser có áp dụng same-origin policy; nó không chặn caller bằng curl/server và không thay CSRF protection khi credential là cookie tự gửi. First-party SPA dùng session cookie cần cấu hình domain/credentials/CSRF theo đúng origin; bearer token trong header có threat model khác. Không bật wildcard origin cùng credential như cách sửa nhanh lỗi browser.

Quota cần key và failure policy theo rủi ro của từng endpoint. Login/reset có thể phối hợp account đã chuẩn hóa với IP; API contract có thể giới hạn theo principal/client/tenant; export hoặc mutation đắt còn cần giới hạn concurrency/cost. IP sau NAT gây false positive, còn forwarded IP chỉ đáng tin qua trusted proxy chain. Thiết kế thuật toán, atomic store, `429` và `Retry-After` được tách riêng trong [rate limiting và signed URL](/blogs/api/throttling-signed-urls).

## Kiểm soát input, output và lộ dữ liệu

Validate shape, range, enum, payload size và content type ở boundary; dùng parameter binding cho SQL values nhưng allowlist identifier động. Trả field tối thiểu qua Resource/DTO, không serialize model tùy tiện. Error response không để lộ stack trace, SQL, internal host hoặc secret. Log request ID, principal ID cần thiết và outcome; redact token, password, session cookie và dữ liệu cá nhân.

Mass assignment cũng là boundary: chỉ ghi các field đã allowlist sau validation; không chuyển toàn bộ request body vào model/update command. Với webhook, xác minh signature trên raw body theo provider protocol, giới hạn replay bằng timestamp/event ID và xử lý duplicate delivery idempotently. IP allowlist đơn lẻ không chứng minh request webhook hợp lệ nếu source egress có thể thay đổi.

## Bộ ca kiểm tra bảo mật

- Không token, token invalid/expired/revoked.
- Principal A truy cập resource của B trong cùng tenant và tenant khác.
- Cùng IP nhiều user, cùng user qua nhiều IP, proxy header giả mạo.
- Vượt từng limit, nhiều limit đồng thời, limiter backend unavailable.
- Input quá lớn/không đúng schema và response không lộ field nội bộ.

Sanctum lưu hash của personal access token thay vì raw token; đây không thay thế việc giới hạn quyền, expiry/revocation policy, bảo vệ token lúc cấp phát và không ghi token vào log.
