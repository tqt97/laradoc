---
title: "Case study Laravel 13: thiết kế luồng đặt hàng và thanh toán"
excerpt: "Case study thiết kế hệ thống thực tế sử dụng Laravel: database, cache, queue, event-driven, scaling và xử lý production."
date: 2026-09-30
category: Advanced Laravel
image: /prezet/img/ogimages/series-laravel-advanced-system-design.webp
tags: [laravel, system-design, architecture, scaling, backend]
order: 15
---

Đây là bài quan trọng nhất trong series.

> Không còn học từng phần
> → Mà là ghép tất cả lại thành 1 system hoàn chỉnh

## 1. Bài toán

Thiết kế hệ thống:

E-commerce (giống Shopee/Lazada mini)

### Yêu cầu

* User đăng ký / đăng nhập
* Xem sản phẩm
* Đặt hàng
* Thanh toán
* Gửi email

### Non-functional

* Scale: 1M user
* Performance cao
* Không double payment

## 2. High-Level Architecture

```txt
Client
  ↓
API (Laravel)
  ↓
Services
  ↓
Database + Cache + Queue
```

### Components

* API Layer
* Service Layer
* Queue
* Cache
* DB

## 3. Database Design

### Tables

* users
* products
* orders
* order_items
* payments

### Index

```sql
(user_id, status, created_at)
```

### Insight

* Optimize theo query

## 4. API Design

### Endpoint

```http
POST /orders
GET /products
POST /payments
```

### Idempotency

```http
Idempotency-Key
```

## 5. Caching Strategy

### Use case

* Product list

```php
Cache::remember('products', 60, fn() => Product::all());
```

### Fix stampede

* Cache lock

## 6. Queue Design

### Jobs

* SendEmail
* ProcessPayment

### Idempotent

```php
if ($processed) return;
```

## 7. Event-Driven Flow

```
OrderCreated
 → ProcessPayment
 → PaymentProcessed
 → SendEmail
```

### Insight

* Decoupled
* Scalable

## 8. Handling Payment (Critical)

### Problem

* Retry → double charge

### Fix

* Idempotency key
* Unique DB constraint

## 9. Scaling Strategy

### 1. Horizontal scaling

* Multiple app servers

### 2. Cache (Redis)

### 3. DB read replica

## 10. Failure Handling

### Case

* Payment service down

### Fix

* Retry
* Queue
* Fallback

## 11. Observability

* Log
* Metrics
* Tracing

## 12. Real Bug 💀

### Scenario

* Queue retry
* Payment chạy 2 lần

### Fix

* Idempotency

## 13. Anti-pattern

* Không cache
* Không idempotent
* Sync mọi thứ

## 14. Mindset Senior

Junior:

> "Build feature"

Senior:

> "Design system chịu tải"

## 15. Interview Questions

<details open>
<summary>1. Thiết kế e-commerce như thế nào?</summary>

DB + Cache + Queue + Event

</details>

<details open>
<summary>2. Làm sao tránh double payment?</summary>

Idempotency

</details>

<details open>
<summary>3. Scale system như thế nào?</summary>

Cache + replica + queue

</details>

<details open>
<summary>4. Tại sao dùng event?</summary>

Decouple

</details>

<details open>
<summary>5. Bug thường gặp?</summary>

Retry + duplicate

</details>

## Kết luận

Đây là cách thiết kế system thực tế.

> Không có silver bullet
> → chỉ có trade-off

## 16. Chốt yêu cầu và giả định

Không thiết kế từ “1M user” vì đó không phải tải hệ thống. Hỏi active users, peak requests/second, tỷ lệ đọc/ghi, kích thước cart, latency mục tiêu, vùng triển khai, SLA payment provider, retention và mức mất dữ liệu chấp nhận được. Giả định cho bài tập: một region, MySQL primary, catalog read-heavy, checkout phải bảo toàn tồn kho và không charge trùng; email có thể trễ. Ghi giả định để sizing không giả vờ là sự thật.

Tính sơ bộ: peak RPS = active users đồng thời × requests/user/second; nhân với hệ số burst và kiểm chứng bằng load test. Connection pool là giới hạn: số app workers × connections/worker phải nằm trong budget DB cùng queue workers và admin jobs. Thêm app server không giúp nếu DB connections/query capacity đã cạn.

## 17. Invariant và state machine

