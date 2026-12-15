---
title: "Laravel Middleware: stack order, short-circuit và response unwind"
excerpt: "Theo dõi request/response qua middleware stack; phân biệt global, route, priority và termination theo lifecycle Laravel."
date: 2026-04-18
category: Laravel
image: /prezet/img/ogimages/blogs-laravel-laravel-middleware-mechanics.webp
tags: [laravel, middleware, http, lifecycle]
---

Middleware bao quanh xử lý HTTP và phù hợp cho policy xuyên tuyến như authentication, rate limiting, request normalization, correlation ID hoặc response header. Nó không mặc định là nơi đặt mọi business rule. Mỗi middleware nhận request và continuation; có thể trả response sớm hoặc gọi continuation rồi biến đổi response khi stack unwind.

```php
public function handle(Request $request, Closure $next): Response
{
    $startedAt = hrtime(true);
    $response = $next($request);
    $response->headers->set('X-Request-Duration', (string) (hrtime(true) - $startedAt));
    return $response;
}
```

Ví dụ đơn giản hóa; instrumentation production nên dùng middleware/telemetry đã có, định dạng duration hợp đồng rõ và không leak nội bộ. Nếu middleware không gọi `$next`, controller/inner middleware không chạy. Nếu gọi nó, middleware phía ngoài nhận response khi bên trong đã hoàn tất; exception có thể thoát stack tùy nơi được render.

## Stack, group và thứ tự

Global middleware áp dụng rộng; route middleware gắn theo route/group/alias. Thứ tự quan trọng: middleware cần authenticated user phải chạy sau authentication; binding/resource policy có thể cần route parameter đã resolve; throttling có thể cần user ID hoặc chỉ IP tùy threat model. Laravel có thể chuẩn hóa/ưu tiên middleware theo cấu hình thay vì giữ nguyên thứ tự khai báo trong mọi trường hợp, nên kiểm resolved route stack trên version dự án.

Trong skeleton Laravel hiện đại, đăng ký middleware thường đi qua `bootstrap/app.php`; ứng dụng cũ có thể cấu hình Kernel. Không chép hướng dẫn từ version khác mà chưa kiểm entry point thực tế. Parameter middleware cần parse/validate tường minh; alias chỉ là tên đăng ký, không phải security boundary.

## Side effect và termination

Middleware sau `$next` vẫn nằm trong request lifecycle và có thể thấy exception/response đã render theo framework flow. `terminate()` là hook sau khi response gửi, nhưng không phải durable job queue: process có thể kết thúc hoặc deployment kill worker. Việc gửi email, thanh toán hay tác vụ cần retry không nên dựa vào termination hook.

Test middleware standalone cho pass-through, short-circuit, response headers và exception. HTTP integration test xác nhận route thực tế có middleware đúng, thứ tự auth/binding/policy, JSON/HTML behavior và status. Đo số lần gọi middleware để tránh side effect nhân đôi khi route group lồng hoặc config register trùng.
