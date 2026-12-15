---
title: "Laravel Observability: trace request, queue và dependency"
excerpt: "Kết nối log, metric và trace bằng context ổn định; điều tra latency/error mà không làm lộ dữ liệu hoặc tạo cardinality bùng nổ."
date: 2026-04-18
category: Laravel
image: /prezet/img/ogimages/blogs-laravel-debugging-observability-strategy.webp
tags: [laravel, debugging, observability, logging, tracing]
---

Observability là khả năng suy ra trạng thái nội bộ từ telemetry đủ cấu trúc. Logs ghi sự kiện có ngữ cảnh; metrics đo xu hướng/độ phân bố theo dimension giới hạn; traces nối các span của một operation qua service. Không công cụ nào tự giải thích nguyên nhân nếu thiếu contract, sampling và ownership.

## Theo dõi một request và job

Tạo request/trace ID ở edge hoặc middleware, validate ID từ upstream theo policy và gắn vào structured log. Khi dispatch job, truyền correlation/trace context có giới hạn vào payload; worker tạo span mới liên kết trace cha thay vì giả định HTTP request còn sống. Ghi route template, queue, job class và dependency operation; tránh dùng raw URL/user input làm metric label.

```php
Log::warning('Payment provider timeout', [
    'request_id' => $requestId,
    'payment_id' => $paymentId,
    'provider' => 'primary',
    'attempt' => $attempt,
]);
```

Không log authorization header, password, reset token, raw payment data hoặc toàn bộ request body. User ID/email có thể là PII và tạo high-cardinality; dùng định danh pseudonymous/controlled context theo policy. Correlation ID không phải secret và không được dùng làm authorization.

## Từ tín hiệu đến điều tra

- **Metrics:** request rate, error ratio, p95/p99 latency, DB/dependency latency, queue age/backlog, retry/dead-letter count. Dùng labels có cardinality giới hạn như route template/status family.
- **Logs:** lỗi có stack trace và business identifier đã redact; giữ exception class, deploy version, request/trace ID.
- **Traces:** span cho middleware/controller/DB/external call/queue handoff; ghi duration, status và retry. Sampling phải giữ trace lỗi/chậm theo policy, không ghi mọi payload.

Tách latency user-facing khỏi queue wait và job execution. Nếu endpoint trả 202, trace kết thúc ở acceptance; job có trace/span riêng. Một correlation ID giúp tìm log, nhưng distributed tracing cần propagation context đúng giữa HTTP, broker và worker.

## Alert và debug workflow

Alert theo SLO/error budget và symptom người dùng thay vì mọi exception. Khi incident: xác nhận blast radius/time window, so deploy/config, trace một request đại diện, xác định bottleneck, kiểm downstream saturation và chọn mitigation có rollback. Debug toolbar/profiler chỉ bật an toàn ở local/staging; production instrumentation phải bảo vệ endpoint, giới hạn sampling và không leak nội bộ.

Kiểm telemetry khi log sink down, trace exporter chậm, queue retry và deploy mới. Monitoring pipeline cũng tiêu tốn CPU/network/storage; đo overhead và retention. Một stack observability đắt tiền không bù cho log không có context, metric label vô hạn hay thiếu runbook/owner.
