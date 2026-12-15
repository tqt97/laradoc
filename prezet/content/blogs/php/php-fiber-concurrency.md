---
title: "PHP Fibers: primitive suspend/resume, không phải async runtime"
excerpt: "Hiểu ranh giới của Fiber, scheduler và non-blocking I/O; tránh nhầm concurrency với parallelism hoặc loại bỏ race condition."
date: 2026-04-18
category: PHP
image: /prezet/img/ogimages/blogs-php-php-fiber-concurrency.webp
tags: [php, fiber, concurrency, asynchronous, internals]
---

Fiber là primitive cho phép suspend một call stack PHP và resume nó sau đó. Nó không tự tạo event loop, scheduler, non-blocking socket, cancellation policy hay thread pool. Muốn chờ nhiều I/O đồng thời, ứng dụng cần runtime/thư viện điều phối Fiber và các API I/O có thể nhường quyền.

## Quan sát vòng đời suspend/resume

```php
<?php

$fiber = new Fiber(static function (): string {
    $value = Fiber::suspend('waiting');

    return 'received: '.$value;
});

$suspendedValue = $fiber->start();       // 'waiting'
$fiber->resume('response from caller');
$result = $fiber->getReturn();            // 'received: response from caller'
```

`start()` chạy Fiber đến khi nó suspend hoặc kết thúc. `resume()` tiếp tục tại điểm suspend; giá trị truyền vào trở thành kết quả của lời gọi `Fiber::suspend()`. `getReturn()` chỉ đọc được sau khi Fiber kết thúc bình thường. Vòng đời, mapping Fiber với request và cách chuyển exception vẫn là trách nhiệm của lớp điều phối.

## Fiber không đồng nghĩa với concurrency tự động

Nếu chương trình gọi một hàm blocking thông thường bên trong Fiber, lời gọi đó vẫn block thread/process đang chạy. Chỉ các API được tích hợp với scheduler mới có thể suspend thay vì chặn. Vì vậy đổi một vòng lặp tuần tự thành nhiều Fiber mà không có scheduler và non-blocking I/O thường không giảm latency.

Concurrency là xen kẽ tiến trình; parallelism là thực thi đồng thời trên nhiều core. Fiber tự thân không chạy PHP code song song trên nhiều core. Runtime khác có thể dùng process/thread để đạt parallelism, nhưng đó là tầng khác với primitive Fiber.

Cooperative scheduling cũng không loại race condition. Hai Fiber có thể xen kẽ giữa các điểm suspend: một đoạn “đọc số dư, rồi ghi số dư” có thể bị Fiber khác chen vào nếu thao tác chứa điểm nhường hoặc đi qua scheduler. Bảo vệ invariant bằng transaction, atomic operation, lock/fencing hay version check tùy tài nguyên; đừng dựa vào giả định “một thread nên không thể có race”.

## Khi nào dùng và cần kiểm gì

Fiber hữu ích cho thư viện/runtime muốn giữ cú pháp tuần tự trong khi scheduler quản lý I/O chờ, hoặc để xây abstraction concurrency cấp cao. Ở tầng ứng dụng, ưu tiên API concurrency của framework/runtime nếu nó cung cấp giới hạn, timeout, exception propagation và cancellation rõ ràng; tự điều phối Fiber là thêm một scheduler cần vận hành.

Trước khi áp dụng, xác nhận các dependency I/O thật sự non-blocking và được tích hợp; đặt giới hạn số tác vụ đồng thời; truyền deadline; xử lý lỗi từng tác vụ và hủy công việc còn lại theo contract. Kiểm cùng lúc hai loại workload: I/O chờ nhiều và CPU-bound. Đo end-to-end latency, throughput, memory, connection count, error và hành vi khi một upstream timeout. Fiber không làm phép tính CPU-bound nhanh hơn; overhead và mức tăng concurrency có thể làm DB/upstream quá tải nếu không giới hạn.
