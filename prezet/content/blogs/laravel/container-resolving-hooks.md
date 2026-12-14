---
title: "Laravel Container Hooks: Callback nào chạy khi resolve service?"
excerpt: "Dùng trace để phân biệt beforeResolving, resolving và afterResolving, rồi chọn factory, hook hoặc decorator theo mục đích."
date: 2026-04-18
category: Laravel
image: /prezet/img/ogimages/blogs-laravel-container-resolving-hooks.webp
tags: [laravel, internals, service-container, ioc]
---

Một package thêm hook để gắn nhãn trace cho SDK. Có nhãn khi chạy test riêng, nhưng khi chạy cả ứng dụng thì mất nhãn. Hãy kiểm thời điểm SDK được resolve lần đầu. Nếu SDK là singleton và đã được lấy trước khi đăng ký hook, lần `make()` tiếp theo có thể trả lại object cũ.

## Ghi thứ tự trên cùng một binding

Lưu đoạn sau ở thư mục gốc ứng dụng. `ClientProbe` chỉ dùng để ghi trace, không phụ thuộc API của SDK.

```php
<?php

require __DIR__.'/vendor/autoload.php';

use Illuminate\Container\Container;

final class ClientProbe {}

$app = new Container();
$trace = [];

$app->singleton(ClientProbe::class, function () use (&$trace) {
    $trace[] = 'factory';

    return new ClientProbe();
});
$app->beforeResolving(ClientProbe::class, function () use (&$trace) {
    $trace[] = 'before';
});
$app->resolving(ClientProbe::class, function (ClientProbe $client) use (&$trace) {
    $trace[] = 'resolving';
});
$app->afterResolving(ClientProbe::class, function (ClientProbe $client) use (&$trace) {
    $trace[] = 'after';
});

$app->make(ClientProbe::class);
$app->make(ClientProbe::class);
new ClientProbe();

echo implode(' → ', $trace).PHP_EOL;
```

| Thao tác | Marker mong đợi |
| --- | --- |
| Lần `make()` đầu | `before → factory → resolving → after` |
| Lần `make()` thứ hai với cùng singleton | `before` |
| Gọi `new ClientProbe()` trực tiếp | Không thêm marker |
| Đổi `singleton` thành `bind`, gọi `make()` hai lần | Cả hai lần đều có đủ bốn marker |

Ở Laravel 12.56.0, `Container::resolve()` gọi nhóm `beforeResolving` trước khi kiểm cache instance. `resolving` và `afterResolving` nhận object trên đường build rồi trả kết quả. Hai nhóm callback này không chạy lại khi `make()` trả shared instance đã có. Thử chuyển ba lời đăng ký hook xuống sau lần `make()` đầu. Kết quả còn `factory → before`. Khi dùng trait/helper của package hoặc các lời gọi resolve có tham số riêng, kiểm API cụ thể trên phiên bản đang chạy.

## Chọn điểm mở rộng theo trách nhiệm

Endpoint, timeout và thông tin xác thực của một client cố định thuộc về factory tạo client. Người đọc nhìn ngay được các option đi vào constructor và cấu hình áp dụng từ lần resolve đầu. Hook có ích khi package cung cấp binding sẵn và ứng dụng cần thêm một bước khởi tạo trên object mà API thật hỗ trợ. Hãy kiểm cả đường resolve trước khi hook được gắn.

Muốn ghi độ trễ của mỗi lời gọi SDK, bọc SDK bằng decorator, chẳng hạn một implementation của `ReceiptSender` gọi delegate rồi ghi thời gian. Hook chỉ quan sát việc resolve. Một singleton có thể gọi SDK nhiều lần mà nhóm `resolving` chỉ chạy một lần. Xem [Container Deep Dive](/blogs/laravel/laravel-service-container-deep-dive) để chọn lifetime và [Service Provider Bootstrapping](/blogs/laravel/laravel-service-provider-bootstrapping) để chọn thời điểm đăng ký.
