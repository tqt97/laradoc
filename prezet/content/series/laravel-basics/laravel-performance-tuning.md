---
title: "Tối ưu hiệu năng Laravel: Đo, tìm bottleneck và xác nhận kết quả"
excerpt: "Quy trình profiling từ request đến DB/worker; đọc latency percentile, giới hạn PHP-FPM và xác minh tối ưu không làm sai hành vi."
date: 2026-09-24
category: Performance
image: /prezet/img/ogimages/series-laravel-basics-laravel-performance-tuning.webp
tags: [laravel, performance, optimization, cache, database]
order: 23
---

Khi hệ thống tăng traffic, bạn sẽ gặp:

* Response chậm
* CPU cao
* DB quá tải

Đây là lúc cần **Performance Tuning**.

## Performance Tuning là gì?

> Là quá trình tìm và tối ưu các điểm nghẽn (bottleneck) trong hệ thống.

## Xác định Bottleneck

3 nguồn chính

* CPU
* Database
* I/O (network, disk)

Không đo = không tối ưu

Ghi baseline trước khi sửa: throughput, p50/p95/p99 latency, error rate, CPU/RAM, query count/time, rows scanned, external-call latency và queue lag. Đo tải thực tế, cache state và kích thước dữ liệu; không so sánh một request warm-cache với một request cold-cache.

## Profiling Tools

### Laravel Debugbar

* Query
* Time execution

### Laravel Telescope

* Request
* Job
* Exception

### Log + APM

* Sentry
* New Relic

Profiler/debug toolbar dùng ở local/staging có kiểm soát; không bật công cụ ghi payload nhạy cảm trên production. Production APM nên sample, giới hạn retention và redact secrets/PII.

## Database Optimization (thường có tác động lớn; hãy đo)

### N+1 Query

❌ Sai:

```php
foreach ($users as $user) {
    echo $user->posts;
}
```

✅ Đúng:

```php
User::with('posts')->get();
```

### Index

```sql
CREATE INDEX idx_users_email ON users(email);
```

### Select field cần thiết

```php
User::select('id', 'name')->get();
```

## Caching Strategy

### Cache kết quả truy vấn

```php
Cache::remember('users', 60, fn() => User::all());
```

Đây là cache kết quả ở tầng ứng dụng; nó không phải database tự cache SQL plan/result. Key phải có scope và invalidation phù hợp.

### Config Cache

```bash
php artisan config:cache
```

### Route Cache

```bash
php artisan route:cache
```

### View Cache

```bash
php artisan view:cache
```

## Queue Optimization

* Đưa task nặng vào queue
* Tăng worker

## PHP-FPM Tuning

Ví dụ config:

```txt
pm.max_children = 50
pm.start_servers = 10
pm.min_spare_servers = 5
pm.max_spare_servers = 20
```

Không sao chép con số mẫu. Ước tính `max_children` từ RAM thực sự dành cho PHP chia cho RSS p95 của worker, chừa headroom cho OS/web server/agent; sau đó đo CPU, queueing và DB connection pool. Worker quá nhiều có thể làm database cạn connection hoặc tăng context switching.

## HTTP Optimization

* Gzip
* HTTP/2
* CDN

## Kết luận tối ưu bằng phép đo

**API chậm**

* Fix N+1
* Add index
* Thay một nguyên nhân tại một thời điểm.
* Chạy lại cùng workload, kiểm tra cả percentile và error rate.
* Chứng minh output/authorization vẫn đúng; đánh giá write cost, memory và dependency load.

Không ghi “tăng x10” nếu không có thiết lập benchmark, dataset và số đo có thể tái lập.

## Thí nghiệm hiệu năng có thể tái lập

Chọn một workload đại diện, dataset đủ lớn, concurrency và cache state xác định. Ghi commit, PHP/Laravel version, DB engine/schema/index, cấu hình worker, warm-up, duration và cách đo. So sánh cùng điều kiện qua nhiều lần; xem median và tail latency, confidence/noise, error rate và resource use. Một microbenchmark vòng lặp PHP không chứng minh endpoint production nhanh hơn.

Thay một nguyên nhân mỗi lần: query count/time, rows read, hydration, serialization, external calls, queue wait. Ví dụ query count giảm nhưng p95 không đổi có thể vì bottleneck là provider 800 ms hoặc lock wait. Sau tối ưu, xác minh output và quyền không đổi; kiểm tra read/write cost, memory, stale data và chi phí cache invalidation.

## DB, worker và capacity budgets

