---
title: "Laravel Middleware: Pipeline, Thứ tự và Short-Circuit"
excerpt: "Lần theo middleware global và route, thứ tự before/after, response sớm, exception, terminable middleware và các ranh giới bảo mật."
date: 2026-01-09
category: Laravel
image: /prezet/img/ogimages/series-laravel-basics-laravel-middleware-deep-dive.webp
tags: [laravel, middleware, pipeline, architecture, http]
order: 6
---

Trong thực tế, bạn thường cần:

* Kiểm tra authentication
* Log request/response
* Rate limiting
* Transform dữ liệu trước/sau controller

Nếu nhét tất cả vào controller:

Code sẽ rối, khó tái sử dụng và khó kiểm soát.

## Middleware là gì?

> Middleware là lớp trung gian xử lý request/response trước và sau khi vào controller.

Hiểu đơn giản:

```txt
Request → Middleware → Controller → Middleware → Response
```

## Pipeline Pattern (cốt lõi)

Laravel triển khai middleware theo **pipeline pattern**:

```txt
Request → M1 → M2 → M3 → Controller → M3 → M2 → M1 → Response
```

Request đi qua các `handle()` theo thứ tự; code sau `$next($request)` unwind theo thứ tự ngược lại. Nếu middleware trả response trước khi gọi `$next`, các lớp bên trong không chạy. Nếu exception thoát ra, code sau `$next` không nhất thiết được thực hiện trừ khi được catch/finally quản lý.

## Before & After Middleware

```php
public function handle($request, Closure $next)
{
    // BEFORE

    $response = $next($request);

    // AFTER

    return $response;
}
```

* BEFORE: validate, auth, transform request
* AFTER: add header, log, transform response

## Global vs Route Middleware

### Global

Áp dụng cho mọi request

Ở skeleton Laravel 13 mới, khai báo trong `bootstrap/app.php`:

```php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->append(EnsureRequestIsTrusted::class);
})
```

Ứng dụng nâng cấp có thể cấu hình tại `app/Http/Kernel.php`; kiểm tra cấu trúc của dự án thay vì chép cấu hình từ phiên bản khác.

### Route

Áp dụng theo route/group

```php
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', ...);
});
```

Rule:

* Global → cross-cutting (security, proxies)
* Route → theo use case (auth, role)

## Thứ tự Middleware (rất quan trọng)

Trong Laravel mới, priority được cấu hình qua `withMiddleware(...)->priority([...])`; thường chỉ cần chỉnh khi dependency middleware thực sự đòi thứ tự riêng. Middleware global chạy trước route matching; route middleware chỉ chạy khi route/group được match.

Sai thứ tự → bug khó debug.

## Parameterized Middleware

```php
Route::middleware('role:admin')->get('/admin', ...);
```

```php
public function handle($request, Closure $next, $role)
```

Dùng để truyền config động.

## Real Case Production

* **Authentication**: gắn middleware vào route/group để từ chối trước controller.

```php
Route::get('/dashboard', DashboardController::class)->middleware('auth');
```

* **Logging**: tránh log token, cookie, password hoặc payload nhạy cảm.

```php
Log::info($request->path());
```

* **Rate Limiting**

* Chống spam API
* Bảo vệ hệ thống

* **Multi-tenant**

* Xác định tenant theo domain/header
* Bind tenant vào container

## Kết hợp với Service Container

Bạn có thể inject dependency:

```php
public function __construct(Logger $logger)
```

Middleware vẫn được resolve qua container.

## Trust boundary và thứ tự bảo mật

* `TrustProxies`/host configuration ảnh hưởng cách Laravel hiểu scheme, host và IP client; chỉ trust proxy do mình kiểm soát.
* Authentication xác định actor; authorization policy kiểm tra actor trên resource. Một middleware `auth` không thay object-level authorization.
* Tenant middleware chỉ xác định tenant sau khi xác minh domain/header với danh tính; không bind tenant từ input tùy ý rồi dùng làm scope truy vấn.
* CSRF bảo vệ cookie-authenticated state-changing request; CORS không phải cơ chế authorization.

## Response sau khi gửi và terminable middleware

Middleware có thể khai báo `terminate()` cho công việc sau khi response được gửi trong môi trường hỗ trợ FastCGI. Laravel có thể resolve instance mới cho `terminate`; nếu cần cùng instance, cần lifetime phù hợp. Không dùng đây làm queue bền vững: process chết có thể làm mất công việc. Dùng queue cho tác vụ cần retry/monitor.

