---
title: "Thiết kế Database Chuẩn hóa & Kinh nghiệm Thực chiến"
description: "Hướng dẫn thiết kế cấu trúc dữ liệu từ cơ bản đến nâng cao, các dạng chuẩn hóa (Normalization), chiến lược Indexing và các pattern thiết kế database trong thực tế."
date: 2026-03-02
tags: [database, sql, design, indexing, normalization, performance]
image: /prezet/img/ogimages/knowledge-database-design-practice.webp
---

> Một database tồi có thể làm hỏng cả một ứng dụng tốt." Thiết kế database là việc xây dựng nền móng cho ngôi nhà. Nền móng yếu thì nhà không thể cao.

## Người mới bắt đầu (Beginner)

<details>
  <summary>Q1: Dạng chuẩn 1 (1NF) là gì?</summary>

  **Trả lời:**
  1. Mỗi ô (cell) chỉ chứa một giá trị nguyên tố (Atomic). Không được chứa danh sách (ví dụ: cột `tags` không nên chứa "php,laravel").
  2. Mỗi hàng phải là duy nhất (có Khóa chính).
</details>

<details>
  <summary>Q2: Khóa chính (Primary Key) vs Khóa ngoại (Foreign Key).</summary>

  **Trả lời:**
  - **Primary Key:** Định danh duy nhất một hàng trong bảng (không được null).
  - **Foreign Key:** Cột trỏ tới Primary Key của bảng khác, dùng để tạo mối quan hệ và đảm bảo tính toàn vẹn (Referential Integrity).
</details>

## Trung cấp (Intermediate)

<details>
  <summary>Q1: Phân biệt Dạng chuẩn 2 (2NF) và Dạng chuẩn 3 (3NF).</summary>

  **Trả lời:**
  - **2NF:** Đã là 1NF và mọi cột không phải khóa phải phụ thuộc hoàn toàn vào Khóa chính (loại bỏ phụ thuộc một phần).
  - **3NF:** Đã là 2NF và mọi cột không phải khóa phải phụ thuộc TRỰC TIẾP vào Khóa chính (loại bỏ phụ thuộc bắc cầu qua cột khác).
</details>

<details>
  <summary>Q2: Khi nào thì nên dùng UUID thay vì Auto-increment ID?</summary>

  **Trả lời:**
  - **UUID/random ID:** Hữu ích khi cần sinh ID độc lập trước khi ghi, hợp nhất dữ liệu hoặc giảm khả năng enumerate public identifier. Nó không thay authorization và index locality/size phụ thuộc UUID version/DB.
  - **Auto-increment/sequence:** Gọn và thuận tiện trong một database authority; không tiết lộ dữ liệu nếu không expose, nhưng tự nó không giải quyết uniqueness qua nhiều writer độc lập. Cả hai loại ID đều không phải authorization token.
</details>

<details>
  <summary>Q3: "Denormalization" (Phản chuẩn hóa) là gì? Tại sao lại dùng nó?</summary>

  **Trả lời:**
  Là việc cố tình vi phạm các dạng chuẩn (ví dụ: copy tên user vào bảng orders) để tăng tốc độ Đọc (SELECT) bằng cách giảm bớt các phép JOIN tốn kém. Đánh đổi: tốn thêm dung lượng và khó khăn khi cập nhật dữ liệu (Update).
</details>

## Nâng cao (Advanced)

<details>
  <summary>Q1: Chiến lược đánh Index hiệu quả cho bảng có 100 triệu record.</summary>

  **Trả lời:**
  1. Bắt đầu từ query thực tế: predicate, join key, sort, pagination, selectivity và tần suất ghi.
  2. Với B-tree composite, thứ tự cột phải phù hợp leftmost-prefix và workload; không có quy tắc luôn đặt cardinality cao nhất trước. Ví dụ `(tenant_id, status, created_at)` có thể hợp nếu query lọc tenant/status rồi sort theo thời gian.
  3. Index low-cardinality đôi khi vẫn hữu ích khi kết hợp cột khác/partial predicate; quyết định từ plan và dữ liệu thực.
  4. Index tăng write amplification, storage và cache pressure. Dùng `EXPLAIN`/runtime metrics, kiểm tra index redundant và đo sau khi triển khai.
  5. Partial/filtered index phụ thuộc engine và điều kiện predicate; kiểm tra planner có thể chứng minh query predicate tương thích.
</details>

