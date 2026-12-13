---
title: "Exception Handling và Logging trong Laravel: Report, Render và Trace"
excerpt: "Theo exception từ nơi phát sinh đến HTTP response hoặc queue failure; cấu hình report, render và log có ngữ cảnh an toàn."
date: 2026-10-28
order: 21
category: Laravel
tags: [laravel, exceptions, logging, observability, debugging]
---

Exception là luồng điều khiển cho tình huống không thể hoàn thành hành động bình thường. Mục tiêu là giữ nguyên nguyên nhân, chuyển lỗi thành phản hồi phù hợp cho client và để đội vận hành điều tra được mà không làm lộ dữ liệu nhạy cảm.

## Propagate, report và render

Nếu không có lớp hiện tại xử lý có ý nghĩa, để exception lan tới exception handler. Bắt lỗi chỉ để trả `null` hoặc response chung sẽ che mất nguyên nhân và làm caller tưởng thao tác thành công. Catch tại boundary khi có thể phục hồi, chuyển đổi thành lỗi domain, hoặc bổ sung ngữ cảnh rồi ném tiếp.

Laravel 13 cấu hình exception trong `bootstrap/app.php` qua `withExceptions`. `report` quyết định cách ghi nhận; `render` quyết định HTTP response. Một exception có thể được report nhưng trả response an toàn, hoặc được đánh dấu không cần report lặp lại.

```php
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\Request;

->withExceptions(function (Exceptions $exceptions): void {
    $exceptions->render(function (DomainUnavailable $e, Request $request) {
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Service unavailable'], 503);
        }

        return response()->view('errors.unavailable', status: 503);
    });
})
```

Không trả stack trace, SQL, đường dẫn nội bộ hay secret cho client production. `APP_DEBUG` phải tắt ở production. Content negotiation cần nhất quán: client JSON nhận JSON, trình duyệt nhận trang lỗi phù hợp.

## Loại lỗi và HTTP semantics

Validation thường trở thành redirect kèm error bag cho web hoặc 422 cho JSON; authentication thiếu thường là 401/redirect tùy guard; authorization thất bại là 403; tài nguyên không tồn tại là 404. Chọn status phản ánh điều client có thể làm tiếp, không dùng 200 cho lỗi nghiệp vụ.

Validation/authorization/framework exception đã có mapping mặc định. Không viết handler tổng quát làm mất behavior này. Với lỗi domain, tạo exception có tên và ý nghĩa rõ, rồi map ở boundary HTTP hoặc để handler Laravel xử lý.

`report($exception)` ghi exception theo logging pipeline và cho phép tiếp tục luồng hiện tại; gọi helper này không tự khôi phục thao tác thất bại. Tránh `catch (Throwable)` bao toàn ứng dụng. Nếu bắt để chuyển response, vẫn phải report hoặc xử lý recovery thực sự.

## Logging có ngữ cảnh nhưng không lộ dữ liệu

Log channel chọn đích ghi và cách vận chuyển; log context thêm thông tin để nối sự kiện như request ID, actor ID dạng phù hợp, resource ID và operation. Không ghi password, bearer token, cookie, session ID đầy đủ hay payload nhạy cảm. Dùng structured context thay cho nối chuỗi khó tìm kiếm.

```php
Log::warning('Payment provider request failed', [
    'order_id' => $order->id,
    'provider' => $providerName,
    'request_id' => $requestId,
    'exception' => $exception::class,
]);
```

Chọn level theo khả năng hành động: debug cho chẩn đoán, info cho mốc vận hành, warning cho trạng thái bất thường có thể tiếp tục, error cho thao tác thất bại. Log không thay metric, trace hay alert; các lỗi lặp cần có tín hiệu và ngưỡng để phát hiện.

## HTTP và queue có lifecycle khác nhau

HTTP exception kết thúc request và tạo response. Queue job có retry, backoff, timeout, failed job và hook riêng; log lỗi không đồng nghĩa job đã được xử lý. Đảm bảo job idempotent trước retry và dùng `failed()`/failed-job tooling theo nhu cầu vận hành. Tránh ghi cùng exception nhiều lần ở mọi tầng.

## Chọn boundary để chuyển exception

Exception nên nói điều gì không thể tiếp tục, không chỉ lặp implementation detail. Provider timeout có thể retry; domain conflict cần phản hồi 409 hoặc yêu cầu client làm mới; record không tồn tại thường là 404. Giữ exception gốc làm `previous` khi bọc lỗi để trace còn nguyên nhân.

```php
try {
    $gateway->charge($payment);
} catch (ConnectionException $exception) {
    throw new PaymentProviderUnavailable(previous: $exception);
}
```

Catch ở adapter để chuyển ngoại lệ thư viện thành ngôn ngữ domain; application layer quyết định retry/compensation; HTTP handler ánh xạ lỗi ra response. Đừng phụ thuộc tên class của SDK ở controller khắp nơi. Tránh catch `Throwable` để API luôn trả 200: lỗi như `TypeError` không phải business rejection.

## Report một lần, render theo client

Nếu log tại service rồi throw tiếp, handler có thể report lại. Chọn một tầng chịu trách nhiệm report hoặc loại lỗi khỏi report lặp. Callback render cần giữ status/header phù hợp và chọn JSON hay HTML theo request. Không trả nguyên văn exception message vì có thể lộ SQL, table name hoặc input; trả error code ổn định, log chi tiết nội bộ.

## Observability và dữ liệu nhạy cảm

Log context nên có request ID/job UUID, operation, resource ID và dependency. Không log toàn bộ request/response; redact authorization header, cookie và thông tin cá nhân. Log structured JSON giúp truy vấn; tránh log từng row trong batch lớn để log pipeline không thành bottleneck.

Metric trả lời “bao nhiêu và kéo dài bao lâu”; trace cho thấy request đi qua service nào; log giải thích sự kiện cụ thể. Alert theo tỷ lệ lỗi/latency/ngưỡng, không alert cho từng exception. Queue có thể report ở mỗi attempt; phân biệt job đang retry với job đã exhausted, đồng thời bảo vệ dữ liệu lưu trong `failed_jobs` bằng quyền truy cập và retention.

## Kiểm thử lỗi

Feature test nên xác nhận status, cấu trúc response, không rò stack trace và nội dung lỗi phù hợp. Unit test cho mapping domain exception; queue test cho retry/failure path. Tránh phụ thuộc vào nguyên văn log của package/vendor vì dễ đổi theo phiên bản; kiểm tra behavior và dữ liệu context do ứng dụng sở hữu.

Bao phủ JSON/HTML negotiation, exception được report một lần, giữ `previous`, response 500 không lộ trace/secret, và job thất bại sau số attempt dự kiến. Fake logger hữu ích cho interaction test; thêm integration path để chắc callback thực sự được đăng ký từ `bootstrap/app.php`.

## Checklist ôn tập

1. Chỉ ra nơi nên bắt exception và nơi nên để nó lan tới handler.
2. Map lỗi domain thành response web và JSON có status đúng.
3. Thiết kế log context hữu ích nhưng không chứa bí mật.
4. Phân biệt HTTP failure, job retry và job đã vào failed queue.

Tham khảo: [Error Handling](https://laravel.com/docs/13.x/errors), [Logging](https://laravel.com/docs/13.x/logging), [Queues](https://laravel.com/docs/13.x/queues).
