---
title: "API Error Handling: exception mapping và response contract"
excerpt: "Chuẩn hóa lỗi client-facing mà vẫn giữ HTTP semantics, log correlation và framework rendering đúng cho từng exception."
date: 2026-04-18
category: API
image: /prezet/img/ogimages/blogs-api-global-exception-handler.webp
tags: [api, architecture, exception-handling, laravel]
---

Central exception handling là boundary chuyển lỗi nội bộ thành response public ổn định. Mục tiêu không phải bắt mọi exception rồi trả JSON giống nhau: validation, authentication, authorization, not found, conflict, rate limit và unexpected failure có status/semantics khác nhau. Giữ framework HTTP exception rendering khi nó đã đúng contract; override có chọn lọc những mapping mà API cần.

## Thiết kế error contract

```json
{
  "type": "https://api.example.test/errors/validation",
  "title": "Request validation failed",
  "code": "validation_failed",
  "status": 422,
  "detail": "One or more fields are invalid.",
  "errors": { "email": ["The email field is invalid."] },
  "request_id": "01J..."
}
```

Chọn một media type và schema ổn định cho API errors; `code` nên ổn định cho client logic, còn `title`/`detail` là nội dung hiển thị có thể đổi hoặc localize. `request_id` chỉ là correlation handle, không phải credential. Danh sách `errors` là extension của contract này và không nên echo input nhạy cảm.

Không đưa exception message, SQL, filesystem path, token hay stack trace vào public response. `detail` nên an toàn và đủ hướng dẫn client; `request_id` dùng tra log server-side. Field errors chỉ phản ánh input liên quan, không echo secret. Success envelope không bắt buộc phải có cùng shape với error envelope; status code và response body cần được định nghĩa trong API contract.

## Mapping theo exception, không theo catch-all

- Validation → 422 với field errors; redirect back/errors cho form web nếu đó là flow.
- Authentication/authorization → 401/403 theo protocol và endpoint.
- Resource missing → 404; state conflict hoặc optimistic concurrency → 409/412 tùy contract.
- Rate limit → 429 và `Retry-After` nếu server có thể tính thời gian.
- Tạm thời không phục vụ được dependency → 503 khi API có thể nhận diện trạng thái retryable; đặt `Retry-After` chỉ khi estimate có ý nghĩa.
- Unexpected exception → 500 generic response; chi tiết chỉ ở protected logs.

Đừng biến mọi `ModelNotFoundException` thành 404 nếu model nội bộ không phải resource public; context use case quyết định mapping. Tránh trả 200 cho lỗi vì làm hỏng retry/monitoring/client semantics. Chỉ đánh dấu retryable khi operation an toàn hoặc có idempotency contract; 500/503 không tự cho phép client retry một lệnh ghi mù. Đừng bắt Throwable rồi swallow; response fallback không được che lỗi fatal hoặc làm request có side effect trông như thành công.

## Laravel integration và observability

Đăng ký render mapping tại exception configuration/handler theo Laravel version và tách API JSON khỏi web HTML bằng request negotiation hoặc route boundary. Không ép JSON cho mọi request nếu ứng dụng còn web form. Middleware/proxy cần giữ correlation ID hợp lệ hoặc tạo ID mới; log structured exception class, route, request ID và user/tenant identifier đã redact.

Unexpected 5xx cần error monitoring; 4xx thường không cần stack trace mỗi request nhưng auth abuse, permission denial hoặc validation flood có thể cần metric/sampling. Không bỏ hết 4xx khỏi telemetry. Test từng mapping, `Accept` JSON/HTML, validation, authorization, not found, exception bất ngờ, response headers và bảo đảm không có secret/stack trace trong body/log public.
