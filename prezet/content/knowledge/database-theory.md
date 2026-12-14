---
title: "Lý thuyết Cơ sở dữ liệu: Nền tảng của Sự bền vững"
description: "Bộ câu hỏi về ACID, Indexing chuyên sâu, Transaction Isolation, Query Optimization và Scaling Database."
date: 2025-11-11
tags: [database, sql, acid, indexing, theory]
image: /prezet/img/ogimages/knowledge-database-theory.webp
---

> Dữ liệu là tài sản quý giá nhất. Hiểu cách lưu trữ và truy xuất hiệu quả là kỹ năng bắt buộc của một Backend Engineer.

## Người mới bắt đầu (Beginner)

<details>
  <summary>Q1: Hệ quản trị CSDL quan hệ (RDBMS) là gì?</summary>
  
  **Trả lời:**
  Là hệ thống quản lý dữ liệu dựa trên mô hình quan hệ (bảng). Dữ liệu được tổ chức thành các bảng có hàng và cột, liên kết với nhau qua Khóa ngoại.
</details>

<details>
  <summary>Q2: Khóa chính (Primary Key) và Khóa ngoại (Foreign Key) là gì?</summary>
  
  **Trả lời:**

- Khóa chính: Định danh duy nhất một hàng trong bảng.
- Khóa ngoại: Cột dùng để liên kết với khóa chính của bảng khác.

</details>

<details>
  <summary>Q3: SQL là gì?</summary>
  
  **Trả lời:**
  Structured Query Language. Ngôn ngữ tiêu chuẩn để tương tác với RDBMS (truy vấn, thêm, sửa, xóa dữ liệu).
</details>

<details>
  <summary>Q4: Phân biệt lệnh `DELETE` và `TRUNCATE`.</summary>
  
  **Trả lời:**

- `DELETE`: DML theo row/predicate, có thể kích hoạt row-level triggers và transaction logging theo engine; trong transaction hỗ trợ, thường rollback được.
- `TRUNCATE`: thao tác deallocate/clear toàn bảng thường nhanh hơn với bảng lớn nhưng semantics về transaction, identity/sequence, trigger, lock và FK phụ thuộc DBMS. Không kết luận "không thể rollback" chung; kiểm tra engine/version và production impact trước khi chạy.

</details>

<details>
  <summary>Q5: Giá trị `NULL` trong Database nghĩa là gì?</summary>
  
  **Trả lời:**
  `NULL` thường biểu diễn unknown/not-applicable/missing theo domain; nó không bằng 0 hay chuỗi rỗng. SQL dùng three-valued logic nên `NULL = x` không true/false mà unknown; dùng `IS NULL`, và cẩn thận `NOT IN` khi subquery có NULL. UNIQUE/null semantics khác nhau giữa DBMS.
</details>

<details>
  <summary>Q6: Câu lệnh `JOIN` dùng để làm gì?</summary>
  
  **Trả lời:**
  Dùng để kết hợp dữ liệu từ hai hoặc nhiều bảng dựa trên một cột chung (thường là khóa ngoại).
</details>

<details>
  <summary>Q7: Ràng buộc (Constraint) trong DB là gì?</summary>
  
  **Trả lời:**
  Quy tắc áp dụng cho cột dữ liệu để đảm bảo tính toàn vẹn (ví dụ: NOT NULL, UNIQUE, CHECK).
</details>

<details>
  <summary>Q8: Tại sao cần phải chuẩn hóa (Normalize) database?</summary>
  
  **Trả lời:**
  Để giảm thiểu dư thừa dữ liệu và tránh các lỗi logic khi thêm/sửa/xóa dữ liệu.
</details>

<details>
  <summary>Q9: Database Schema là gì?</summary>
  
  **Trả lời:**
  Là bản vẽ thiết kế cấu trúc của toàn bộ cơ sở dữ liệu, bao gồm các bảng, cột, kiểu dữ liệu và mối quan hệ.
</details>

<details>
  <summary>Q10: Ý nghĩa của câu lệnh `GROUP BY`?</summary>
  
  **Trả lời:**
  Dùng để nhóm các hàng có cùng giá trị lại với nhau để thực hiện các hàm tính toán (như SUM, COUNT, AVG).
</details>

## Trung cấp (Intermediate)

<details>
  <summary>Q1: Tính chất ACID trong Database là gì?</summary>
  
  **Trả lời:**
  4 tính chất của Transaction: Atomicity (Nguyên tử), Consistency (Nhất quán), Isolation (Cô lập), Durability (Bền vững).
</details>

