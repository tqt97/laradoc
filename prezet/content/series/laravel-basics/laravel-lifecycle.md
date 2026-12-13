---
title: "Laravel Request Lifecycle: Từ bootstrap đến response (Laravel 13)"
excerpt: "Theo dõi request qua front controller, bootstrap, service providers, middleware, router và response; phân biệt luồng của skeleton Laravel hiện đại với cấu trúc Kernel cũ."
date: 2026-10-06
category: Laravel
image: /prezet/img/ogimages/series-laravel-basics-laravel-lifecycle.webp
tags: [laravel, request lifecycle, middleware, service container, architecture]
order: 2
---

Nếu bạn chỉ dùng Laravel ở mức:

* Viết controller
* Gọi model
* Return response

Thì bạn mới chỉ đang “dùng framework”.

Nhưng nếu bạn hiểu **Request Lifecycle**, bạn sẽ:

* Debug nhanh hơn
* Optimize đúng chỗ
* Customize framework theo ý mình
* Và quan trọng nhất: **bước sang level senior**

## Phiên bản và phạm vi

Bài này lấy Laravel 13 với skeleton ứng dụng mới làm mốc. Một ứng dụng nâng cấp từ phiên bản cũ có thể vẫn giữ `app/Http/Kernel.php`; đừng suy luận cấu trúc dự án chỉ từ một tutorial. Đối chiếu `composer.lock`, `bootstrap/app.php` và mã nguồn đúng phiên bản trước khi lần theo call flow.

## Laravel Request Lifecycle là gì?

**Request Lifecycle** là toàn bộ quá trình:

> Từ khi một HTTP request đi vào hệ thống → cho đến khi trả về response cho client.

Hiểu đơn giản:

```txt
User → HTTP Request → Laravel → Response → User
```

Framework thực hiện nhiều bước thay ta, nhưng các ranh giới vẫn có thể lần theo từ mã nguồn.

## Tổng quan flow Laravel

Luồng xử lý trong Laravel (đơn giản hóa):

1. Web server chuyển request đến `public/index.php`.
2. Composer autoloader được nạp; `bootstrap/app.php` tạo application và khai báo cách cấu hình ứng dụng.
3. Application khởi tạo bootstrapper, cấu hình môi trường, lỗi và logging, rồi đăng ký providers.
4. Providers chạy `register()` trước, sau đó mới chạy `boot()`.
5. HTTP kernel xử lý request qua global middleware.
6. Router khớp route, chạy middleware của route và gọi controller hoặc closure.
7. Kết quả được chuẩn hóa thành response, đi ngược qua middleware rồi được gửi về client.

## Entry Point – public/index.php

HTTP request qua web server thường đi qua:

```php
public/index.php
```

Đây là nơi:

* Load autoload (`vendor/autoload.php`)
* Bootstrap Laravel app

```php
$app = require_once __DIR__.'/../bootstrap/app.php';
$app->handleRequest(Illuminate\Http\Request::capture());
```

Đây là entry point của request HTTP qua web server; Artisan và các runtime khác có entry point riêng.

## Bootstrap Application

File:

```php
bootstrap/app.php
```

Skeleton Laravel 13 cấu hình routing, middleware và exception handling tại đây. File này tạo application; việc bootstrap hoàn tất và request được xử lý tiếp tục qua các thành phần của framework.

## Service Container – Trái tim của Laravel

Laravel sử dụng **Dependency Injection Container**.

Ví dụ:

```php
public function __construct(UserService $service)
```

Laravel tự động:

* Resolve class
* Inject dependency

Điều này xảy ra trong lifecycle, không phải magic.

## Service Providers – Nơi đăng ký hệ thống

Providers của ứng dụng mới thường được liệt kê trong `bootstrap/providers.php`; package có thể được phát hiện qua Composer. Cấu hình dự án cũ có thể khác.

Service Provider có 2 phần:

```php
public function register()
public function boot()
```

* `register()` → đăng ký bindings trong container; tránh resolve dịch vụ phụ thuộc vào provider chưa đăng ký.
* `boot()` → chạy sau khi tất cả providers đã register, khi bindings của chúng sẵn sàng.

Sai lầm phổ biến:

* Đăng ký side effect nghiệp vụ trong provider khiến việc khởi động và test khó đoán.

## HTTP Kernel – Trung tâm xử lý

Trong Laravel 13, entry point giao request cho application qua `handleRequest`; application chuyển tiếp qua HTTP kernel nội bộ để bootstrap và xử lý request. Middleware/cấu hình ứng dụng thường khai báo tại `bootstrap/app.php`; ứng dụng nâng cấp có thể vẫn có `app/Http/Kernel.php` làm nơi cấu hình stack. Kernel nhận request và trả response cho application gửi đi.

