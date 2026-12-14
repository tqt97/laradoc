---
title: "Tích hợp dịch vụ ngoài trong Laravel: HTTP Client, Mail và Notifications"
excerpt: "Gọi API ngoài có timeout và retry có kiểm soát; gửi mail/thông báo qua queue và kiểm thử tích hợp mà không tạo request thật."
date: 2026-12-03
order: 17
category: Laravel
tags: [laravel, http-client, notifications, mail, integration]
---

Gọi dịch vụ ngoài là ranh giới không tin cậy: mạng có thể chậm hoặc mất, provider có thể giới hạn tốc độ, response có thể sai schema và request có thể được xử lý dù client timeout. Laravel cung cấp HTTP Client, Mail và Notifications; ứng dụng vẫn phải quyết định timeout, retry, idempotency và cách phục hồi.

## HTTP Client: timeout trước, retry có điều kiện

Đặt timeout hữu hạn để request không giữ worker vô thời hạn. Chọn connect timeout và overall timeout theo SLO. Laravel HTTP Client không tự ném exception cho mọi response 4xx/5xx; phải kiểm tra `successful()`, `throw()` hoặc map status thành lỗi domain rõ ràng.

```php
use Illuminate\Support\Facades\Http;

$response = Http::baseUrl(config('services.billing.url'))
    ->withToken(config('services.billing.token'))
    ->acceptJson()
    ->connectTimeout(2)
    ->timeout(5)
    ->retry(2, 200, throw: false)
    ->post('/charges', $payload);

if ($response->failed()) {
    // Map status/payload thành kết quả hoặc exception theo hợp đồng provider.
}
```

Retry chỉ an toàn khi thao tác có thể lặp: dùng idempotency key cho tạo thanh toán/đơn hàng, giới hạn số lần và thời gian tổng, tôn trọng `Retry-After` nếu có. Không retry lỗi validation 4xx như thể đó là lỗi mạng. Cân nhắc đưa tích hợp chậm vào queue; job phải idempotent vì queue cũng có thể giao lại.

HTTP client trả về `Response`; phân loại `successful`, `clientError`, `serverError` và status trước khi parse body. Response 200 với JSON sai schema cũng là lỗi integration. Parse vào DTO có cấu trúc thay vì chuyển `response->json()` tùy ý vào domain. Đặt base URL/credentials qua config; allowlist host khi URL đến từ input để tránh SSRF, và không mang bearer token theo redirect tới host không tin cậy.

Backoff có jitter tránh worker retry đồng thời; giới hạn tổng retry theo deadline nghiệp vụ. Laravel `retry()` tiện cho policy cơ bản nhưng không phải circuit breaker; khi provider lỗi liên tục, cần rate limit/queue pause hoặc breaker ở tầng integration để tránh làm cạn worker. Ghi latency, status class, attempt count và provider request ID, nhưng redact token/payload. Timeout không chứng minh provider chưa xử lý request; tra cứu bằng idempotency key trước khi tạo giao dịch mới.

## Mail và Notification giải quyết mục đích khác nhau

Mailable mô tả email có cấu trúc; Notification biểu diễn một thông báo gửi qua một hay nhiều channel cho một notifiable. Chọn theo nhu cầu: email transactional có template riêng có thể là Mailable; thông báo đa kênh cho user thường phù hợp Notification.

Gửi email sau khi transaction commit hoặc queue delivery để không giữ HTTP request lâu. Queueing giảm latency nhưng tạo eventual delivery: cần theo dõi failed jobs, retry và duplicate. Email không phải bằng chứng rằng người nhận đã đọc; lưu trạng thái gửi theo nhu cầu nghiệp vụ, không dùng log SMTP làm trạng thái domain duy nhất.

Không để secret provider trong source hoặc nội dung log. Escape nội dung người dùng trong template, kiểm soát recipient, và không đưa thông tin nhạy cảm vào subject/body nếu không cần.

Mailable mô tả email có cấu trúc; Notification chọn channel qua `via()` cho từng notifiable và có thể lưu database notification để hiển thị trong app. Các channel có failure mode riêng: SMTP/API mail, database insert, SMS provider. Một notification nhiều channel có thể thành công một phần; không giả định chúng atomic.

Queue notification sau khi transaction commit để worker nhìn thấy model đã lưu. Nếu snapshot nội dung phải phản ánh đúng thời điểm phát sinh, serialize DTO/value cần thiết thay vì chỉ đọc trạng thái mới nhất khi job chạy. Retry có thể gửi trùng; dùng delivery key/trạng thái dispatch nếu nghiệp vụ cần dedupe. Email provider có khả năng idempotency khác nhau nên cần kiểm tra hợp đồng cụ thể.

## Test mà không gọi mạng thật

Dùng `Http::fake()` để cố định response và xác minh request được gửi đúng endpoint/header/body; gọi `Http::preventStrayRequests()` trong test suite để bắt request chưa được fake. Bao phủ success, timeout/connection failure, response 4xx/5xx và retry behavior.

`Mail::fake()` và `Notification::fake()` kiểm tra việc dispatch đến đúng người nhận và đúng loại message, nhưng không xác minh cấu hình SMTP/API provider. Integration test riêng trên sandbox có thể xác minh credentials, template rendering và provider contract mà không chạy trong mọi unit test.

Với HTTP fake, assert URL, method, header đã redact, payload và số lần attempt; test response 500 không nên pass chỉ vì client không ném exception cho status error theo mặc định. Với mail/notification, kiểm tra recipient, channel và dữ liệu template mà không gửi thật. Contract test định kỳ với sandbox phù hợp để kiểm tra field/API version của provider.

## Checklist ôn tập

1. Phân biệt network exception với HTTP 500 và HTTP 422.
2. Thiết kế idempotency key cho thao tác tạo charge có thể retry.
3. Chuyển gửi email chậm sang queue và xử lý failed delivery.
4. Test endpoint bằng fake và ngăn request thật lọt ra ngoài.

Tham khảo: [HTTP Client](https://laravel.com/docs/13.x/http-client), [Mail](https://laravel.com/docs/13.x/mail), [Notifications](https://laravel.com/docs/13.x/notifications), [Queue transactions](https://laravel.com/docs/13.x/queues#jobs-and-database-transactions).