<details>
  <summary>Q2: Indexing (Đánh chỉ mục) là gì? Tại sao nó giúp tăng tốc tìm kiếm?</summary>
  
  **Trả lời:**
  Index là cấu trúc phụ được duy trì để tìm candidate rows/order nhanh hơn full scan cho một số query shape. B-tree phổ biến và lookup lý tưởng gần O(log n), nhưng optimizer có thể chọn scan khi selectivity thấp/table nhỏ; index tốn storage và write maintenance. Engine có thêm index type/implementation khác.
</details>

<details>
  <summary>Q3: Phân biệt INNER JOIN, LEFT JOIN, và RIGHT JOIN.</summary>
  
  **Trả lời:**

- INNER: Chỉ lấy các bản ghi có ở cả 2 bảng.
- LEFT: Lấy tất cả bảng bên trái + bản ghi khớp ở bảng phải (không khớp thì NULL).
- RIGHT: Ngược lại với LEFT.

</details>

<details>
  <summary>Q4: Database Transaction là gì? Khi nào cần dùng?</summary>
  
  **Trả lời:**
  Transaction nhóm thao tác trong boundary mà engine/resource hỗ trợ. Atomicity giúp rollback các database changes trong transaction, nhưng không tự undo HTTP/email/message broker/file side effects; cần outbox/compensation khi workflow vượt một resource. Đảm bảo balance/invariants còn phụ thuộc isolation, locking/constraints và concurrency control.
</details>

<details>
  <summary>Q5: Composite Index là gì? Cần lưu ý gì về thứ tự các cột?</summary>
  
  **Trả lời:**
  B-tree composite index được sắp xếp lexicographically theo key order. Index `(A,B)` thường hỗ trợ predicate trên prefix A và `(A,B)`; query chỉ lọc B thường không thể dùng index hiệu quả như index bắt đầu bằng B, dù một số engine có skip-scan/alternative plans. Chọn order theo equality/range/order-by và query shapes, không theo rule cardinality cứng; xác nhận bằng execution plan.
</details>

<details>
  <summary>Q6: Stored Procedure và Function khác nhau như thế nào?</summary>
  
  **Trả lời:**
  Procedure có thể trả về nhiều giá trị hoặc không, dùng cho logic nghiệp vụ phức tạp. Function luôn trả về 1 giá trị và có thể dùng trực tiếp trong câu lệnh SELECT.
</details>

<details>
  <summary>Q7: Database Trigger là gì?</summary>
  
  **Trả lời:**
  Đoạn code tự động thực thi khi có sự kiện Insert, Update hoặc Delete xảy ra trên một bảng cụ thể.
</details>

<details>
  <summary>Q8: Giải thích dạng chuẩn 1NF, 2NF, 3NF.</summary>
  
  **Trả lời:**

- 1NF: Cột nguyên tố (atomic).
- 2NF: 1NF + mọi cột phụ thuộc vào toàn bộ khóa chính.
- 3NF: 2NF + không có sự phụ thuộc bắc cầu giữa các cột.

</details>

<details>
  <summary>Q9: Phân biệt `WHERE` và `HAVING`.</summary>
  
  **Trả lời:**
  `WHERE` lọc dữ liệu trước khi nhóm (group). `HAVING` lọc dữ liệu sau khi đã nhóm và tính toán hàm aggregate.
</details>

<details>
  <summary>Q10: "Database View" là gì? Lợi ích của nó?</summary>
  
  **Trả lời:**
  Là một bảng ảo dựa trên kết quả của một câu lệnh SELECT. Giúp bảo mật (che giấu cột nhạy cảm) và đơn giản hóa các truy vấn phức tạp.
</details>

## Nâng cao (Advanced)

<details>
  <summary>Q1: Giải thích về Locking: Pessimistic Lock vs Optimistic Lock.</summary>
  
  **Trả lời:**
  Pessimistic: Khóa ngay khi đọc (dùng SELECT FOR UPDATE). Optimistic: Không khóa, check phiên bản lúc ghi (dùng version/updated_at).
</details>

<details>
  <summary>Q2: Database Isolation Levels là gì? (MySQL mặc định là cái nào?)</summary>
  
  **Trả lời:**
  Isolation level quy định visibility/locking anomaly được phép; tên level không đủ để suy ra đầy đủ semantics vì MVCC/locking khác theo engine. MySQL InnoDB thường mặc định Repeatable Read trong nhiều cấu hình, nhưng verify engine/session/server config đang chạy. Chọn mức dựa trên invariant và kiểm thử concurrency, không chỉ dựa nhãn ANSI.
</details>

