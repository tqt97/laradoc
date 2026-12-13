---
title: "Queue Internals Deep Dive – At-least-once, Idempotency, Retry Strategy"
excerpt: "Phân tích sâu queue trong Laravel: delivery semantics, idempotency, retry, failure handling và các bug production thực tế."
date: 2026-06-10
category: Advanced Laravel
image: /prezet/img/ogimages/series-laravel-advanced-queue.webp
tags: [laravel, queue, redis, performance, distributed]
order: 8
---

Queue không chỉ là:

> "Đưa job vào background"

Nó là **distributed system thu nhỏ**.

Nếu bạn không hiểu rõ:

* Job có thể chạy 2 lần
* Data có thể sai
* Email có thể gửi 2 lần

## 1. Problem (Production thật)

Scenario:

```php
SendEmailJob::dispatch($user);
```

### Symptoms

* User nhận 2 email
* DB bị update 2 lần

Bug khó debug

## 2. Root Cause

Queue KHÔNG đảm bảo:

* Exactly-once execution

Thực tế:

Queue driver và cấu hình có delivery/visibility semantics khác nhau; Laravel không hứa exactly-once execution. Worker có thể xử lý lại sau crash, timeout hoặc mất acknowledgement, vì vậy thiết kế handler chịu duplicate.

## 3. At-least-once vs Exactly-once

### Delivery và execution semantics

Job có thể chạy lại khi worker chết, timeout hoặc ACK bị mất. Mức bảo đảm cụ thể phụ thuộc driver, cấu hình và vị trí lỗi; không khái quát “mọi Laravel queue là at-least-once” như một guarantee duy nhất. Thiết kế consumer để chịu duplicate vẫn là lựa chọn an toàn.

### Exactly-once (gần như không tồn tại)

* Cực khó
* Tốn chi phí cao

Thường phải simulate bằng idempotency

## 4. Idempotency (cực quan trọng)

> Chạy nhiều lần nhưng kết quả như 1 lần

### ❌ Sai

```php
$user->increment('points', 10);
```

Chạy 2 lần = +20 ❌

### ✅ Đúng

```php
DB::transaction(function () use ($user, $bonusId) {
    $claimed = DB::table('bonus_claims')->insertOrIgnore([
        'bonus_id' => $bonusId,
        'user_id' => $user->id,
    ]);

    if ($claimed === 1) {
        $user->newQuery()->whereKey($user->id)->increment('points', 10);
    }
});
```

Ràng buộc unique `(bonus_id, user_id)` cần tồn tại. Kiểm tra rồi update không nguyên tử khi hai worker cùng chạy.

### Cách chuẩn hơn (production)

Dùng unique constraint/claim record trong DB cho hiệu ứng nghiệp vụ. `Cache::add` có thể hữu ích như tối ưu giảm tải nhưng TTL hết hạn, eviction hoặc cache outage khiến nó không phải invariant lâu dài. Laravel có `ShouldBeUnique` và `WithoutOverlapping` để kiểm soát dispatch/chạy đồng thời; chúng dựa vào cache lock và không thay thế tính idempotent của nghiệp vụ.

## 5. Retry Strategy

### Vấn đề

* Job fail → retry
* Retry nhiều lần → duplicate effect

### Config

```php
public int $tries = 4;

public function backoff(): array
{
    return [10, 30, 60];
}
```

### Insight

* Retry không phải lúc nào cũng tốt

## 6. Job Failure Handling

### Handle

```php
public function failed(Exception $e)
{
    Log::error($e);
}
```

### Queue Failed Jobs

```bash
php artisan queue:failed
```

### Retry thủ công

```bash
php artisan queue:retry
```

## 7. Real Bug (Production 💀)

### Scenario

* User đặt hàng
* Job gửi email

### Issue

* Worker crash giữa chừng
* Job retry

Email gửi 2 lần

### Fix

* Idempotent logic
* Log gửi email

## 8. Queue Visibility Timeout

### Vấn đề

* Job chạy lâu
* Worker chết

Job được re-queue

### Fix

* Set timeout hợp lý

## 9. Distributed System Thinking

Queue = eventual consistency

### Rule

* Không assume job chạy 1 lần
* Luôn idempotent

## 10. Anti-pattern

#### ❌ Không idempotent

Bug production

#### ❌ Retry vô hạn

System overload

#### ❌ Logic phức tạp trong job

Khó debug

