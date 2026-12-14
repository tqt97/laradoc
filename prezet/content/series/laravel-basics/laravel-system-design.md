---
title: "System Design cho Laravel: Yêu cầu, Bottleneck và Trade-off"
excerpt: "Tiếp cận system design từ yêu cầu đo được; thiết kế request flow, database, cache, queue và scale theo failure mode thay vì theo trend."
date: 2026-12-08
category: System Design
image: /prezet/img/ogimages/series-laravel-basics-laravel-system-design.webp
tags: [system design, backend, scaling, architecture]
order: 25
---

Khi hệ thống của bạn bắt đầu có nhiều user hơn, bạn sẽ gặp:

* Server quá tải
* Query chậm
* Response time tăng

Đây là lúc bạn cần **System Design**.

## System Design là gì?

> Là cách bạn thiết kế kiến trúc hệ thống để đáp ứng scale, performance và reliability.

Thiết kế bắt đầu bằng yêu cầu chức năng và phi chức năng: lưu lượng trung bình/đỉnh, p95 latency, độ sẵn sàng, consistency, dung lượng dữ liệu, RPO/RTO, chi phí và năng lực vận hành. Không có số liệu này thì sơ đồ chỉ là giả thuyết.

## Monolith vs Microservices

### Monolith

* Một codebase
* Deploy cùng nhau

Ưu điểm:

* Đơn giản
* Dễ phát triển ban đầu

Nhược điểm:

* Scale toàn ứng dụng có thể tốn tài nguyên nếu chỉ một module nóng.
* Team/module có thể vướng coupling hoặc release coordination khi ranh giới không rõ.

Monolith vẫn scale ngang được nếu stateless, session/cache dùng shared store, file đưa ra object storage và worker tách riêng.

### Microservices

* Nhiều service nhỏ
* Deploy độc lập

Ưu điểm:

* Có thể deploy/scale theo boundary nếu ownership độc lập thật.

Nhược điểm:

* Phức tạp
* Khó debug

Rule:

* Bắt đầu với monolith
* Tách chỉ khi có lý do đo được: ownership team, release cadence, isolation tải hoặc boundary domain ổn định. Bước giữa thường là modular monolith.

## Scaling là gì?

### Vertical Scaling

* Tăng CPU, RAM

Dễ nhưng giới hạn

### Horizontal Scaling

* Thêm nhiều server

Khó hơn nhưng scalable

## Đọc tải và chọn điểm mở rộng

Ước lượng sơ bộ `concurrency ≈ throughput × latency` giúp đặt câu hỏi về số request đồng thời, nhưng cần đo theo workload thật. Phân biệt CPU-bound, DB-bound, I/O-bound và lock contention bằng trace/profiling; scale sai tầng có thể làm bottleneck nặng hơn.

## Capacity model thay vì đoán server

Giả sử bài tập có 100 request/s và latency trung bình 100 ms. Theo Little's Law, số request đang xử lý trung bình khoảng `100 × 0.1 = 10`; đây chưa phải số PHP-FPM worker cần thiết vì còn service time, burst, queueing và phân phối tải. p95 300 ms mô tả tail, không thay latency trung bình trong phép ước lượng này. Đo workload thật rồi thử tải tăng dần để tìm điểm error rate/latency bắt đầu tăng nhanh.

Vẽ resource budget toàn hệ thống: mỗi app instance có bao nhiêu PHP process × DB connections mỗi process; tổng connection từ web + workers + scheduler + admin không vượt ngân sách DB. Redis connection, file descriptor, outbound provider rate limit và worker memory đều là giới hạn. Thêm app server mà giữ nguyên DB connection pool không giới hạn có thể làm database sập sớm hơn.

```text
Client -> Load balancer -> Laravel web nodes -> Primary database
                              |        |
                              |        +-> Shared cache/session
                              +-> Queue -> Laravel workers -> Database/provider
Laravel web nodes -> Object storage (uploads/downloads)
```

Sơ đồ chưa thể hiện replica lag, lock, retry hay failure; thêm các boundary này theo yêu cầu. Shared cache/session và object storage cho phép web nodes stateless hơn, nhưng DB và provider vẫn cần capacity/failover plan.

Định nghĩa SLI/SLO có cửa sổ đo: availability, latency percentile, error budget, queue age, dữ liệu mất/chậm và RPO/RTO. Error budget giúp quyết định có tiếp tục ship feature hay tập trung reliability; “99.9% uptime” vô nghĩa nếu chưa xác định endpoint, khoảng thời gian và loại lỗi được tính.

## Load Balancing

> Phân phối request đến nhiều server

Ví dụ:

* Nginx
* AWS ELB

Load balancer phân phối traffic và có thể loại instance không khỏe; nó không tự bảo đảm availability nếu database, session store, DNS hoặc dependency phía sau vẫn là điểm lỗi đơn.

## Database Design Basics

### Normalization

* Tránh duplicate data

### Index

* Tăng tốc query

### Read/Write Split

* Primary nhận ghi; replica phục vụ một phần truy vấn đọc.
* Replica lag khiến request vừa ghi xong có thể đọc dữ liệu cũ.
* Cần quyết định read-after-write (đọc primary, sticky window hoặc chấp nhận eventual consistency) và xử lý failover.

