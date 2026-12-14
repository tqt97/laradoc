---
title: "Laravel Request Lifecycle: Trace request từ bootstrap đến response"
excerpt: "Khoanh vùng request chậm bằng marker qua bootstrap, middleware, routing, validation và response, kể cả khi controller chưa chạy."
date: 2026-04-10
category: Laravel
image: /prezet/img/ogimages/blogs-laravel-laravel-advanced-architecture.webp
tags: [laravel, architecture, internals, di, design-patterns]
---

`POST /notes` trả về sau hai giây nhưng profiler cho thấy controller chỉ chạy 20 ms. Trước khi sửa query của controller, cần xác định phần thời gian còn lại nằm ở khởi động ứng dụng, một bước kiểm tra trước action hay đường trả dữ liệu.

## Bản đồ cho một request HTTP

| Chặng | Mốc cần ghi khi debug |
| --- | --- |
| `public/index.php` nạp Composer, tạo application và gọi `handleRequest()` | Thời điểm vào PHP và thời điểm tạo application xong |
| HTTP Kernel gắn request vào application rồi bootstrap nếu cần | Hai đầu span bootstrap. Chi tiết ở bài [Service Provider Bootstrapping](/blogs/laravel/laravel-service-provider-bootstrapping) |
| Global middleware, rồi router tìm route và dựng route middleware | Marker ở global middleware, sự kiện `RouteMatched` và marker ở route middleware cần kiểm |
| Resolve tham số của action rồi gọi action khi các bước trước cho qua | Marker đầu action và span riêng cho query, HTTP call và ghi dữ liệu. Tra [Service Container](/blogs/laravel/laravel-service-container-deep-dive) khi lỗi nằm lúc resolve |
| Router chuẩn bị response, luồng quay ra qua các middleware đã gọi `$next` | Marker sau `$next` và status cuối. [Laravel Pipeline](/blogs/laravel/pipeline-pattern) giải thích chiều quay ra |
| Application gửi response rồi gọi `terminate()` của Kernel | Ghi thời gian terminate riêng. Tác động đến thời gian client quan sát và thời gian chiếm worker cần đo trên runtime đang dùng |

Trình tự dựa vào skeleton trong repo và Laravel 12.56.0, cụ thể `Application::handleRequest()`, `Http\Kernel::handle()`, `sendRequestThroughRouter()` và `Routing\Router::runRouteWithinStack()`. App có thể có thêm bước do package, web server hoặc runtime lâu sống đưa vào. Marker lồng nhau đo cả đoạn phía trong. Ví dụ, thời gian hai đầu của một middleware ôm toàn request bên dưới, nên cần thêm span con hoặc marker bên trong khi muốn quy phần chậm cho riêng middleware đó.

## So hai request cùng route

Giữ payload và cấu hình giống nhau. Trong ca thứ hai, cho một route middleware trả `403` trước khi gọi `$next`. Ghi một ID chung cho cả request.

| Tình huống | Bằng chứng cần có |
| --- | --- |
| Đi đến action và ghi note | `global vào → route matched → route vào → action → route ra → global ra`, status `201`, số lần ghi `1` |
| Route middleware chặn | `global vào → route matched → route vào → global ra`, status `403`, số lần gọi action và số lần ghi đều `0` |

Controller chưa chạy cũng có thể do Form Request từ chối trong lúc resolve tham số. Khi thấy `RouteMatched`, global middleware có response, nhưng thiếu marker đầu action, hãy so status và đặt marker ngay trước/sau điểm guard hoặc validation đang nghi ngờ. Ca `422` JSON và cập nhật DB nằm trong [Laravel Fundamentals](/blogs/laravel/laravel-fundamentals-overview). Nếu trace chưa tới global middleware, đặt probe quanh bootstrap. Dùng một lệnh console ít phụ thuộc làm đối chứng cho I/O chung ở provider, rồi đối chiếu chuỗi bootstrap riêng của console.

So cold start với cold start, lượt đã warm với lượt đã warm, trên cùng runtime và cấu hình cache. Ở Laravel 12.56.0, `OptimizeCommand::getOptimizeTasks()` khai báo cache config, events, routes, views và cho provider thêm task. Khi nghi thời gian nằm ở việc tạo object, đo tại chỗ resolve. Các cache dựng route và cấu hình không thay thế việc dựng dependency ở những đường vẫn dùng auto-wiring.
