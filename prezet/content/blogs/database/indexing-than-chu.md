---
title: "MySQL InnoDB Index: composite, covering và đọc query plan"
excerpt: "Thiết kế B+Tree index theo filter/order, hiểu covering scan và chi phí ghi; xác nhận bằng actual rows thay vì mẹo leftmost-prefix."
date: 2026-04-18
category: Database
image: /prezet/img/ogimages/blogs-database-indexing-than-chu.webp
tags: [database, mysql, performance, sql-optimization, b-tree]
---

Index InnoDB là cấu trúc thứ tự giúp engine định vị range và sắp kết quả, nhưng không đảm bảo query nhanh chỉ vì optimizer chọn index. Chi phí phụ thuộc số leaf/page phải đọc, độ chọn lọc, clustered lookup, buffer pool, lượng row trả về và công việc sort/join. Đọc plan cùng workload thay vì suy ra latency từ Big-O hoặc số lượng index.

## Composite index theo predicate và ordering

InnoDB dùng clustered index cho dữ liệu hàng; mỗi secondary-index record chứa secondary key và primary-key columns cần để định vị hàng. Vì thế lookup qua secondary index có thể phải đi tiếp tới clustered index để lấy các cột chưa có trong secondary entry.

Giả sử query phổ biến là:

```sql
SELECT id, created_at, total
FROM orders
WHERE tenant_id = ? AND status = ? AND created_at >= ?
ORDER BY created_at DESC, id DESC
LIMIT 50;
```

Một index ứng viên là `(tenant_id, status, created_at, id)`: hai điều kiện equality định vị prefix, rồi range/time order thu hẹp phần cần quét. Tính hữu ích còn phụ thuộc thống kê, phân bố tenant/status, chiều sort và engine version. Nếu có range trên một cột, cột sau thường không tiếp tục thu hẹp contiguous search range theo cách trực giác; vẫn có thể hữu ích cho covering hoặc một phần ordering/filter. Kiểm actual plan, không áp quy tắc “leftmost prefix” như luật nhị phân dùng/không dùng.

Thứ tự cột là quyết định workload: `(status, tenant_id, created_at)` không tương đương index trên vì thứ tự key B+Tree khác nhau. Equality/range, `ORDER BY`, `GROUP BY`, join key và query khác cùng cạnh tranh. `ORDER BY` không có index phù hợp có thể sort; sort không mặc định là xấu nếu tập đầu vào nhỏ. Bọc cột trong hàm, ép kiểu hoặc collation không tương thích có thể làm predicate không sargable; ưu tiên biểu thức và kiểu bind khớp cột, hoặc thiết kế generated/expression index khi engine hỗ trợ và workload chứng minh cần.

## Covering index và clustered lookup

Với query trên, secondary index `(tenant_id, status, created_at, id, total)` có thể chứa đủ các cột được đọc và hỗ trợ index-only/covering access trong một số điều kiện. Covering không có nghĩa index luôn nằm trong RAM hay query chắc chắn nhanh hơn hàng chục lần. Index page vẫn có thể phải đọc từ storage; index rộng làm ít entry vừa mỗi page, giảm buffer-pool density và tăng write/storage. MVCC visibility và chi tiết engine cũng ảnh hưởng có cần truy cập clustered record hay không.

Trong MySQL `EXPLAIN`, `Extra: Using index` thường cho biết cột query được đáp ứng từ index. `Using index condition` là Index Condition Pushdown, khái niệm khác với việc toàn bộ projection được cover. Xác nhận bằng plan thực tế, actual rows và I/O; không nhầm estimate với runtime. `LIKE 'prefix%'` có thể dùng range theo collation/index phù hợp; `LIKE '%substring%'` không thể định vị prefix bằng B-Tree thường, nhưng full-text hoặc search index là giải pháp khác theo semantics.

## Đọc plan và quyết định có giữ index

1. Ghi query cùng bindings đại diện, rows returned, tần suất, latency p95 và tỷ lệ đọc/ghi. Xác nhận query thực thi bằng công cụ quan sát an toàn.
2. Dùng `EXPLAIN` để xem access type, candidate/chosen key, estimated rows, join order, sort/temp work và partition pruning nếu có. `EXPLAIN ANALYZE` thực thi câu lệnh; chỉ chạy trên query và môi trường có giới hạn phù hợp.
3. Kiểm chênh lệch estimated/actual rows, rows examined so với rows returned, clustered lookups và buffer/disk reads. Một index ít selective đôi khi vẫn có ích nếu covering/order/partition giảm tổng work; low cardinality tự nó không đủ kết luận bỏ index.
4. Thử thay đổi trên dữ liệu có phân bố gần production. Đo lại read p95, write latency/throughput, storage, replication lag và lock/DDL impact. Xem mọi query quan trọng dùng index mới hay bị planner chọn sai.

Mỗi index bổ sung chi phí page, buffer pool và maintenance khi `INSERT/UPDATE/DELETE`; index trùng prefix có thể không cần giữ cả hai, nhưng chỉ xóa sau khi kiểm workload, constraint và query plan. DDL online/instant và locking behavior phụ thuộc phiên bản/operation; migration cần kế hoạch thời gian, replica lag và rollback. Index tốt là index cải thiện workload mục tiêu mà không vượt ngân sách ghi/vận hành, không phải index chứa càng nhiều cột càng tốt.

Đối chiếu [Eloquent query tuning](/blogs/database/eloquent-query-tuning) khi cần tách SQL plan khỏi hydration/query count; [Covering Index cũ](/blogs/database/covering-index-optimization) hiện chuyển về bài này.