Đơn hàng có state `pending_payment`, `paid`, `payment_failed`, `cancelled`; payment có `initiated`, `authorized`, `captured`, `failed`, `unknown`. Chuyển state chỉ qua lệnh hợp lệ, dùng optimistic version/row lock nếu cạnh tranh. Không đánh dấu `paid` dựa trên browser redirect; xác minh webhook/provider API. `unknown` là trạng thái thật khi request timeout sau khi provider có thể đã xử lý; reconciliation truy vấn provider bằng merchant reference.

Schema tối thiểu: `orders`, `order_items` (snapshot SKU/name/price/currency/quantity), `payments` (provider reference, status, amount), `inventory_reservations`, `idempotency_records`, `outbox_messages`. Unique constraints: idempotency scope/key, provider event ID, merchant payment reference và reservation theo order/SKU. Giá tính bằng integer minor unit + currency. Client không quyết định giá/tổng tiền.

## 18. Checkout flow và ranh giới atomic

1. Validate input + authorize cart; canonicalize lines, currency và request fingerprint.
2. Trong một transaction: claim idempotency key; lock hoặc conditional decrement tồn kho; tạo order/lines với giá chụp tại thời điểm mua; tạo payment intent nội bộ và outbox event; commit.
3. Worker gọi provider ngoài transaction bằng key ổn định theo payment ID. Ghi kết quả có điều kiện; timeout chuyển `unknown`, không tạo payment mới tùy tiện.
4. Webhook kiểm tra signature trên raw body, timestamp/replay window và unique provider event ID; cập nhật trạng thái hợp lệ một lần và ghi outbox.
5. Consumer gửi email/cập nhật read model; duplicate-safe. Expire reservation bằng job idempotent. Reconciliation định kỳ xử lý payment/order lệch trạng thái.

## 19. Laravel implementation outline

```php
final class PlaceOrder
{
    public function handle(PlaceOrderData $data): Order
    {
        return DB::transaction(function () use ($data) {
            $order = Order::createPending($data);
            foreach ($data->lines as $line) {
                $affected = DB::table('inventory')
                    ->where('sku', $line->sku)
                    ->where('available', '>=', $line->quantity)
                    ->decrement('available', $line->quantity);
                if ($affected !== 1) {
                    throw new InsufficientInventory($line->sku);
                }
                $order->items()->create($line->snapshot());
            }
            OutboxMessage::record('PaymentRequested.v1', ['order_id' => $order->id]);
            return $order;
        }, attempts: 3);
    }
}
```

Code phác thảo cần unique constraints, xử lý số lượng line trùng SKU, release reservation khi lỗi/timeout, và không thực hiện HTTP trong closure có thể retry.

## 20. Cache, queue, consistency và vận hành

Cache catalog theo query/filter/version, không cache quyền hoặc tồn kho checkout làm nguồn sự thật. Invalidate sau commit và chấp nhận stale catalog ngắn hạn. Queue dùng outbox relay, retries có backoff+jitter; theo dõi tuổi message lớn nhất, throughput và DLQ. Đặt timeout HTTP, DB statement, worker job và request theo deadline tổng. Read replica chỉ cho truy vấn chịu được lag. Scale theo bottleneck đã đo, không theo “microservices”.

Định nghĩa SLO, ví dụ tỷ lệ checkout thành công và latency p95, rồi alert theo user impact. Gắn `request_id`, `order_id`, `payment_id`, `event_id` vào log/trace; redact PII/payment secrets. Dashboard cần DB saturation, lock/deadlock, queue lag, provider timeout/error, webhook lag, unknown payments và inventory reservation age. Runbook phải có thao tác pause consumer, replay event, reconcile payment và hoàn tác release.

## 21. Bài tập thiết kế

* Hai checkout cuối cùng mua cùng một SKU: invariant nào và SQL nào chọn người thắng?
* Provider charge thành công nhưng app timeout: state nào, cách đối soát nào?
* Webhook tới trước response đồng bộ: transition nào được phép?
* Outbox gửi trùng: consumer dedupe ở đâu?
* DB connection pool đạt ngưỡng: metric nào xác nhận, giảm tải ra sao?

Với mỗi câu, ghi sequence, transaction boundary, constraint, retry behavior và cách quan sát; đây là đáp án có thể review được, không phải danh sách công nghệ.
