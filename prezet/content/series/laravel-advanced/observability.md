---
title: "Observability cho Laravel: logs, metrics, traces và SLO"
excerpt: "Xây dựng khả năng chẩn đoán production cho Laravel 13 với structured logging, correlation, metrics, tracing, health checks, alert và runbook."
date: 2026-09-14
category: Advanced Laravel
image: /prezet/img/ogimages/series-laravel-advanced-observability.webp
tags: [laravel, observability, logging, monitoring, production]
order: 18
---

Observability giúp suy ra trạng thái nội bộ từ tín hiệu hệ thống. Logging ghi sự kiện; metrics cho biết xu hướng/tỷ lệ; traces nối một request qua database, queue và service. Ba tín hiệu bổ trợ nhau, không tín hiệu nào thay được thiết kế instrument có ý nghĩa.

## 1. Bắt đầu từ hành vi người dùng và SLO

Chọn chỉ số user-facing: tỷ lệ request thành công, latency p50/p95/p99, tỷ lệ checkout hoàn tất, thời gian hoàn thành job. SLO xác định mục tiêu trong cửa sổ thời gian; error budget cho biết có thể đổi tốc độ phát hành lấy độ tin cậy ra sao. Alert theo burn rate/impact thay vì cảnh báo mọi exception. Phân biệt availability endpoint với business success—HTTP 200 có thể chứa đơn hàng thất bại.

## 2. Structured logs và correlation

Log JSON với timestamp, severity, environment, service, request ID/trace ID, route template, job/event/order ID cần thiết. Không ghi raw request body mặc định. Redact password, token, session, payment data, PII theo chính sách. Laravel context/logging có thể gắn metadata; truyền correlation qua queue payload/headers một cách có chủ đích.

```php
Log::withContext([
    'request_id' => $requestId,
    'tenant_id' => $tenantId,
    'actor_id' => $user?->getAuthIdentifier(),
]);
```

Tránh dùng ID người dùng/tenant làm metric label vì cardinality cao; log/trace phù hợp cho identifier, metric dùng label hữu hạn như route template/status class/queue.

## 3. Metrics có hành động

Theo dõi request rate, error rate, latency histogram, DB pool saturation, slow queries, deadlock, cache hit ratio, queue depth/oldest age, failed/retried jobs, provider latency, outbox lag và worker memory/restarts. Mỗi dashboard nên trả lời câu hỏi chẩn đoán và có link từ alert tới runbook. Baseline theo traffic pattern; threshold cần phản ánh SLO và capacity.

## 4. Tracing xuyên async boundary

Trace HTTP middleware → query span → outbound HTTP → dispatch/job → consumer. Async queue có thể bắt đầu span mới nhưng giữ trace context parent/link và business correlation ID. Ghi span attributes đã redact; không serialize toàn bộ request hoặc model nhạy cảm. Sampling giảm chi phí nhưng cân nhắc giữ trace lỗi/slow trace.

## 5. Health, readiness và failure modes

Liveness xác nhận process còn hoạt động; readiness cho biết instance nhận traffic được. Không để health endpoint gọi nhiều dependency chậm khiến orchestrator restart toàn cụm. Có thể kiểm tra DB/Redis với timeout ngắn và phân loại degraded readiness. Queue worker health riêng: heartbeat, lag và throughput. Health check không thay synthetic transaction/monitor user journey.

## 6. Incident workflow

Runbook cho payment timeout nên gồm: xác định ảnh hưởng từ metric, tra trace theo payment/order ID, xem provider status, tạm dừng retry nếu có duplicate risk, chạy reconciliation, replay event an toàn, thông báo owner và ghi timeline. Giữ audit trail cho hành động vận hành. Sau incident, cập nhật alert/runbook và regression scenario, không chỉ thêm log.

## 7. Bài tập

Một queue chậm nhưng HTTP API xanh: chỉ số nào phân biệt broker backlog, worker saturation và provider chậm? Viết alert, dashboard, log fields và runbook; xác định PII nào tuyệt đối không được ghi.

## Tài liệu Laravel 13

* [Logging](https://laravel.com/docs/13.x/logging)
* [Notifications/queues](https://laravel.com/docs/13.x/queues)
* [Deployment and health route](https://laravel.com/docs/13.x/deployment)

## 8. Instrumentation trong Laravel

Dùng middleware để đo request tổng, query listener để tổng hợp query count/time, queue events để ghi thời lượng/attempt/failure, và HTTP client middleware để đo outbound call. Instrumentation phải nhẹ, sampling-aware và tách telemetry failure khỏi business request (buffer/export async khi phù hợp). Không log SQL bindings mặc định vì có thể chứa email, token hoặc PII. Với N+1, log fingerprint/count theo request và alert trên route hot path thay vì lưu cả SQL thô.

## 9. Cardinality, sampling và retention

Metric label phải có miền hữu hạn: route template, status class, driver, queue name. Không dùng raw URL, user ID, order ID hay exception message làm label. Trace sampling dựa vào head sampling rẻ nhưng có thể bỏ trace lỗi; tail sampling giữ lỗi/slow trace nhưng cần collector/storage hỗ trợ. Đặt retention/TTL theo mục đích incident và compliance, giới hạn payload span/log để chi phí không tăng theo traffic vô hạn.

## 10. Alert design

Alert nên nêu impact, threshold/window, owner, dashboard, runbook và hành động đầu tiên. Alert “queue depth > 100” thiếu ngữ cảnh nếu consumer nhanh; oldest-message age và SLA deadline hữu ích hơn. Phân biệt alert page ngay với ticket theo dõi. Suppress duplicate alert khi incident đã được nhận diện, nhưng tránh mute toàn bộ cảnh báo trong deploy.

## 11. Tái dựng một incident

Dùng trace ID từ request để nối DB span và outbound payment call; dùng order/payment ID để tìm async job/outbox; so timestamp và event version để biết thứ tự. Đồng bộ clock giữa máy và provider, giữ timezone UTC cho telemetry và lưu monotonic duration. Viết post-incident timeline dựa evidence, đánh dấu unknown thay vì suy đoán, rồi tạo action có owner/due date. Bài tập: p95 ổn nhưng 2% checkout nằm `unknown`—vì sao latency aggregate không đủ, tín hiệu nào phải tạo alert?