## Caching Layer

* Redis
* CDN

Giảm load hệ thống

Cache giảm một phần read load nhưng thêm stale-data, invalidation và stampede. Không cache dữ liệu theo key thiếu tenant/user scope; không dùng cache như nguồn duy nhất cho invariant tài chính.

## Real Case Production

### Case: High traffic app

* Load balancer
* Multiple app servers
* Redis cache
* DB replication

Sơ đồ này vẫn cần xét queue worker và scheduler riêng, connection pool, file storage, retry/backpressure, backup/restore, observability và behavior khi từng dependency lỗi. Thiết kế failure path song song với happy path.

Với checkout, giữ request đồng bộ cho xác thực/ghi nhận order cần phản hồi ngay; gửi email/analytics qua queue sau commit. Nếu payment provider chậm, timeout phải thấp hơn request deadline, dùng idempotency key và trạng thái `payment_pending`; không giữ transaction DB trong lúc đợi provider. Nếu queue lag tăng, giới hạn admission hoặc ưu tiên queue quan trọng; nếu cache mất, xác định thao tác nào đọc DB trực tiếp an toàn và thao tác nào phải fail closed.

## Failure budget và lựa chọn kiến trúc

Cho mỗi dependency, ghi timeout, retry policy, circuit/degraded behavior, owner, metric và cách phục hồi. Retry khuếch đại tải khi dependency đã quá tải; dùng exponential backoff/jitter, giới hạn tổng attempts và không retry non-idempotent action nếu chưa có dedupe. Cache không thay nguồn dữ liệu; replica read có lag; microservice tạo network boundary và distributed transaction.

Chốt quyết định bằng ADR ngắn: constraint, lựa chọn, phương án bị loại, rủi ro và trigger để xem lại. Không tách service chỉ vì số lượng dòng code hay tổng user; tách khi ownership/release/isolation có lợi đo được và team có năng lực vận hành tracing, retries, contract, secrets, deployment và incident response.

## Anti-pattern

* **Over-engineering** Dùng microservices quá sớm

* **Thêm cache trước khi đo**: tăng invalidation phức tạp mà chưa chắc giảm bottleneck

* **Single point of failure** Hệ thống dễ sập

## Bài tập thiết kế

Thiết kế API đặt đơn hàng với 100 request/s đỉnh (giả định bài tập), tồn kho không âm, thanh toán ngoài hệ thống và p95 dưới 300 ms. Ghi rõ assumption, data model, đồng thời/locking, idempotency, queue/outbox, timeout/retry, dashboard/alert và rollout. Thử lần lượt DB chậm, payment timeout, worker backlog và Redis mất kết nối; nêu degraded behavior.

Con số trên là constraint của bài tập, không phải benchmark hay khẳng định năng lực Laravel.

## Tài liệu tham khảo

* [Laravel Queues – Laravel 13](https://laravel.com/docs/13.x/queues)
* [Cache – Laravel 13](https://laravel.com/docs/13.x/cache)
* [Database – Laravel 13](https://laravel.com/docs/13.x/database)

## Performance Tips

* Đo từng tầng trước khi thêm cache layer
* Tối ưu query theo plan và workload
* Scale theo bottleneck

## Mindset

Junior:

> Code chạy là được

Senior:

> Hệ thống phải đạt SLO với chi phí và failure mode đã hiểu; quyết định scale cần giả định, số đo và ngưỡng xem xét lại.

## Câu hỏi thường gặp (Interview)

<details open>
<summary>1. Monolith và Microservices khác nhau như thế nào?</summary>

Microservice cần boundary dữ liệu/ownership, deploy và vận hành độc lập thật. Nếu các service cùng deploy, cùng schema và đồng bộ gọi nhau, bạn thường chỉ chuyển coupling trong code thành coupling qua mạng.

</details>

<details open>
<summary>2. Horizontal scaling là gì?</summary>

Thêm capacity bằng nhiều instance; chỉ hiệu quả nếu session/file/state dùng shared service, workload phân phối được và bottleneck phía sau (DB, cache, provider) còn headroom.

</details>

<details open>
<summary>3. Load balancer dùng để làm gì?</summary>

Phân phối traffic và loại instance không healthy, nhưng cần health check/readiness đúng; nó không loại bỏ single point of failure ở DB, DNS, storage hoặc chính load balancer.

</details>

<details open>
<summary>4. Index trong database là gì?</summary>

Index tăng tốc một số access path nhưng tốn storage và chi phí ghi. Xem execution plan và workload thật; thứ tự cột composite index phải khớp predicate/order cần phục vụ.

</details>

<details open>
<summary>5. Khi nào nên dùng microservices?</summary>

Khi domain/team cần ownership và release độc lập, boundary ổn định, và lợi ích outweigh chi phí network, consistency, observability, deployment và incident response. “Hệ thống lớn” tự nó chưa phải điều kiện đủ.

</details>

## Kết luận

System Design là kỹ năng bắt buộc nếu bạn muốn đi xa.

> Không chỉ viết code, mà còn phải thiết kế hệ thống.

Đây là bước chuyển từ developer → engineer → architect.
