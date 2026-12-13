---
title: "Tối ưu Database trong Laravel: Query Plan, Index, Transaction và Deadlock"
excerpt: "Điều tra database chậm bằng query plan và số liệu; thiết kế index theo workload, xử lý transaction/deadlock, và triển khai migration an toàn."
date: 2026-08-23
category: Advanced Laravel
image: /prezet/img/ogimages/series-laravel-advanced-database.webp
tags: [laravel, database, performance, index, optimization]
order: 6
---

Nếu bài trước bạn hiểu Eloquent performance,thì bài này sẽ trả lời câu hỏi lớn hơn:

> Tại sao DB vẫn chậm dù code đã tối ưu?

Câu trả lời: **Database design & query execution**

## 1. Problem (Production thật)

API:

```php
GET /api/orders
```

Query:

```sql
SELECT * FROM orders
WHERE user_id = 100
AND status = 'completed'
ORDER BY created_at DESC;
```

### Symptoms

* Response: 2–5s
* CPU DB: cao
* Slow query log xuất hiện liên tục

## 2. Root Cause

Các nguyên nhân thường gặp gồm:

* Không có index
* Index sai
* Query không tối ưu

## 3. Index Strategy (Deep)

### 3.1 Single Index

```sql
CREATE INDEX idx_user_id ON orders(user_id);
```

Chỉ giúp 1 phần

### 3.2 Composite Index

```sql
CREATE INDEX idx_orders_user_status_created
ON orders(user_id, status, created_at);
```

Có thể hỗ trợ lọc và thứ tự của truy vấn này, nhưng index tốt phụ thuộc điều kiện, select list, phân bố dữ liệu và hệ quản trị. Xác nhận bằng query plan và phép đo.

### ⚠️ Sai lầm

```sql
(status, user_id)
```

Thứ tự cột không phù hợp có thể khiến index kém hữu ích. Với B-tree, leftmost prefix là quy tắc hữu ích để đặt giả thuyết; vẫn phải kiểm tra optimizer, thống kê và query thực tế.

### 3.3 Covering Index

```sql
CREATE INDEX idx_orders_cover
ON orders(user_id, status, created_at, total);
```

Index-only access chỉ có thể xảy ra khi danh sách cột cần đọc và kế hoạch của engine cho phép. Query mẫu phía trên dùng `SELECT *`, nên index này **không** cover query đó; hãy chọn đúng cột cần thiết rồi xác minh query plan.

### 3.4 Index Selectivity

Selectivity cao có thể giúp một số equality lookup, nhưng không phải quy tắc duy nhất để chọn thứ tự cột. Xét workload, điều kiện range, sort, kích thước index và chi phí ghi.

❌ status (low selectivity)
✅ user_id (high selectivity)

## 4. Query Rewrite (rất mạnh)

### ❌ Bad query

```sql
SELECT * FROM orders
WHERE DATE(created_at) = '2026-01-01';
```

Không dùng index

### ✅ Good query

```sql
WHERE created_at >= '2026-01-01 00:00:00'
AND created_at < '2026-01-02 00:00:00'
```

Dùng index được

### ❌ Using OR

```sql
WHERE user_id = 1 OR status = 'pending'
```

Khó optimize

### ✅ Rewrite only when semantics match

```sql
SELECT id FROM orders WHERE user_id = 1
UNION ALL
SELECT id FROM orders WHERE status = 'pending' AND user_id <> 1
```

Dạng này tránh trùng ID trong ví dụ, nhưng vẫn có thể chậm hơn hoặc khác ngữ nghĩa khi dữ liệu thực có NULL/duplicate. So sánh query plan và đảm bảo result set giữ nguyên trước khi áp dụng rewrite.

## 5. EXPLAIN thực chiến

```sql
EXPLAIN SELECT * FROM orders ...
```

### Field quan trọng

* type
* rows
* key
* Extra

### Red flags

* Full scan (`ALL` trong MySQL) trên bảng lớn với điều kiện chọn lọc có thể là dấu hiệu cần xem xét, không tự động là lỗi.
* Sort hoặc temporary table có thể là cần thiết; xem số dòng ước tính/thực tế và chi phí, đừng coi nhãn đơn lẻ là bằng chứng.

## 6. Transaction Deep Dive

### ACID

* Atomicity
* Consistency
* Isolation
* Durability

### Isolation Level

* READ COMMITTED
* REPEATABLE READ
* SERIALIZABLE

Isolation level và hành vi snapshot phụ thuộc engine, cấu hình connection và transaction. Không gán một mặc định chung cho Laravel; kiểm tra cấu hình database thực tế và tài liệu đúng engine/version.

### Phantom Read (advanced)

Query cùng điều kiện nhưng data khác

## 7. Deadlock (Production)

### Scenario thật

* Update nhiều bảng
* Order khác nhau

### Fix

* Lock order
* Retry
* Reduce transaction scope