## Exception, response và streaming boundary

Middleware ngoài cùng bao middleware trong. Nếu middleware trong ném exception, code sau `$next` có thể không chạy; exception handler render response ở boundary framework. Middleware muốn sửa lỗi cần đặt catch/finally đúng và không swallow exception chỉ để thêm header.

Response streaming/binary không thể thay bằng JSON sau khi bytes đã gửi. Logging middleware tránh consume body stream; ghi status, duration, route name và request ID. Buffer body có thể tăng memory và lộ PII, nên chỉ bật theo allowlist với giới hạn kích thước.

## Middleware state và worker dài hạn

Middleware không nên giữ mutable request-specific state trong property. Octane/long-lived worker có thể tái sử dụng object/service; lưu actor hoặc tenant trong singleton dễ rò dữ liệu giữa request. Truyền context qua immutable value/request-scoped binding và quản lý lifecycle rõ.

Tenant resolution phải xác thực hostname/header với mapping đáng tin cậy trước khi bind tenant; sau đó query, cache key, storage path và job đều phải giữ tenant scope. Middleware tạo context không đồng nghĩa service sau đó tự lọc đúng. Test hai request liên tiếp với tenant khác nhau để phát hiện state leak.

## Test middleware qua ranh giới

Test short-circuit (auth/rate limit), header, exception, thứ tự và đảm bảo controller không chạy khi bị từ chối. Với rate limit, xác minh key resolution theo identity/IP. Dùng test riêng cho request kế tiếp/long-lived worker khi middleware hoặc dependency có state; kiểm tra global/route middleware qua danh sách route thực tế.

## Cách debug thứ tự

Tạo hai middleware ghi `enter` trước `$next` và `leave` sau `$next`, gắn correlation ID, rồi thử route thành công, response short-circuit, exception và unmatched route. So sánh global/route stack thực tế (ví dụ `route:list -v`) với thứ tự bạn kỳ vọng.

## Tài liệu tham khảo

* [Middleware – Laravel 13](https://laravel.com/docs/13.x/middleware)
* [Request Lifecycle – Laravel 13](https://laravel.com/docs/13.x/lifecycle)

## Anti-pattern

* **Business logic trong middleware**: Middleware chỉ nên xử lý cross-cutting concern

* **Middleware quá nhiều tầng**: Tăng latency, khó debug

* **Không kiểm soát thứ tự**: Gây lỗi logic (session, auth)

## Performance Tips

* Giữ middleware nhẹ
* Tránh I/O nặng trong middleware
* Cache nếu cần (ví dụ config/feature flag)

## Mindset Senior

Junior:

> Middleware để check auth

Senior:

> Middleware là pipeline kiểm soát toàn bộ flow request/response

## Câu hỏi thường gặp (Interview)

<details open>
<summary>1. Middleware là gì?</summary>

Một stage trong HTTP pipeline có thể kiểm tra/biến đổi request trước `$next`, rồi response khi stack unwind; stage có thể short-circuit bằng response.

</details>

<details open>
<summary>2. Pipeline pattern là gì trong Laravel?</summary>

Request đi vào theo order; phần sau `$next` chạy ngược. Exception/short-circuit thay đổi stage nào thực sự được gọi, nên trace cả happy path và failure path.

</details>

<details open>
<summary>3. Global vs Route middleware khác nhau như thế nào?</summary>

Global chạy trước route matching; route middleware chạy khi route/group match. Gắn auth đúng boundary và tránh global middleware gây I/O nặng cho health/static paths.

</details>

<details open>
<summary>4. Before và After middleware là gì?</summary>

Before chạy trước `$next`; phần after chỉ chạy khi luồng trả về bình thường trừ khi có catch/finally. Terminable middleware là lifecycle khác, không phải queue bền vững.

</details>

<details open>
<summary>5. Khi nào không nên dùng middleware?</summary>

Khi quy tắc phụ thuộc entity/state và cần transaction/result domain; middleware phù hợp cross-cutting như auth context, correlation ID và throttling.

</details>

## Kết luận

Middleware là công cụ mạnh để:

* Kiểm soát flow
* Tách cross-cutting concerns
* Xây dựng hệ thống rõ ràng, dễ mở rộng

Hiểu middleware = hiểu cách Laravel xử lý request.
