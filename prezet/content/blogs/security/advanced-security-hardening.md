---
title: "Web Security Hardening: CSP, session và rollout an toàn"
excerpt: "Thiết kế security headers như defense in depth, tránh khóa nhầm người dùng và kiểm chứng chúng theo threat model của ứng dụng."
date: 2026-04-18
category: Security
image: /prezet/img/ogimages/blogs-security-advanced-security-hardening.webp
tags: [security, owasp, hardening, web-security]
---

Security header giảm một số lớp rủi ro trên browser; chúng không thay thế output encoding, authorization, dependency patching hay kiểm soát server-side. Trước khi bật policy, xác định asset origin, luồng login, subdomain, iframe integration và rollback cần có.

## Content Security Policy theo report-first rollout

CSP giới hạn nguồn mà browser có thể tải/thực thi theo policy, giúp giảm impact của một số XSS nhưng không “chặn đứng mọi XSS”. Bắt đầu với `Content-Security-Policy-Report-Only` để thu violation, xử lý script/style inline hợp lệ bằng nonce/hash và bỏ `unsafe-inline` nếu ứng dụng cho phép. Nonce phải khó đoán, sinh theo response và không tái dùng giữa response cache sai cách. Không thêm domain wildcard cho hết lỗi report vì sẽ mở rộng trust boundary.

Sau khi policy ổn định, bật enforcement từng route/template và theo dõi lỗi resource. Report endpoint cần rate limit/redact để không trở thành nơi nhận payload tùy ý vô hạn. CSP script policy không sửa lỗi HTML escaping hoặc DOM sink nguy hiểm trong code.

## HSTS và HTTPS

HSTS yêu cầu browser đã ghi nhận policy dùng HTTPS cho các lần truy cập sau. Bắt đầu với host phù hợp và `max-age` có thể rollback; chỉ thêm `includeSubDomains` khi mọi subdomain đều sẵn sàng HTTPS. Preload là cam kết triển khai rộng, không phải một flag vô hại: kiểm tra subdomain, certificate issuance, redirect và quy trình gỡ preload trước khi opt-in.

HSTS không bảo vệ lần truy cập đầu tiên trước khi policy được nhận (trừ khi domain nằm trong preload list), không sửa mixed content hoặc TLS configuration sai. Redirect HTTP→HTTPS, secure cookie, certificate renewal và monitoring expiry vẫn cần thiết.

## Cookie và session lifecycle

Session cookie nên có `Secure`, `HttpOnly`, `SameSite` phù hợp luồng đăng nhập và scope `Path/Domain` tối thiểu. `HttpOnly` giảm khả năng JavaScript đọc cookie nhưng không ngăn XSS thực hiện request thay người dùng; SameSite không thay authorization/CSRF strategy cho mọi browser flow.

Regenerate session ID sau khi xác thực hoặc đổi quyền nhạy cảm để giảm session fixation. Khi logout/password change, invalidate session theo policy; nếu dùng persistent token, thu hồi token đó riêng. Kiểm session store TTL, rotation, concurrent session và behavior khi backend cache unavailable.

## Clickjacking, error handling và debug

Chọn `frame-ancestors` trong CSP để kiểm soát embedding; `X-Frame-Options` có thể hỗ trợ browser cũ theo policy. Không dùng `DENY` nếu sản phẩm hợp lệ cần được nhúng. Production không trả exception trace/SQL/config cho client; giữ correlation ID và log server-side đã redact. `APP_DEBUG=false` là điều kiện cấu hình cần kiểm tra trên artifact đang chạy, không chỉ trong file `.env` local.

## Verification matrix

- Header đúng ở route HTML/API, redirect và error response.
- CSP report-only không còn nguồn ngoài dự kiến; enforcement không phá login, payment redirect hoặc asset cần thiết.
- Session ID đổi sau login; cookie flags đúng qua HTTPS/reverse proxy.
- Các luồng iframe được allowlist rõ; route không cần embed bị chặn.
- Staging đo được expiry/rollback HSTS; không bật includeSubDomains/preload trước khi inventory subdomain.
- Error response không lộ stack trace và log không chứa cookie, token hoặc secret.
