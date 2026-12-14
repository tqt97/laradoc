---
title: "Laravel Pipeline: Thứ tự middleware, short-circuit và đường response"
excerpt: "Dùng marker để kiểm lớp nào chạy, khi nào pipeline trả sớm và cách exception đi qua pipeline thường hoặc HTTP."
date: 2026-04-18
category: Laravel
image: /prezet/img/ogimages/blogs-laravel-pipeline-pattern.webp
tags: [laravel, pipeline, design-patterns, middleware, refactoring]
---

Middleware B từ chối request và trả `403` trước khi gọi `$next`. Controller dừng ở đâu thì dễ đoán. Phần dễ nhầm hơn là đoạn code sau `$next` ở middleware A, vốn đã gọi B, vẫn có thể nhận response `403` và chạy tiếp.

## Đọc onion model từ dấu vết thực thi

Đây là fixture dùng `Illuminate\Pipeline\Pipeline` thuần. Lưu file ở thư mục gốc của Laravel và chạy bằng PHP. Đổi `$blocked` giữa `false` và `true` để thấy đường vào và đường ra.

```php
<?php

require __DIR__.'/vendor/autoload.php';

use Illuminate\Pipeline\Pipeline;
use Symfony\Component\HttpFoundation\Response;

$trace = [];
$blocked = true;

$a = function ($request, $next) use (&$trace) {
    $trace[] = 'A in';
    $response = $next($request);
    $trace[] = 'A out';

    $response->headers->set('X-Outer', 'A');

    return $response;
};

$b = function ($request, $next) use (&$trace, $blocked) {
    $trace[] = 'B in';

    if ($blocked) {
        return new Response('Forbidden', 403);
    }

    $response = $next($request);
    $trace[] = 'B out';

    return $response;
};

$response = (new Pipeline())
    ->send('request-demo')
    ->through([$a, $b])
    ->then(function () use (&$trace) {
        $trace[] = 'destination';

        return new Response('Created', 201);
    });

echo implode(' → ', $trace).PHP_EOL;
echo $response->getStatusCode().' '.$response->headers->get('X-Outer').PHP_EOL;
```

| Ca | Trace | Kết quả |
| --- | --- | --- |
| Cho qua | `A in → B in → destination → B out → A out` | `201`, header `X-Outer: A` |
| Chặn tại B | `A in → B in → A out` | `403`, vẫn có `X-Outer: A`, không chạy đích |

`send()` đặt giá trị đầu vào, `through()` khai báo thứ tự lúc đi vào, còn `then()` đặt hàm đích. Trong Laravel 12.56.0, `Pipeline::then()` lấy `array_reverse($this->pipes())` trước khi `array_reduce()`. Với `[A, B]`, bước reduce bọc B quanh đích trước, rồi bọc A quanh B. Nếu bọc theo danh sách chưa đảo, B sẽ nằm ngoài A. `thenReturn()` đặt đích trả lại giá trị nhận được. Với pipe dạng tên class, truyền container vào pipeline để nó resolve class và gọi `handle()` theo mặc định.

## Short-circuit khác exception

Thay response `403` trong fixture bằng `throw new RuntimeException('denied')`. Pipeline thuần ném exception ra caller. `A out` sau lời gọi `$next` không chạy. Đặt thao tác dọn dẹp vào `finally` quanh `$next` nếu cần chạy cả khi có exception. Đối với HTTP, Kernel và Router dùng `Illuminate\Routing\Pipeline`. Khi passable là `Illuminate\Http\Request` và container có exception handler, pipeline này có thể render lỗi thành response trong lớp bọc phía trong. Khi đó middleware ngoài có thể nhận response và chạy đoạn sau `$next`. Để kiểm middleware gắn header lỗi, chạy thêm ca ném `HttpException(403)` qua route HTTP và kiểm cả status lẫn header. Các nhánh lỗi trong chính exception handler có thể cho kết quả khác.

Nếu chỉ cần tuần tự gọi vài hàm với thứ tự cố định, viết chúng trực tiếp để người đọc thấy ngay kiểu dữ liệu và điểm trả về. Pipeline phù hợp khi danh sách bước cần cấu hình hoặc từng bước thực sự cần bọc và dừng luồng. Short-circuit điều khiển bước nào được chạy, nên các tác động đã thực hiện trước đó vẫn cần hợp đồng transaction hoặc bù trừ riêng. Xem [Pipeline nghiệp vụ theo kênh](/blogs/architecture/pipeline-pattern) nếu cần chọn mô hình workflow, và [Middleware Mechanics](/blogs/laravel/laravel-middleware-mechanics) nếu cần tìm các middleware thực sự được lắp vào một route.
