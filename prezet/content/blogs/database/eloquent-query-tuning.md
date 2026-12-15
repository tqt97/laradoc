---
title: "Tuning Eloquent: từ query count tới execution plan"
excerpt: "Đo query, cardinality và memory trước khi chọn eager loading, cursor, chunk hoặc Query Builder."
date: 2026-04-18
category: Database
image: /prezet/img/ogimages/blogs-database-eloquent-query-tuning.webp
tags: [database, eloquent, performance, sql, laravel]
---

Tối ưu Eloquent bắt đầu bằng workload có thể quan sát: số query, thời gian từng query, rows examined/returned, memory peak và endpoint p95. Ít query không luôn nhanh hơn; một eager-load khổng lồ có thể tốn bộ nhớ và truyền nhiều dữ liệu hơn vài truy vấn có index tốt.

## Query shape trước khi chọn ORM API

Query count là tín hiệu, không phải mục tiêu độc lập. Khi relation thật sự cần hiển thị, eager load đúng relation/cột và giữ primary/foreign key cần để Eloquent ghép parent-child. Nếu chỉ cần số lượng hoặc aggregate, tránh hydrate toàn bộ relation; chọn SQL aggregate/projection tương ứng. N+1, lazy-loading guard và fixture kiểm số truy vấn được phân tích riêng trong [bài N+1 Query](/blogs/experience/n-plus-1-hieu-lam). `preventLazyLoading` trong development/test giúp phát hiện đường truy cập ngoài dự kiến; policy production phụ thuộc framework version và cách ứng dụng xử lý exception.

## Bộ nhớ và tính nhất quán của export

`get()` hydrate toàn bộ kết quả. `chunkById()`/`lazyById()` phù hợp khi cần phân trang ổn định theo khóa tăng và có thể xử lý theo batch; tránh offset lớn khi tập dữ liệu biến đổi. `cursor()` hydrate từng model và giảm giữ collection lớn, nhưng driver PDO có thể buffer kết quả ở tầng thấp; generator không tự chứng minh memory constant. Quan hệ eager-load, sort và dữ liệu được giữ bởi consumer cũng có thể làm bộ nhớ tăng.

Khi xử lý hàng triệu row, kiểm tra driver, transaction/isolation, thứ tự pagination, row bị thêm/sửa trong lúc export và peak RSS trên dữ liệu đại diện. Nếu cần snapshot nhất quán, xác định chiến lược snapshot rõ thay vì mặc định nhiều batch là cùng một thời điểm dữ liệu.

## SQL, index và hydration

Query Builder giảm chi phí model hydration và event/accessor behavior nhưng không mặc định nhanh hơn nếu DB là bottleneck. Dùng nó khi contract đọc thuần phù hợp; không bỏ qua cast, scope, tenant filter hay authorization đang được áp dụng ở model.

Đọc `EXPLAIN`/`EXPLAIN ANALYZE` theo engine để xem index được chọn, estimated vs actual rows, join order và sort/temp work. Index nên khớp predicate/order và tính chọn lọc; composite index phụ thuộc thứ tự cột và workload, còn mỗi index tăng chi phí write/storage. Không thêm index chỉ vì cột xuất hiện trong WHERE: đo selectivity, cardinality và các query cạnh tranh.

`DB::listen` hoặc profiler phù hợp để quan sát query theo request/job; query log có thể giữ toàn bộ statement/bindings trong memory và lộ dữ liệu nhạy cảm, nên tránh bật đại trà ở production. Ghi benchmark với dataset, engine, index, cache state và concurrency để kết quả có thể tái lập.