<details>
  <summary>Q3: Giải thích hiện tượng "Dirty Read", "Non-repeatable Read" và "Phantom Read".</summary>
  
  **Trả lời:**

- Dirty: Đọc dữ liệu chưa commit của người khác.
- Non-repeatable: Cùng 1 hàng, 2 lần đọc ra kết quả khác nhau.
- Phantom: Câu lệnh SELECT 2 lần ra số lượng hàng khác nhau (do người khác insert thêm).

</details>

<details>
  <summary>Q4: B-Tree Index và Hash Index khác nhau như thế nào về bản chất?</summary>
  
  **Trả lời:**
  B-tree giữ ordering, phù hợp prefix/equality/range/order theo semantics engine. Hash index, nơi được hỗ trợ, phù hợp equality; availability, constraints và optimizer support phụ thuộc engine. Không khẳng định hash O(1) hoặc luôn nhanh hơn trong workload thật.
</details>

<details>
  <summary>Q5: Kỹ thuật "Query Execution Plan" (EXPLAIN) dùng để làm gì?</summary>
  
  **Trả lời:**
  Giúp dev biết DB xử lý câu query như thế nào: có dùng index không, quét bao nhiêu hàng, join theo kiểu nào. Từ đó biết cách tối ưu.
</details>

<details>
  <summary>Q6: "Deadlock" là gì? Cách hệ quản trị DB xử lý nó?</summary>
  
  **Trả lời:**
  Deadlock là vòng chờ khóa/resource khiến các transaction không thể tiến triển. Nhiều engine phát hiện cycle và chọn victim rollback, nhưng detection/timeout/selection policy phụ thuộc config/engine. Ứng dụng cần retry bounded với backoff cho lỗi deadlock phù hợp; transaction phải idempotent và giữ cùng thứ tự acquire locks để giảm khả năng tái diễn.
</details>

<details>
  <summary>Q7: Full-text Search index khác gì với B-Tree index?</summary>
  
  **Trả lời:**
  Full-text dùng Inverted Index để tìm kiếm từ khóa bên trong các đoạn văn bản dài, hỗ trợ tìm kiếm mờ (fuzzy search), điều mà B-Tree làm rất kém (`LIKE %...%`).
</details>

<details>
  <summary>Q8: Giải thích cơ chế MVCC (Multi-Version Concurrency Control).</summary>
  
  **Trả lời:**
  DB giữ lại các phiên bản cũ của dữ liệu. Giúp các lệnh Đọc không bị block bởi các lệnh Ghi và ngược lại, tăng hiệu năng đồng thời cực lớn.
</details>

<details>
  <summary>Q9: Phân biệt "Clustered Index" và "Non-clustered Index".</summary>
  
  **Trả lời:**
  Clustered: Dữ liệu thực tế được sắp xếp vật lý theo index này (thường là Primary Key). Non-clustered: Chỉ chứa con trỏ trỏ tới vị trí dữ liệu thực tế.
</details>

<details>
  <summary>Q10: "N+1 Problem" ở mức Database thuần túy xử lý như thế nào?</summary>
  
  **Trả lời:**
  Dùng JOIN hoặc sử dụng toán tử `IN` để lấy toàn bộ dữ liệu liên quan trong 1 lần truy vấn thay vì lặp lại nhiều lần.
</details>

## Kiến trúc sư (Architect)

<details>
  <summary>Q1: Thiết kế giải pháp cho Database khi bảng log đạt tới 1 tỷ hàng.</summary>
  
  **Trả lời:**

  1. **Partitioning:** Chia bảng theo thời gian (tháng/năm). 2. **Archiving:** Đẩy dữ liệu cũ sang Cold Storage (S3). 3. **Sharding:** Chia dữ liệu sang nhiều server vật lý khác nhau.

</details>

<details>
  <summary>Q2: Khi nào bạn chọn NoSQL thay vì RDBMS? Phân tích CAP theorem.</summary>
  
  **Trả lời:**
  CAP không có nghĩa chọn hai tính năng tùy ý. Khi network partition xảy ra, operation tuyến tính hóa không thể cùng bảo đảm availability (mọi request hoàn tất) và consistency theo định nghĩa theorem. P là failure condition của distributed system; thiết kế CP/AP mô tả behavior của operation trong lúc partition. Chọn SQL/NoSQL theo data model, query, invariants, transaction, scale và operations; schema flexibility không phải lý do duy nhất để chọn NoSQL.
</details>

