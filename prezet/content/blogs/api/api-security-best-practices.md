---
title: "API Security: Bảo mật và Kiểm soát tải"
excerpt: Bảo mật API với Sanctum, cơ chế Rate Limiting, CORS và phòng chống tấn công API.
date: 2026-04-18
category: API
image: /prezet/img/ogimages/blogs-api-api-security-best-practices.webp
tags: [api, security, sanctum, rate-limiting]
---

## 1. Authentication

- **Sanctum (SPA/Mobile):** Dùng `Stateful session` cho web (cookie) và `API Token` cho mobile.
- **Passport (OAuth2):** Cho các hệ thống phức tạp, cho phép bên thứ 3 cấp quyền (Scopes).

## 2. Bảo mật & Rate Limiting

- **CORS:** Cấu hình đúng `cors.php` để chỉ cho phép domain tin cậy gọi API.
- **Rate Limiting:** Sử dụng `RateLimiter` của Laravel để chống DoS và brute-force.

```php
RateLimiter::for('api', function (Request $request) {
    return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
});
```

## 3. Câu hỏi nhanh

**Q: Sự khác biệt giữa Authentication và Authorization?**
**A:** Authentication (bạn là ai? - Token, Password). Authorization (bạn được làm gì? - Policies, Gates).
**Q: Tại sao phải dùng Hashing cho API Tokens?**
**A:** Giống như mật khẩu, API Token nếu lưu dạng thô (plain text) trong DB sẽ cực kỳ nguy hiểm. Laravel Sanctum băm token bằng `SHA-256` trước khi lưu vào DB.

## Thực hành và giới hạn

Bảo mật API là nhiều lớp: validate input, xác thực, phân quyền theo resource, rate limit, log an toàn và giới hạn dữ liệu trả về. Sanctum hay JWT chỉ giải quyết một phần identity, không thay thế authorization.

Mỗi endpoint nên có test cho token thiếu/hết hạn, user đúng token nhưng sai quyền, input quá lớn và rate limit. Không log token, password hoặc dữ liệu cá nhân trong exception context.