## 8. Partitioning (Advanced)

### Khi nào cần?

Partitioning hữu ích khi có yêu cầu quản lý hoặc loại bỏ dữ liệu theo partition, hoặc query có thể prune partition. Số dòng đơn lẻ không đủ để quyết định; nó thêm ràng buộc vào unique key, foreign key, migration và vận hành.

### Ví dụ

```sql
PARTITION BY RANGE (YEAR(created_at))
```

Query nhanh hơn

## 9. Đánh giá thay đổi bằng số liệu

Không dùng số đo minh họa như bằng chứng của một case production. Ghi baseline theo cùng dataset, concurrency, cache state và cấu hình; so sánh p50/p95, reads, rows examined, write latency và ảnh hưởng lên truy vấn khác.

## 10. Tips & Tricks

* Không SELECT *
* Luôn EXPLAIN query
* Log slow query
* Index theo query, không theo cảm giác

## 11. Mindset Senior

Junior:

> "Thêm index là xong"

Senior:

> "Phải hiểu query plan và data distribution"

## 12. Interview Questions

<details open>
<summary>1. Composite index là gì?</summary>

Index nhiều cột

</details>

<details open>
<summary>2. Tại sao index không chạy?</summary>

Sai thứ tự hoặc query không match

</details>

<details open>
<summary>3. EXPLAIN dùng để làm gì?</summary>

Xem query execution plan

</details>

<details open>
<summary>4. Deadlock là gì?</summary>

Transaction chờ nhau

</details>

<details open>
<summary>5. Khi nào cần partition?</summary>

Table rất lớn

</details>

## Kết luận

Database optimization là skill bắt buộc.

> ORM không cứu bạn nếu DB sai.

Hiểu DB = level senior thật sự.

## Concurrency, upsert và Laravel 13

`firstOrCreate`/`updateOrCreate` giúp biểu đạt thuận tiện nhưng không tự loại bỏ race giữa hai request. Đặt unique index ở DB và xử lý duplicate key; dùng `upsert` khi semantics phù hợp. Với Laravel 13, `upsert($rows, $uniqueBy, $update)` tạo một lệnh nguyên tử ở tầng SQL theo driver; MySQL/MariaDB dùng unique indexes hiện có để phát hiện conflict và không nhất thiết tuân theo danh sách `uniqueBy` như một số driver khác.

```php
DB::table('inventory')->upsert(
    [['sku' => $sku, 'warehouse_id' => $warehouseId, 'quantity' => $quantity]],
    ['sku', 'warehouse_id'],
    ['quantity']
);
```

Không giả định upsert thay thế được invariant nghiệp vụ hoặc hoạt động giống hệt giữa engine. Kiểm thử trên đúng DB production, cân nhắc `RETURNING`, deadlock, default/nullable columns và semantics tăng/giảm số lượng.

### Locking và invariant

`lockForUpdate()` chỉ bảo vệ hàng được chọn trong transaction và phạm vi engine hỗ trợ; khóa phải được giữ trong cùng connection/transaction. Đặt điều kiện kiểm tra và update dưới cùng một atomic boundary. Với decrement tồn kho, conditional update (`WHERE quantity >= ?`) kết hợp kiểm tra số dòng affected thường giảm cửa sổ race. Định nghĩa invariant bằng constraint (unique, foreign key, check) khi DB có thể enforce.

## Migration an toàn khi bảng lớn

Thay đổi schema cần tương thích với các phiên bản app/worker đang chạy:

1. Thêm cấu trúc mới theo cách tương thích ngược.
2. Deploy code có thể đọc/ghi theo chiến lược chuyển tiếp.
3. Backfill theo lô có thể tiếp tục, có giới hạn tải và đo tiến độ.
4. Đối chiếu dữ liệu, chuyển nguồn đọc/ghi khi đã sẵn sàng.
5. Chỉ bỏ cột/constraint cũ sau khi mọi consumer cũ đã ngừng hoạt động.

DDL có thể khóa bảng hoặc không rollback nhanh được tùy engine. Thử trên bản sao dữ liệu đủ đại diện và chuẩn bị cách dừng/tiếp tục migration.

## Deadlock không đồng nghĩa retry vô hạn

Laravel có thể retry transaction khi gặp deadlock, nhưng callback có thể chạy lại. Không gửi email, gọi API hoặc phát side effect không idempotent bên trong callback; phát chúng sau commit hoặc qua outbox. Giữ transaction ngắn, lấy khóa theo thứ tự nhất quán, và theo dõi tần suất deadlock sau khi thay đổi.

## Tài liệu tham khảo

* [Database: Transactions và deadlocks – Laravel 13](https://laravel.com/docs/13.x/database)
* Tài liệu query plan và locking của hệ quản trị đang dùng (MySQL, PostgreSQL, SQLite hoặc SQL Server); cú pháp và hành vi không đồng nhất giữa các engine.