<details>
  <summary>Q3: Giải thích cơ chế Replication (Master-Slave) và ứng dụng.</summary>
  
  **Trả lời:**
  Primary/replica topology có thể offload read, nhưng async replication tạo lag; read-after-write/monotonic reads cần routing/consistency policy. Replication không phải backup và một replica cùng lỗi operator/corruption có thể sao chép lỗi. HA cần failure detection, promotion/failover, fencing, RPO/RTO và test restore/failover.
</details>

<details>
  <summary>Q4: Thiết kế hệ thống đánh ID toàn cầu (Distributed ID Generator) như Snowflake.</summary>
  
  **Trả lời:**
  Đảm bảo ID duy nhất, có tính sắp xếp theo thời gian và không phụ thuộc vào 1 server duy nhất. Snowflake dùng: Timestamp + Worker ID + Sequence.
</details>

<details>
  <summary>Q5: "Database Sharding" - Làm thế nào để chọn Sharding Key hiệu quả?</summary>
  
  **Trả lời:**
  Key phải giúp dữ liệu phân bổ đều giữa các shard, tránh "Hot Shard" (1 shard quá tải). Thường dùng `user_id` hoặc băm (hash) một trường định danh.
</details>

<details>
  <summary>Q6: Phân tích chiến lược "Database Migration" trong hệ thống Microservices.</summary>
  
  **Trả lời:**
  Mỗi service có database riêng. Dùng "Expand and Contract" pattern để thay đổi schema mà không làm sập các service phụ thuộc.
</details>

<details>
  <summary>Q7: Giải thích về "Write-Ahead Logging" (WAL).</summary>
  
  **Trả lời:**
  Mọi thay đổi phải được ghi vào log trước khi ghi vào file dữ liệu chính. Đảm bảo tính Durability: nếu server sập, DB có thể dùng log để khôi phục lại trạng thái đúng.
</details>

<details>
  <summary>Q8: Thiết kế giải pháp "Soft Delete" ở quy mô lớn để không ảnh hưởng hiệu năng query.</summary>
  
  **Trả lời:**
  Dùng cột `deleted_at`. Tạo partial index (chỉ index các hàng có `deleted_at IS NULL`). Hoặc định kỳ move dữ liệu đã xóa sang một bảng `_archive` riêng.
</details>

<details>
  <summary>Q9: Làm thế nào để đảm bảo tính nhất quán dữ liệu giữa các Microservices (Saga Pattern)?</summary>
  
  **Trả lời:**
  Thay vì dùng 2PC (Two-Phase Commit) chậm chạp, dùng Saga: một chuỗi các transaction cục bộ. Nếu 1 bước lỗi, bắn event để thực hiện "Compensating transactions" để hoàn tác các bước trước.
</details>

<details>
  <summary>Q10: Sự khác biệt giữa OLTP và OLAP trong kiến trúc dữ liệu.</summary>
  
  **Trả lời:**
  OLTP (Online Transactional Processing): Tối ưu cho việc ghi/đọc nhanh, nhiều transaction nhỏ (MySQL). OLAP (Online Analytical Processing): Tối ưu cho việc phân tích, báo cáo trên tập dữ liệu khổng lồ (ClickHouse, BigQuery).
</details>

## Tình huống thực tế (Practical Scenarios)

<details>
  <summary>S1: Câu query chạy 10 giây trên Production nhưng chạy 0.1 giây trên Local. Tại sao?</summary>
  
  **Xử lý:** Khác biệt về lượng dữ liệu (Data volume), cấu hình server, hoặc do index trên Prod bị phân mảnh. Cần chạy `EXPLAIN` trực tiếp trên Prod.
</details>

<details>
  <summary>S2: Bạn vô tình xóa nhầm 1 bảng quan trọng trên Prod. Các bước khôi phục?</summary>
  
  **Xử lý:** 1. Ngừng các tiến trình ghi. 2. Tìm bản backup gần nhất. 3. Sử dụng Binlog (MySQL) để "replay" các dữ liệu từ thời điểm backup đến trước thời điểm xóa nhầm (Point-in-time recovery).
</details>

## Nên biết

- ACID là gì.
- Cách hoạt động của Index.
- Sự khác biệt giữa SQL và NoSQL.

## Lưu ý

- Đánh index quá nhiều (làm chậm lệnh Insert/Update).
- Sử dụng `SELECT *` trong code (tốn bandwidth và RAM).
- Quên không đóng kết nối database (gây lỗi "Too many connections").

## Mẹo và thủ thuật

- Luôn sử dụng `EXPLAIN` cho mọi câu query quan trọng.
- Sử dụng `Integer` làm khóa chính thay vì `String` (UUID) nếu có thể để tối ưu index.
