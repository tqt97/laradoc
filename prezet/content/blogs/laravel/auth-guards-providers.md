---
title: "Laravel Authentication: Guard, Provider và request identity"
excerpt: "Tách cơ chế xác thực mỗi request khỏi cách truy xuất user; chọn guard theo client/session và provider theo nguồn identity."
date: 2026-04-18
category: Laravel
image: /prezet/img/ogimages/blogs-laravel-auth-guards-providers.webp
tags: [laravel, auth, guards, providers, security]
---

Guard trả lời “request hiện tại được xác thực bằng cơ chế nào?”; user provider trả lời “lấy/đối chiếu user từ nguồn nào?”. Guard không tự quyết định quyền nghiệp vụ; Gate/Policy kiểm authorization sau khi identity được xác lập. Session guard thường giữ user qua session cookie; token guard đọc credential theo protocol; Sanctum/Passport là các giải pháp có guard/token behavior riêng, không đồng nhất với provider.

## Luồng resolve identity

Route/middleware chọn guard theo cấu hình hoặc request context. Guard lấy credential từ session/header/token, rồi provider có thể retrieve user theo identifier hoặc validate credentials theo contract. Sau đó request có authenticated principal để controller/policy sử dụng. Nếu route dùng guard sai, cùng request có thể authenticated khác actor hoặc bị coi guest.

Provider có thể dùng Eloquent/database provider hoặc custom source. Nhiều guard có thể cùng dùng một provider; nhiều provider không bắt buộc phải có nhiều bảng. Chỉ tách admin/user table khi domain, lifecycle, credential policy hoặc isolation yêu cầu, không vì “mỗi loại user cần một guard” như luật.

## Chọn và vận hành

- Web browser cùng domain thường phù hợp session/cookie với CSRF strategy.
- API/mobile cần token format, expiry, audience/scope, revoke và storage policy cụ thể; “stateless” không tự làm token an toàn.
- Gateway identity chỉ đáng tin nếu network boundary xác thực gateway, header bị strip/overwrite ở edge và service không thể truy cập trực tiếp bỏ qua gateway.
- Custom guard/provider cần contract cho invalid/expired credential, disabled user, password rotation và timeout khi identity source ngoài lỗi.

`Auth::user()`/`Auth::guard(name)->user()` lấy identity theo guard; guard mặc định và route middleware có thể khác nhau. Không gọi global auth rồi mặc định đó luôn là guard đúng ở multi-guard app. Gắn guard rõ trên route/service boundary và test unauthenticated, credential sai, disabled user, guard mismatch, provider outage và user bị xóa.

Authentication xác nhận identity; authorization quyết định actor được làm gì với resource. Mỗi endpoint/job/export vẫn phải enforce policy ở đúng boundary, kể cả khi UI đã ẩn thao tác.
