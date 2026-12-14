---
title: "Singleton trong Laravel: Lifetime của container và rủi ro state"
excerpt: "Phân biệt singleton pattern toàn cục với container binding, hiểu lifetime trong FPM/Octane/worker và chọn stateless/shared service an toàn."
date: 2026-04-18
category: Design pattern
image: /prezet/img/ogimages/blogs-design-pattern-singleton-pattern-in-laravel.webp
tags: [design-patterns, php, laravel, architecture, clean-code]
---

“Singleton” có thể nói về global static accessor hoặc binding lifetime trong DI container; hai khái niệm không giống nhau. Laravel `$app->singleton(Foo::class, factory)` cache một instance trong application container. Phạm vi tồn tại thực tế phụ thuộc container/process lifecycle: request-based runtime thường tạo application lifecycle theo request, persistent worker có thể phục vụ nhiều request/job bằng process lâu sống.

## Binding lifetime trong container

- `bind`: resolve có thể tạo instance mới theo binding contract.
- `singleton`: tái sử dụng instance đã resolve trong vòng đời container.
- `scoped`: tái sử dụng trong một lifecycle scope rồi được flush khi scope kết thúc theo runtime tích hợp.

Exact reset point phụ thuộc framework/runtime version và cách khởi chạy. Container singleton không đồng nghĩa singleton toàn server hay một instance dùng chung giữa nhiều process; worker process khác nhau thường có container/state riêng.

```php
// Provider: chỉ giữ dependency cấu hình bất biến, không giữ actor/request state.
$this->app->singleton(ExchangeRateClient::class, function ($app) {
    return new ExchangeRateClient($app['config']->get('services.fx.endpoint'));
});

// Dữ liệu của request truyền qua method thay vì ghi vào property của client.
$client->quote($currencyPair, $asOf);
```

Singleton hợp với service stateless/thread-safe theo execution model, expensive immutable configuration hoặc client quản lý connection đúng lifecycle. Đừng tự viết `DatabaseConnection::getInstance()` để thay DB manager/pool của framework.

## Hidden global state và test pollution

Static `getInstance()` giấu dependency, làm caller khó thay fake và khiến test order ảnh hưởng nhau nếu instance giữ mutable state. Constructor injection cho phép nhìn thấy dependency và kiểm scope rõ. Nếu singleton buộc phải reset cho test, đó là tín hiệu kiểm tra ownership/lifetime thay vì thêm reset global tùy tiện.

## Persistent worker: state leak và memory growth

Octane/worker có thể tái sử dụng application object qua request/job. Nếu singleton lưu `currentUser`, request, tenant, mutable headers hoặc request-specific cache vào property, request kế tiếp có thể đọc state cũ. Một static collection tăng theo mỗi request còn giữ memory tới khi process recycle.

Thiết kế ưu tiên stateless: truyền principal/tenant vào operation, dùng scoped binding khi dependency thực sự gắn với lifecycle, và giới hạn cache bằng TTL/size. Nếu service cần reset hook, dùng lifecycle hook được tài liệu hóa cho phiên bản runtime đang chạy và kiểm hai request liên tiếp trên cùng worker với actor khác nhau. Không mặc định `terminating` hoặc một danh sách `flush` tự reset mọi custom object.

## Cách chọn

1. Có cần chia sẻ instance không, hay chỉ muốn chia sẻ interface? Dùng DI binding cho instance lifecycle; không nhất thiết static singleton.
2. Instance có mutable state theo request/job không? Nếu có, chọn scoped/transient hoặc tách state khỏi service.
3. Instance giữ connection/socket/resource không? Xác định owner, shutdown/reconnect behavior và process model.
4. Có cache không? Đặt capacity/eviction, tenant key và invalidation policy.
5. Test được hai lifecycle nối tiếp và nhiều test độc lập không?

Singleton là lựa chọn lifetime, không phải mặc định cho mọi service “dùng chung”. Chọn binding hẹp nhất đủ dùng và đo chi phí tạo instance trước khi tối ưu.
