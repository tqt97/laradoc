---
title: "Laravel Service Container: Resolve, binding và vòng đời instance"
excerpt: "Theo dõi container khi thiếu binding hoặc tham số, rồi dùng hai lượt xử lý để kiểm tra bind, singleton và scoped."
date: 2026-04-18
category: Laravel
image: /prezet/img/ogimages/blogs-laravel-laravel-service-container-deep-dive.webp
tags: [laravel, service-container, di, internals]
---

Container có thể tự tạo một class cụ thể, nhưng không thể suy ra cổng gửi nào bạn muốn dùng cho interface `ReceiptSender`, hay giá trị nào phải truyền cho `string $endpoint`. Lỗi ở đây cho biết chính xác quyết định nào ứng dụng còn nợ.

## Theo dõi một lần resolve

Lưu đoạn sau thành một file PHP ở thư mục gốc của ứng dụng Laravel để chạy thử với Composer autoloader.

```php
<?php

require __DIR__.'/vendor/autoload.php';

use Illuminate\Container\Container;

interface ReceiptSender {}

final class MailReceiptSender implements ReceiptSender
{
    public function __construct(public readonly string $endpoint) {}
}

final class SendReceipt
{
    public function __construct(public readonly ReceiptSender $sender) {}
}

$app = new Container();

$app->bind(ReceiptSender::class, fn () => new MailReceiptSender('smtp.test'));

echo $app->make(SendReceipt::class)->sender->endpoint.PHP_EOL; // smtp.test
```

`make(SendReceipt::class)` chưa có instance hay binding trực tiếp, nên container đọc constructor bằng Reflection và tìm cách resolve `ReceiptSender`. Binding đã đăng ký cung cấp factory với endpoint cụ thể. Xóa binding thì interface không thể được khởi tạo. Đổi binding thành `$app->bind(ReceiptSender::class, MailReceiptSender::class)` thì container tìm được class, nhưng báo lỗi ở tham số `$endpoint` chưa có giá trị. Hai lỗi có cách sửa khác nhau. Có thể cấp tham số từ cấu hình trong factory. Một giá trị chỉ biết lúc thực thi, chẳng hạn mã đơn, nên được truyền vào phương thức nghiệp vụ.

Nếu trace lặp giữa hai class, kiểm tra hướng phụ thuộc. Chẳng hạn, `SendReceipt` gọi `ReceiptSender`, nhưng adapter gửi lại cần gọi `SendReceipt` để dựng nội dung. Tách phần dựng nội dung thành dependency của use case và truyền nội dung đã dựng qua contract gửi. Trì hoãn một cạnh bằng closure có thể dời lỗi tới lúc gọi closure.

## Kiểm tra state qua hai lượt xử lý

Đây là kết quả của hai lần `make()` thông thường trên cùng container, rồi một lần nữa sau `forgetScopedInstances()`. Giả sử mỗi factory tạo một object mới và consumer không tự giữ reference từ lượt trước.

| Đăng ký | Hai lần trong lượt A | Resolve ở lượt B sau reset scope |
| --- | --- | --- |
| `bind` | Hai object | Object mới |
| `singleton` | Cùng object | Vẫn object của A |
| `scoped` | Cùng object | Object mới |

Thử cho `ActorContext` một thuộc tính `actorId` mặc định `null`. Ở lượt A, lấy context từ container rồi ghi `42`. Gọi `forgetScopedInstances()` để mô phỏng kết thúc lượt, sau đó resolve ở lượt B trước khi gán actor mới. Với `singleton`, B đọc lại `42`. Với `scoped`, B đọc `null`. Có một ca thứ ba dễ bỏ sót. Nếu một singleton giữ `ActorContext` trong constructor, việc xóa scoped instance khỏi container vẫn để singleton giữ reference cũ. B có thể đọc `42` qua singleton đó ngay cả khi `make(ActorContext::class)` trả context mới.

Giữ state theo actor ở dependency ngắn hạn, hoặc truyền actor ID trực tiếp vào phương thức. Chọn singleton khi đối tượng có thể dùng lại an toàn giữa các lượt. Queue daemon của Laravel 12.56.0 có đường reset scope trong `QueueServiceProvider::registerWorker()`. Bảng trên kiểm hành vi của container khi reset được gọi. Khi triển khai runtime lâu sống, hãy chạy hai lượt liên tiếp trên cùng worker để kiểm lúc reset thực sự diễn ra và cả state mà code tự giữ. Xem [ca Octane](/blogs/performance/laravel-octane-pha-dao) và [Service Provider Bootstrapping](/blogs/laravel/laravel-service-provider-bootstrapping).

Các kết quả trên được đối chiếu với `Container::resolve()`, `build()` và `forgetScopedInstances()` ở Laravel 12.56.0. Contextual binding và tham số override có thể dẫn một lần resolve đi qua nhánh build riêng. Khi các lần resolve có tham số hoặc dùng package cung cấp binding, kiểm identity theo chính lời gọi mà ứng dụng sử dụng.