## 11. Tips & Tricks

* Log job execution
* Dùng unique key
* Monitor queue

## 12. Mindset Senior

Junior:

> "Queue chỉ để async"

Senior:

> "Queue là distributed system, phải đảm bảo consistency"

## 13. Interview Questions

<details open>
<summary>1. At-least-once là gì?</summary>

Job có thể chạy nhiều lần

</details>

<details open>
<summary>2. Idempotency là gì?</summary>

Chạy nhiều lần nhưng kết quả không đổi

</details>

<details open>
<summary>3. Làm sao tránh duplicate job?</summary>

Unique key + DB constraint

</details>

<details open>
<summary>4. Retry strategy là gì?</summary>

Retry job khi fail

</details>

<details open>
<summary>5. Tại sao email bị gửi 2 lần?</summary>

Job retry + không idempotent

</details>

## Kết luận

Queue không đơn giản.

> Nó là distributed system thu nhỏ.

Hiểu queue giúp bạn tránh bug production nghiêm trọng.

## 14. Timeout, retry_after và worker

`timeout` giới hạn thời gian worker xử lý; `retry_after` (hoặc visibility timeout của broker) quyết định khi job chưa acknowledge có thể được giao lại. Nếu timeout dài hơn retry_after, job cũ có thể vẫn chạy khi bản giao lại bắt đầu. Cấu hình theo driver, worker process manager, job timeout và giới hạn request bên ngoài; không copy một con số cho mọi queue. Horizon quản lý/quan sát Redis queues; nó không thay health check và capacity planning.

## 15. Dispatch sau commit và dữ liệu job

Dispatch trong transaction có thể khiến worker đọc trước khi record commit. Dùng `afterCommit`/`after_commit` theo cấu hình; nếu cần bảo đảm không mất message giữa DB commit và enqueue, dùng transactional outbox. Serialize ID/immutable scalar thay cả Eloquent graph; lúc handle, re-check existence, trạng thái và quyền nghiệp vụ. Job dài nên chia bước, checkpoint, giới hạn payload và memory.

## 16. Unique, overlap và giới hạn tốc độ

`ShouldBeUnique` ngăn dispatch trùng trong thời gian lock; `ShouldBeUniqueUntilProcessing` giải phóng khi bắt đầu. `WithoutOverlapping` khóa thực thi đồng thời theo key. Lock hết hạn/crash/cache backend có thể làm hành vi khác mong đợi, vì vậy vẫn cần atomic DB invariant. Rate limit job theo provider/API quota bằng middleware; phân biệt retry do rate limit với lỗi permanent. Queue priority có nguy cơ starvation; theo dõi tuổi job và phân queue có chủ đích.

## 17. Thiết kế retry và failure

Chỉ retry lỗi transient; backoff tăng dần có jitter. Đặt `tries`, `backoff`, `timeout`, `retryUntil`/deadline và `maxExceptions` phù hợp; tránh retry chồng lặp ở SDK + job + proxy. `failed()` dùng ghi nhận/alert, không giả định nó chạy trong cùng transaction. DLQ/failure store cần quy trình phân loại, sửa nguyên nhân và retry có kiểm soát. Job phải có business operation ID để operator tra cứu. Bài tập: worker charge thành công nhưng chết trước ACK; mô tả retry và chứng minh provider key/DB state khiến charge không lặp.

## 18. Routing queue theo class trong Laravel 13

Laravel 13 thêm `Queue::route()` để đặt connection/queue mặc định cho class job, interface, trait hoặc parent class ở service provider. Job vẫn có thể override route nếu cần; xác định precedence và kiểm tra để job critical không rơi vào queue mặc định ngoài ý muốn.

```php
Queue::route(ProcessVideo::class, connection: 'redis', queue: 'video');
Queue::route(ShouldRunOnReports::class, connection: 'sqs', queue: 'reports');
```

Attributes như `#[Tries]`, `#[Backoff]`, `#[Timeout]` và `#[FailOnTimeout]` cung cấp cách khai báo mới cho job behavior. Không khai báo cùng policy ở attribute, property và worker config mà không xác định nguồn ưu tiên. Timeout phải thống nhất với HTTP client timeout, `retry_after`/visibility timeout và shutdown grace period. Tham khảo [Laravel 13 Queues](https://laravel.com/docs/13.x/queues) và [release notes](https://laravel.com/docs/13.x/releases).