Theo dõi query latency percentile, slow query, rows examined, lock wait, connection saturation và replica lag; query count thấp không đồng nghĩa rẻ. Với PHP-FPM, ước lượng worker từ RAM khả dụng/RSS p95 rồi kiểm tra CPU/DB connection. Với queue, đo jobs/s, runtime distribution, oldest-job age, retries và memory recycle; tăng worker chỉ khi downstream có capacity.

Cache benchmark phải có hit/miss ratio, key cardinality, TTL/invalidation và cold-start behavior. Nếu cache giảm latency nhưng tạo stampede khi expire, kết quả load test steady-state sẽ gây hiểu nhầm. Chạy cả warm cache và cache outage/miss burst; quan sát DB trước khi rollout.

## Rollout thay đổi hiệu năng an toàn

Đặt baseline và mục tiêu cụ thể trước, ví dụ giảm p95 endpoint X từ 900 ms xuống dưới 400 ms ở 80 req/s, không tăng error rate, DB CPU dưới ngưỡng vận hành. Rollout canary/percentage, so metric theo cohort, giữ kill switch cho cache/feature. Nếu metric xấu đi, revert nhanh; với schema/index hoặc dữ liệu, revert code có thể không đủ nên phải có phương án tương thích.

## Anti-pattern

* **Optimize sớm** Premature optimization

* **Không đo đạc** Tối ưu sai chỗ

* **Lạm dụng cache** Data stale

## Performance Checklist

* Query đã optimize?
* Có index chưa?
* Có cache chưa?
* Có queue chưa?

Checklist cần bắt đầu bằng: request nào chậm, với user/data/load nào, mục tiêu p95 bao nhiêu, và trace cho thấy thời gian nằm ở đâu? Queue/cache là lựa chọn có trade-off, không phải checkbox mặc định.

## Laravel-specific pitfalls

* Eager load có thể giảm số query nhưng overfetch hàng triệu child row; dùng aggregate/resource scope khi chỉ cần count hoặc một phần dữ liệu.
* `Cache::remember` có thể gây stampede; cache response phải vary theo auth, locale, query và tenant.
* Queue chuyển latency khỏi request nhưng tạo queue lag/retry/failure và không phù hợp khi caller cần kết quả đồng bộ.
* Route/config/view cache giảm một số việc lúc bootstrap/deploy; không sửa query chậm.
* Worker dài hạn cần restart trong deploy và theo dõi memory/state; tối ưu PHP-FPM không tối ưu queue worker tự động.

## Tài liệu tham khảo

* [Optimization – Laravel 13](https://laravel.com/docs/13.x/deployment#optimization)
* [Database Monitoring – Laravel 13](https://laravel.com/docs/13.x/database#monitoring-your-databases)
* [Queues – Laravel 13](https://laravel.com/docs/13.x/queues)

## Mindset Senior

Junior:

> Code chạy là được

Senior:

> Code phải nhanh và chịu tải tốt

## Câu hỏi thường gặp (Interview)

<details open>
<summary>1. Bottleneck là gì?</summary>

Resource hoặc bước xử lý giới hạn throughput/latency tổng; phải được chỉ ra bằng trace/metric trong workload cụ thể. Bottleneck dịch chuyển sau mỗi tối ưu.

</details>

<details open>
<summary>2. N+1 query là gì?</summary>

Một query quan hệ được phát lặp theo từng record, khiến số round-trip tăng theo số kết quả. Eager load chỉ đúng nếu quan hệ cần dùng và lượng dữ liệu không gây overfetch.

</details>

<details open>
<summary>3. Cache giúp gì?</summary>

Cache giảm công tính/đọc lặp nếu hit rate đủ cao; đổi lại thêm stale data, memory, invalidation và stampede. Đo hit ratio và consistency trước khi cache.

</details>

<details open>
<summary>4. Khi nào nên dùng queue?</summary>

Khi caller có thể nhận kết quả bất đồng bộ và cần retry/worker scale riêng. Queue thêm eventual delivery, duplicate, lag và failure path; thiết kế idempotency và quan sát tuổi job.

</details>

<details open>
<summary>5. Tại sao không nên optimize sớm?</summary>

Vì thay đổi tăng complexity hoặc làm sai correctness khi chưa biết constraint. Đặt SLO, đo baseline và chọn tối ưu nhỏ có thể kiểm chứng; tối ưu sớm chỉ hợp lý khi rủi ro thiết kế hiển nhiên và chi phí sửa sau cao.

</details>

## Kết luận

Performance không phải optional.

> Nó quyết định hệ thống sống hay chết khi scale.

Tối ưu đúng giúp:

* Tăng tốc độ
* Giảm chi phí
* Tăng trải nghiệm user
