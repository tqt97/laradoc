---
title: "Laravel Octane và worker dài hạn: lifecycle, state và an toàn đồng thời"
excerpt: "Hiểu lifecycle của Octane và queue worker, cách tránh rò rỉ state giữa request/job, cấu hình concurrency, reload, memory và kiểm chứng production trên Laravel 13."
date: 2026-08-22
category: Advanced Laravel
image: /prezet/img/ogimages/series-laravel-advanced-octane.webp
tags: [laravel, octane, queue, performance, concurrency]
order: 16
---

Laravel Octane chạy ứng dụng trong process sống lâu bằng FrankenPHP, Swoole hoặc RoadRunner. Request tiếp theo tái sử dụng worker đã boot, vì vậy chi phí khởi tạo giảm nhưng mọi state giữ trong process cần lifecycle rõ. Queue workers cũng sống lâu; cùng nguyên tắc áp dụng dù API vận hành khác. Laravel 13 yêu cầu PHP 8.3+; kiểm tra driver/runtime và phiên bản package đang triển khai trước khi bật.

## 1. Khác biệt lifecycle với PHP-FPM

Trong mô hình request ngắn, process thường kết thúc sau request. Với Octane, container/application được bootstrap rồi phục vụ nhiều request; framework reset một số state, nhưng không thể biết mọi biến global/static hay object tùy biến của ứng dụng. `static $tenant`, singleton mutable, facade cache tùy chỉnh, callback giữ Request/User và thư viện native không reset có thể làm dữ liệu request A lộ sang request B.

Nguyên tắc: service dùng chung phải stateless/immutable. Request-specific context truyền qua tham số hoặc scoped binding. Không giữ `Request`, authenticated user, locale, tenant hay model trong property singleton. Với thư viện bên thứ ba, xác nhận hỗ trợ worker dài hạn và quy trình reset.

## 2. Bind lifetime đúng

```php
// Service provider
$this->app->scoped(CurrentTenant::class, function ($app) {
    return new CurrentTenant($app['request']->attributes->get('tenant'));
});
```

Scoped lifetime được làm mới theo lifecycle scope của framework; singleton dùng chung trong container của worker. Không inject request context vào singleton qua constructor. Ưu tiên truyền `TenantId` rõ ràng vào use case/job, đặc biệt khi job chạy ngoài HTTP request.

## 3. Concurrency không đồng nghĩa an toàn tự động

Octane server có thể xử lý đồng thời tùy runtime/cấu hình. Không giả định thao tác trên static/global state an toàn. DB connection, session storage, cache locks và file handle cần tương thích concurrency. Tạo một request context mutable dùng chung là race condition tiềm tàng. Khóa distributed chỉ bảo vệ tài nguyên/critical section cụ thể, không sửa data race trong memory.

Concurrency facade của Laravel 13 có thể chạy task độc lập song song; nó không biến closure thành transaction và không bảo đảm thứ tự. Chỉ song song công việc độc lập, đặt timeout, xử lý partial failure và giới hạn số task để tránh làm cạn connection pool. Không gọi cùng một mutable service concurrently nếu API không thread-safe.

## 4. Memory, recycling và deploy

Object graph, static cache hoặc memory leak tích lũy qua request. Theo dõi memory theo worker và request count, p95 latency, worker restart, open connections và queue lag. Cấu hình max requests/lifetime/recycle theo runtime; restart định kỳ là hàng rào, không thay việc tìm leak. Sau deploy, gracefully reload Octane/queue workers để process cũ thoát và code mới được load; đảm bảo job đang chạy có timeout/visibility phù hợp.

## 5. Readiness và vận hành

Readiness nên kiểm tra app đã boot và dependency thiết yếu sẵn sàng; liveness không nên gọi dependency chậm nếu gây restart storm. Shutdown cần drain request/job, ngừng nhận việc mới, hoàn tất hoặc retry công việc đang chạy. Load test với runtime giống production và concurrency thật; kiểm tra phiên bản PHP extensions, worker count, CPU, DB connection budget và file descriptors.

## 6. Bài tập review

1. Singleton `CurrentUser` giữ user trong property: mô tả leak giữa hai request và refactor.
2. Job gửi email bị timeout rồi retry: xử lý idempotency thế nào?
3. Tăng worker gấp đôi làm DB quá tải: đo metric và đặt giới hạn ở đâu?
4. Deploy khi queue job chạy 15 phút: xác định graceful shutdown và tương thích payload.

## Tài liệu Laravel 13

* [Octane](https://laravel.com/docs/13.x/octane)
* [Service Container](https://laravel.com/docs/13.x/container)
* [Concurrency](https://laravel.com/docs/13.x/concurrency)

## 7. Bootstrap cost và runtime trade-off

Octane phù hợp khi bootstrap/request overhead đáng kể và workload có thể phục vụ qua worker bền. Nó không tự giảm query latency, DB round trips hay serialize payload; bottleneck downstream có thể khiến thông lượng không tăng. Đo throughput, p95/p99, memory slope và error rate cả trước/sau. Lưu ý warm-up code có thể làm chi phí boot tăng nhưng amortize trên nhiều request; preload/opcache và worker count tùy CPU/adapter.

## 8. Request termination và cleanup

Sau response có thể còn termination callbacks, flush logs/metrics hoặc post-response work; không đặt công việc quan trọng chỉ ở callback không durable. Nếu request bị kill trước completion, side effect có thể chưa chạy. Việc cần đảm bảo giao phát nên là job/outbox. Giải phóng temporary file/stream/DB transaction và reset context trong `finally`; đừng để exception path giữ state cho request kế tiếp.

## 9. Worker compatibility và deploy

Octane worker đang sống giữ code/opcache/config đã nạp cho đến khi reload. Queue payload từ release cũ có thể chạy trên release mới. Triển khai expand/contract: field mới optional, job DTO versioned, drain/restart gracefully, theo dõi worker generation và không xóa release directory đang có process sử dụng. Tránh deploy đổi serialized class namespace trước khi hàng đợi cũ được xử lý hoặc hỗ trợ version compatibility.

## 10. Runbook và test regression

Tạo test phát hiện state leak bằng hai request liên tiếp với user/tenant khác, queue jobs liên tiếp trên cùng worker, exception giữa middleware và cleanup. Theo dõi memory per worker/request count và đặt recycle threshold có căn cứ. Khi worker tăng memory bất thường, giảm traffic/drain có kiểm soát, lấy heap/profile nếu runtime hỗ trợ, xác định service/static root rồi deploy fix; restart chỉ là containment tạm thời.
