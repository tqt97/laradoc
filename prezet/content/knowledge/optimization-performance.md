---
title: "Tối ưu hóa Hiệu năng & Database Tuning"
description: "Hướng dẫn chuyên sâu về tối ưu hóa tốc độ ứng dụng, truy vấn SQL, cấu trúc database và các kỹ thuật nâng cao trong PHP/Laravel."
date: 2026-01-11
tags: [performance, optimization, database, sql, laravel, octane]
image: /prezet/img/ogimages/knowledge-optimization-performance.webp
---

> Tốc độ là một tính năng." Trong kỷ nguyên số, một ứng dụng chậm đồng nghĩa với việc mất khách hàng. Tối ưu hóa không chỉ là viết code nhanh, mà là quản lý tài nguyên thông minh.

## Người mới bắt đầu (Beginner)

<details>
  <summary>Q1: Nút thắt cổ chai (Bottleneck) thường gặp nhất trong ứng dụng Web là gì?</summary>

  **Trả lời:**
  Database/network/external I/O thường là bottleneck trong ứng dụng CRUD, nhưng CPU, lock contention, memory/GC, queue saturation và serialization cũng có thể chi phối. Đo theo endpoint/percentile và trace critical path trước khi chọn tối ưu; không suy từ cảm giác hoặc average latency.
</details>

<details>
  <summary>Q2: Tại sao `SELECT *` lại gây hại cho hiệu năng?</summary>

  **Trả lời:**
  `SELECT *` tăng payload/materialization và có thể ngăn covering/index-only access; DB không nhất thiết phải đọc mọi cột vật lý từ disk trong mọi plan. Chọn projection theo consumer giúp giảm network, hydration và coupling với schema; cân nhắc khi API thực sự cần toàn bộ record.
</details>

<details>
  <summary>Q3: Caching ở mức cơ bản nhất là gì?</summary>

  **Trả lời:**
  Là lưu kết quả của các thao tác tốn kém (như query DB phức tạp) vào một nơi có tốc độ truy xuất nhanh hơn (như RAM/Redis) để dùng lại cho các lần sau.
</details>

## Trung cấp (Intermediate)

<details>
  <summary>Q1: Làm thế nào để phát hiện các câu query chậm trong Laravel?</summary>

  **Trả lời:**
  1. Reproduce endpoint/workload và phân tách app time, DB time, external I/O; dùng tracing/APM hoặc query event ở môi trường kiểm soát.
  2. Dùng Laravel Debugbar/Telescope/Clockwork phù hợp local/staging và bảo vệ dữ liệu nhạy cảm; không bật profiler mở cho public production.
  3. Slow query log/performance schema giúp thấy workload phía DB; correlate query fingerprint, bind cardinality, lock wait và frequency.
  4. Dùng `EXPLAIN`/plan phù hợp engine; `EXPLAIN ANALYZE` thực thi query, nên đánh giá side effect/cost trước khi chạy trên production.
  5. Query log toàn request có thể giữ nhiều dữ liệu trong RAM; tránh bật tràn lan trên traffic lớn.
</details>

<details>
  <summary>Q2: Phân biệt "Eager Loading" và "Lazy Loading" dưới góc độ hiệu năng.</summary>

  **Trả lời:**
  - **Lazy loading:** relation chưa loaded có thể query khi truy cập; lặp qua nhiều parent có nguy cơ N+1, nhưng load-on-demand có thể hợp nếu relation hiếm khi dùng.
  - **Eager loading:** `with()` thường phát query riêng cho parent và relation với key set; không mặc định là một JOIN. Nó giảm round-trip nhưng có thể lấy quá nhiều rows/memory. Chọn relationship, columns và cardinality theo endpoint; đo query count lẫn rows/time.
</details>

<details>
  <summary>Q3: Khi nào nên dùng `chunk()` và khi nào nên dùng `cursor()`?</summary>

  **Trả lời:**
  - `chunk()`/`lazy()`: xử lý batch để giới hạn số model được hydrate cùng lúc; nếu cập nhật cột tham gia điều kiện/order, dùng key-based iteration (`chunkById`/`lazyById`) để tránh bỏ sót/lặp rows.
  - `cursor()`: hydrate tuần tự qua generator và giảm số model sống đồng thời, nhưng không bảo đảm tổng memory O(1): PDO/driver có thể buffer result, eager-load relationships không hoạt động như batch, và long-running cursor giữ connection. Benchmark driver/query thật; cân nhắc keyset batches cho export lớn.
</details>

## Nâng cao (Advanced)

<details>
  <summary>Q1: Giải thích cơ chế Indexing chuyên sâu (B-Tree vs Hash Index).</summary>

  **Trả lời:**
  - **B-Tree/B+Tree:** phổ biến ở các relational engines; hỗ trợ equality/range/order theo index ordering, nhưng usability phụ thuộc leftmost prefix, collation, predicate và planner.
  - **Hash index:** có ở một số engine/index type, chủ yếu equality; availability, transaction behavior và optimizer use khác nhau. Không suy ra lookup luôn O(1) hay hash index nhanh hơn B-tree cho workload thật.