Không nên coi một file `Kernel.php` cụ thể là entry point hay cấu trúc bắt buộc của mọi skeleton.

## Middleware – Lớp filter cực kỳ quan trọng

Middleware giống như “layer” xử lý request.

Ví dụ:

* Auth
* Logging
* Rate limit

Flow:

```txt
Request → Middleware → Middleware → Controller → Middleware → Response
```

Ví dụ:

```php
public function handle($request, Closure $next)
{
    // before
    $response = $next($request);
    // after

    return $response;
}
```

Senior mindset:

* Middleware là nơi **cross-cutting concerns**
* Không nên nhét vào controller

## Routing – Mapping request

Laravel nạp route files được khai báo trong bootstrap/configuration rồi match route. Ứng dụng mới không nhất thiết đã có `routes/api.php`; route API có thể được thêm qua cấu hình Artisan.

```php
routes/web.php
routes/api.php
```

Ví dụ:

```php
Route::get('/users', [UserController::class, 'index']);
```

Laravel dùng:

* Route cache là artifact tùy chọn lúc deploy; route registration vẫn không phải “cache tự động” mỗi request.

## Controller / Action

Khi match thành công:

Laravel gọi controller:

```php
UserController@index
```

Dependency injection tiếp tục hoạt động:

```php
public function index(UserService $service)
```

Đây là lúc business logic bắt đầu.

## Response – Trả dữ liệu về client

Laravel convert response:

* String → HTTP response
* Array → JSON
* View → HTML

Ví dụ:

```php
return response()->json($data);
```

## Exception và response trở về client

Sau khi controller chạy xong:

Middleware chạy ngược lại:

```txt
Controller → Middleware → Middleware → Client
```

Đây là nơi:

* Modify response
* Add headers
* Logging

## Sơ đồ tổng thể

```txt
Request
  ↓
index.php
  ↓
bootstrap/app.php
  ↓
Service Container
  ↓
Service Providers
  ↓
HTTP Kernel
  ↓
Middleware (before)
  ↓
Router
  ↓
Controller
  ↓
Response
  ↓
Middleware (after)
  ↓
Client
```

## Mindset – Hiểu để làm gì?

Junior:

> Laravel chạy được là ok

Senior:

> Request đang đi qua đâu? Có thể optimize ở đâu?

Ví dụ thực tế:

* App chậm → check middleware
* Memory leak → check container binding
* Bug khó hiểu → debug lifecycle

Nếu exception phát sinh, exception handler chuyển nó thành HTTP response theo loại exception/configuration. Middleware bao ngoài có thể bắt exception; middleware phía trong có thể không tới phần sau `$next()`. Streamed response có thể đã gửi bytes và không còn thay thế an toàn bằng JSON error.

## Cách tự trace một request

1. Xác nhận phiên bản trong `composer.lock` và skeleton dự án.
2. Đặt breakpoint hoặc log có correlation ID tại middleware global, middleware route và controller.
3. So sánh thứ tự vào/ra middleware; kiểm tra cả exception và response sớm.
4. Với lỗi khởi tạo, lần theo providers và container; với lỗi route, kiểm tra route list/cache và middleware thực tế.
5. Ghi rõ chỗ nào là hành vi framework, chỗ nào do cấu hình ứng dụng.

Route cache và config cache ảnh hưởng artifact triển khai; chúng không phải bước bắt buộc trong mỗi request.

Trong Octane hoặc process dài hạn, đừng giả định application/container được tạo mới cho từng request; tránh giữ mutable request/user state trong singleton/static property.

## Sai lầm phổ biến

* Không hiểu middleware chạy 2 chiều
* Nhầm lẫn register vs boot
* Lạm dụng Service Container (over abstraction)
* Coi `app/Http/Kernel.php` là cấu trúc luôn tồn tại.
* Cho rằng mọi middleware đều chạy hai chiều; middleware chỉ có phần sau `$next()` nếu luồng đi qua đó và không short-circuit.
* Gọi mọi vấn đề chậm là lỗi middleware mà không đo thời gian ở từng ranh giới.

## Kết luận

Hiểu Request Lifecycle giúp bạn:

* Debug nhanh hơn
* Tối ưu performance đúng chỗ
* Viết code theo kiến trúc tốt hơn

## Tài liệu tham khảo

* [Request Lifecycle – Laravel 13](https://laravel.com/docs/13.x/lifecycle)
* [Service Providers – Laravel 13](https://laravel.com/docs/13.x/providers)
