---
title: "API Security: Bảo mật và Kiểm soát tải"
excerpt: "Bảo mật API với Sanctum, cơ chế Rate Limiting, CORS và phòng chống tấn công API."
date: 2026-04-18
category: API
image: /prezet/img/ogimages/blogs-api-api-security-best-practices.webp
tags: [api, security, sanctum, rate-limiting]
---

## Bắt đầu từ threat model của endpoint

Với mỗi route, ghi rõ principal, resource owner, hành động, trust boundary và dữ liệu được trả. Authentication xác định principal; authorization phải kiểm tra quyền trên đúng resource/tenant ở mỗi request. Có token hợp lệ không đồng nghĩa được xem `order_id` bất kỳ. CORS chỉ điều khiển browser cross-origin access, không xác thực caller và không chặn server-to-server request.

Sanctum phù hợp với first-party SPA dùng session/cookie hoặc personal access token theo mô hình sản phẩm. OAuth server cần grant/scopes và lifecycle cho bên thứ ba thì đánh giá Passport hoặc provider phù hợp; không chọn JWT chỉ vì API là mobile.

## Rate limit theo tài nguyên cần bảo vệ

Một policy duy nhất `60/minute` không bảo vệ mọi endpoint. Login/reset cần giới hạn theo account identifier đã chuẩn hóa kết hợp IP/device signal; API quota có thể theo token/client/tenant; thao tác đắt cần concurrency hoặc cost limit. IP chia sẻ sau NAT tạo false positive và IP do proxy cung cấp chỉ đáng tin nếu trusted proxy chain được cấu hình đúng.

```php
RateLimiter::for('api-expensive', function (Request $request) {
    $principal = $request->user();
    $key = $principal
        ? 'user:'.$principal->getAuthIdentifier()
        : 'ip:'.$request->ip();

    return Limit::perMinute(30)->by($key);
});
```

Key này chỉ là ví dụ cho authenticated-user/IP partition; endpoint nhạy cảm có thể cần nhiều limits đồng thời và account/IP controls riêng. Distributed deployment cần shared atomic store. Nếu limiter store lỗi, quyết định fail-open/fail-closed phải dựa trên tác động: login brute force có thể fail-closed, còn read-only public route có thể dùng degraded policy. Fallback in-memory không tạo quota toàn cụm.

## Kiểm soát input, output và lộ dữ liệu

Validate shape, range, enum, payload size và content type ở boundary; dùng parameter binding cho SQL values nhưng allowlist identifier động. Trả field tối thiểu qua Resource/DTO, không serialize model tùy tiện. Error response không để lộ stack trace, SQL, internal host hoặc secret. Log request ID, principal ID cần thiết và outcome; redact token, password, session cookie và dữ liệu cá nhân.

## Bộ ca kiểm tra bảo mật

- Không token, token invalid/expired/revoked.
- Principal A truy cập resource của B trong cùng tenant và tenant khác.
- Cùng IP nhiều user, cùng user qua nhiều IP, proxy header giả mạo.
- Vượt từng limit, nhiều limit đồng thời, limiter backend unavailable.
- Input quá lớn/không đúng schema và response không lộ field nội bộ.

Sanctum lưu hash của personal access token thay vì raw token; đây không thay thế việc giới hạn quyền, expiry/revocation policy, bảo vệ token lúc cấp phát và không ghi token vào log.