</details>

<details>
  <summary>Q2: Kỹ thuật "Covering Index" là gì?</summary>

  **Trả lời:**
  Covering index chứa key và các cột query cần, nên một số engine/plan có thể trả kết quả mà không fetch thêm base row (index-only/covering access). Điều kiện visibility/engine có thể vẫn cần heap/table lookup. Thêm included columns làm index lớn và tăng write cost; kiểm tra `EXPLAIN` và workload, không mặc định "nhanh hơn nhiều lần".
</details>

<details>
  <summary>Q3: Tối ưu hóa Laravel với Octane (Swoole/RoadRunner) hoạt động như thế nào?</summary>

  **Trả lời:**
  Octane giữ application worker sống giữa nhiều request để amortize bootstrap. Request vẫn chạy middleware/route/application logic; lợi ích phụ thuộc app và workload, không có hệ số tăng throughput cố định. Persistent worker làm rò state nguy hiểm hơn: mutable singleton/static, request data, locale/auth context hoặc connection cần được reset/isolated theo lifecycle. Profile memory growth, concurrency và worker recycling trước deploy.
</details>

## Kiến trúc sư (Architect)

<details>
  <summary>Q1: Thiết kế chiến lược Scaling Database cho hệ thống 100TB dữ liệu.</summary>

  **Trả lời:**
  1. **Vertical scaling:** tăng compute/memory/storage và kiểm tra giới hạn/chi phí.
  2. **Read replicas:** giảm read pressure cho workload chấp nhận lag; read-after-write cần sticky/primary routing hoặc consistency policy.
  3. **Partitioning:** Chia nhỏ bảng theo thời gian/vùng địa lý (mức vật lý).
  4. **Sharding:** Chia dữ liệu sang nhiều server độc lập (mức ứng dụng).
  5. **Archiving:** Đẩy dữ liệu cũ sang BigQuery/S3.
</details>

<details>
  <summary>Q2: Làm thế nào để giải quyết vấn đề "Cache Stampede" (Hot key hết hạn cùng lúc)?</summary>

  **Trả lời:**
  1. **Mutex Lock:** Chỉ cho 1 request đầu tiên được nạp cache, các request sau chờ hoặc lấy giá trị cũ.
  2. **Soft Expiration:** Lưu cache kèm timestamp "hết hạn giả". Khi gần hết hạn, 1 request ngầm sẽ update cache trong khi người dùng vẫn thấy data cũ.
  3. **Random TTL:** Cộng thêm một số giây ngẫu nhiên vào thời gian hết hạn để tránh việc hàng loạt key chết cùng lúc.
</details>

## Câu hỏi Phỏng vấn (Interview Style)

<details>
  <summary>Q: Bạn sẽ làm gì nếu trang web bỗng dưng load chậm 30 giây?</summary>

  **Xử lý:** 
  1. Kiểm tra Network (Ping/Traceroute). 
  2. Xem Log Access của Nginx/Apache để biết request nào bị chậm. 
  3. Sử dụng `top/htop` xem CPU/RAM server có bị kịch trần không. 
  4. Kiểm tra Slow Query Log của DB. 
  5. Kiểm tra các dịch vụ bên thứ 3 (SMS, Email, Payment) có bị timeout không.
</details>

<details>
  <summary>Q: Làm sao để tối ưu một câu query có 5 phép JOIN và hàng triệu record?</summary>

  **Xử lý:** 
  1. Xác định p95/p99, params, rows examined/returned, plan, lock và query frequency trên representative data.
  2. Kiểm tra join predicates, cardinality/statistics, indexes và projection; nhiều JOIN tự thân không chứng minh query chậm.
  3. So sánh alternatives bằng plan/measurement; tách query sang PHP có thể làm tăng round trips/memory hoặc phá consistency.
  4. Denormalization/materialized view chỉ sau khi xác định freshness SLA, refresh/invalidation, write amplification và reconciliation.
</details>

## Mẹo và thủ thuật thực chiến

- **Tối ưu PHP:** OPcache thường hữu ích production; `opcache.validate_timestamps=0` chỉ dùng khi deploy pipeline có cơ chế reset/invalidate cache phù hợp, nếu không code mới có thể chưa được nạp.
- **Tối ưu Laravel:** Chạy `php artisan optimize` (config:cache, route:cache) để giảm I/O khi đọc cấu hình.
- **Tối ưu MySQL:** Chọn type biểu đạt domain/range và index/join semantics chính xác; đừng thu nhỏ type chỉ vì kích thước nếu range/portability không đúng. `TINYINT` có signed/unsigned range hữu hạn và không tự tiết kiệm đáng kể nếu query/storage bị chi phối nơi khác.
