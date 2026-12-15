---
title: "JWT Security: xác thực token đúng protocol và threat model"
excerpt: "Khóa algorithm, issuer, audience, thời hạn và token purpose; thiết kế rotation, revocation và storage theo kiến trúc thực tế."
date: 2026-04-18
category: Security
image: /prezet/img/ogimages/blogs-security-jwt-security-pitfalls.webp
tags: [security, jwt, authentication, oauth, web-security]
---

JWT là định dạng token, không phải một chiến lược authentication hoàn chỉnh. JWS thường cung cấp integrity/authenticity, không che giấu payload; JWE là dạng mã hóa riêng. Base64url encoding không phải encryption. Trước khi chọn JWT, xác định ai phát hành, ai verify, token dùng ở đâu và cần thu hồi nhanh tới mức nào.

## Verification là policy, không phải decode

Resource server phải dùng thư viện đã được duy trì và cấu hình verification policy từ trust configuration phía server. Không chọn thuật toán chỉ dựa trên header `alg` do token gửi. Allowlist algorithm/key type; ràng buộc key với algorithm; verify signature trước khi tin claims. `alg:none` là ví dụ lịch sử về cấu hình sai, nhưng không nên mô tả như thể thư viện hiện đại mặc định chấp nhận nó.

Sau chữ ký, kiểm tra claims theo contract: `iss` đúng issuer, `aud` chứa đúng resource server, `exp` chưa hết hạn, `nbf` đã hiệu lực nếu dùng, và subject/client phù hợp. `iat` chỉ là thời điểm phát hành; tự nó không chứng minh token hợp lệ hoặc mới. Giới hạn clock skew có chủ đích. Ràng buộc `typ`/token purpose nếu cùng hệ thống có nhiều loại JWT để tránh dùng nhầm ID token, access token hoặc token reset cho endpoint khác.

## Key lifecycle và thuật toán

HS256 dùng shared secret: mọi verifier có key đều có khả năng ký token, nên phạm vi tin cậy rộng. RS256/ES256 tách private signing key khỏi public verifier key, hữu ích khi nhiều service cần verify; đổi lại cần quản lý key ID, JWKS/cache, rotation và fallback khi key cũ còn token sống. Không có thuật toán “an toàn hơn cho mọi hệ thống”; chọn từ protocol, thư viện/provider hỗ trợ và mô hình phân phối key.

Khi rotate, phát hành bằng key mới nhưng giữ verify key cũ trong khoảng token hợp lệ tối đa cộng clock skew và propagation delay. Emergency compromise cần quy trình revoke key, invalidate token liên quan và xác định tác động outage. Không lưu secret/private key trong source control hoặc image; giới hạn quyền đọc và audit access.

## Revocation, storage và replay

JWT ngắn hạn giảm cửa sổ rủi ro nhưng không cung cấp thu hồi tức thời. Blacklist theo `jti`/digest tới thời điểm hết hạn, token version hoặc introspection có thể tạo trạng thái server-side; lựa chọn phụ thuộc latency, số service và yêu cầu revoke. Refresh token thường cần lưu/rotate có phát hiện reuse, revoke theo session/device và bảo vệ như credential dài hạn.

Browser storage có trade-off: cookie `HttpOnly`, `Secure`, `SameSite` giảm khả năng đọc token bằng JavaScript nhưng cookie tự gửi theo request nên cần thiết kế CSRF/origin; local storage dễ truy cập bằng script bị XSS. Không đưa bearer token vào URL vì có thể lộ qua history, logs và referrer. JWT vẫn có thể bị replay nếu bị đánh cắp; TLS, audience/scope hẹp, expiry ngắn, rotation và kiểm soát phía client giảm rủi ro nhưng không xóa nó.

Với một ứng dụng web cùng domain, session cookie opaque có thể đơn giản hơn và cho phép revoke tập trung. Dùng JWT khi cần interoperability hoặc phân phối verification phù hợp, không chỉ vì nhãn “stateless”. Test signature sai, key/algorithm không khớp, issuer/audience sai, hết hạn, token purpose nhầm, key rotation, refresh reuse và quyền revoke theo session.

## Tách access token khỏi refresh token

Access token nên có audience và scope hẹp theo resource server, thời hạn phù hợp với độ nhạy của thao tác, và không mang dữ liệu cá nhân không cần thiết. Mọi claim trong JWS có thể đọc được bởi người giữ token; chữ ký bảo vệ tính toàn vẹn chứ không mã hóa nội dung. Authorization vẫn phải kiểm tra quyền hiện tại ở resource server khi quyền có thể bị thu hồi trước khi token hết hạn.

Refresh token có vòng đời dài và giá trị như credential. Một thiết kế rotation thường lưu trạng thái phiên/token family ở server: mỗi lần đổi, vô hiệu hóa token cũ và phát token mới trong cùng một thao tác có kiểm soát. Nếu token cũ xuất hiện lại, có thể đó là reuse sau khi bị đánh cắp; revoke cả family hoặc yêu cầu đăng nhập lại theo threat model. Xử lý retry đồng thời từ client cần được định nghĩa để request hợp lệ không tự làm mất phiên, nhưng không được cho phép token cũ dùng lại vô hạn.

## Kịch bản rotation và xác minh

Với signing key bình thường, phát hành bằng key mới trước, phân phối verify key tới mọi consumer, rồi duy trì key cũ ít nhất bằng tuổi thọ token tối đa cộng clock skew và độ trễ cập nhật cache/JWKS. Sau cửa sổ đó mới gỡ key cũ. Khi key bị lộ, thời gian chờ này không còn phù hợp: thu hồi khẩn cấp có thể làm token hợp lệ bị từ chối, nên cần chấp nhận tác động đăng nhập lại và có kế hoạch thông báo/khôi phục.

Kiểm thử theo ma trận issuer × audience × purpose × trạng thái key thay vì chỉ kiểm một token hợp lệ. Bao gồm key ID không biết, chữ ký bị sửa, clock lệch, token refresh gửi tới API resource, refresh replay đồng thời và verifier cache key cũ quá lâu. Log lý do từ chối ở dạng mã sự kiện, không ghi bearer token hoặc toàn bộ claims vào log.