<details>
  <summary>Q2: Giải thích về "Full-text Search" trong Database.</summary>

  **Trả lời:**
  Full-text search thường dùng inverted index với tokenizer, stemming/stop words và scoring phù hợp ngôn ngữ. Nó tìm term/token theo semantics của engine, không thay thế substring search cho mọi use case. Hiệu năng so với `LIKE '%...%'` phụ thuộc corpus, index, query và write cost; không có hệ số "nhanh hơn hàng nghìn lần" áp dụng chung.
</details>

<details>
  <summary>Q3: Database Sharding hoạt động như thế nào?</summary>

  **Trả lời:**
  Chia 1 bảng khổng lồ thành nhiều bảng nhỏ nằm trên các server vật lý khác nhau dựa trên một **Shard Key** (ví dụ: `user_id`). Server 1 lưu user 1-1tr, Server 2 lưu user 1tr-2tr.
</details>

## Kiến trúc sư (Architect)

<details>
  <summary>Q1: Thiết kế Database cho hệ thống E-commerce đa quốc gia, đa tiền tệ.</summary>

  **Trả lời:**
  1. Lưu mã tiền tệ chuẩn như `USD`, `JPY`, `VND`; không giả định mọi currency có hai chữ số thập phân.
  2. Tránh floating point cho tiền. Chọn decimal chính xác hoặc integer theo minor unit với exponent được xác định từ currency; ghi rõ rounding mode, precision và cách xử lý thuế/FX. Với phép tính tỷ giá, lưu rate, thời điểm, nguồn và quy tắc làm tròn để có thể tái tạo giao dịch.
  3. Lưu instant theo UTC, nhưng với lịch hẹn tương lai cần giữ IANA timezone của nghiệp vụ (ví dụ `Asia/Ho_Chi_Minh`) vì offset thay đổi theo quy tắc timezone. Phân biệt instant, local date và local datetime trong schema/API.
</details>

<details>
  <summary>Q2: Phân tích sự đánh đổi giữa SQL và NoSQL trong thực tế.</summary>

  **Trả lời:**
  SQL/NoSQL không phải synonym của ACID/BASE. SQL engines có nhiều consistency/isolation mode; nhiều NoSQL systems cũng hỗ trợ transaction và strong consistency trong phạm vi xác định, còn distributed deployment có trade-off riêng.
  Chọn theo access pattern, invariants/transaction boundary, query flexibility, schema evolution, operational maturity và failure model. Polyglot persistence chỉ có lợi khi mỗi store giải quyết nhu cầu cụ thể; mỗi loại thêm backup, observability, security, capacity planning và data-consistency burden.
</details>

## Câu hỏi Phỏng vấn (Interview Style)

<details>
  <summary>Q: Làm thế nào để thực hiện Zero-downtime Migration khi thay đổi cấu trúc bảng lớn?</summary>

  **Chiến lược:** 
  Dùng expand-contract: thêm schema tương thích, deploy reader/writer mới theo thứ tự, backfill theo key range/checkpoint với job resumable/idempotent, đo parity và giữ tương thích với version cũ đang chạy. Hai write độc lập không atomic; nếu dùng dual-write phải xử lý partial failure, retry, ordering và reconciliation (hoặc dùng CDC/outbox phù hợp). Chỉ chuyển read traffic sau khi lag và invariants đạt tiêu chí; xóa cột/bảng ở release sau khi mọi consumer cũ đã rời. Rollback code không tự đảo ngược dữ liệu đã chuyển.
</details>

<details>
  <summary>Q: "N+1 Problem" xử lý ở tầng Database như thế nào?</summary>

  **Trả lời:**
  N+1 thường là nhiều round-trip do access relation theo từng row; eager load có thể dùng một query mỗi relation với `WHERE IN`, hoặc query/join tùy ORM và shape. Chọn theo cardinality, row multiplication, memory và execution plan; số query ít hơn không luôn nghĩa tổng work thấp hơn. Test query count và dữ liệu trả về cho trang thực tế.
</details>

## Kinh nghiệm thực chiến

- **Soft Delete:** Index `deleted_at` chỉ hữu ích với workload/predicate phù hợp; multi-tenant thường cần composite index như `(tenant_id, deleted_at, ...)`. Đo selectivity và query plan trước khi thêm.
- **JSON Column:** Chỉ dùng khi dữ liệu thực sự không có cấu trúc cố định. Đừng lạm dụng để tránh biến SQL thành NoSQL nửa vời.
- **Constraints:** Dùng FK/unique/check constraints để bảo vệ invariants mà database có thể thực thi, cân nhắc write path, partitioning và lifecycle. Trong hệ thống phân tán có boundary không hỗ trợ FK, cần xác định consistency/reconciliation thay vì giả định application validation đủ.
