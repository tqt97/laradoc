---
title: "Database Partitioning: pruning, retention và constraint trade-off"
excerpt: "Chọn partition key theo predicate và vòng đời dữ liệu; kiểm unique constraint, DDL, pruning và ranh giới với sharding theo engine."
date: 2026-04-18
category: Database
image: /prezet/img/ogimages/blogs-database-database-partitioning-deep-dive.webp
tags: [database, sql, mysql, performance, partitioning]
---

Partitioning chia một logical table thành các partition do cùng một database quản lý. Nó không tự chia workload sang nhiều server như sharding và không thay thế index. Giá trị chính thường nằm ở partition pruning, vận hành vòng đời dữ liệu và cô lập một số thao tác bảo trì; lợi ích đọc phụ thuộc query, engine và layout vật lý.

## Chọn key theo truy vấn và vòng đời

Giả sử bảng sự kiện append-only có `tenant_id`, `occurred_at` và payload. Nếu phần lớn truy vấn lọc tenant cùng một khoảng thời gian, range partition theo ngày/tháng có thể loại bỏ partition không liên quan. Nếu truy vấn chỉ lọc tenant mà không có thời gian, database có thể phải mở nhiều partition. Hash theo tenant có thể phân phối đều hơn, nhưng làm thao tác xóa toàn bộ dữ liệu cũ theo thời gian phức tạp hơn.

| Kiểu | Hợp khi | Chi phí/rủi ro |
| --- | --- | --- |
| Range | Query và retention theo thời gian/khoảng có thứ tự | Hot partition ở đầu ghi; cần tạo partition tương lai và xử lý dữ liệu đến muộn |
| List | Tập giá trị hữu hạn, ổn định như region | Một giá trị mới có thể không có partition; giá trị lệch gây mất cân bằng |
| Hash | Muốn phân phối key tương đối đều | Không thuận tiện cho range scan hay xóa theo thời gian |

Không chọn key chỉ theo cardinality. Lấy query thực tế, thống kê độ lệch key, tốc độ ghi, thời gian retention và thao tác phục hồi để mô phỏng trước.

## Invariant, unique key và migration

Nhiều engine yêu cầu partition key tham gia mọi unique key/index toàn cục, hoặc không hỗ trợ một số constraint xuyên partition như người dùng kỳ vọng. Khi đó `UNIQUE (event_id)` có thể phải thành `UNIQUE (occurred_at, event_id)`, làm thay đổi khả năng đảm bảo định danh toàn bảng. Nếu invariant cần toàn cục, giữ registry/sequence riêng hoặc chọn schema khác; không giả định local unique index tương đương global uniqueness.

Partitioning hiện hữu cũng ảnh hưởng đến foreign key, ORM relation, query planner, backup/restore và công cụ migration tùy engine. Trước khi triển khai, kiểm engine/version đang chạy, hỗ trợ DDL online, cách ghi khi chuyển layout và đường rollback. Với bảng đã có dữ liệu, thử trên bản sao có kích thước/độ lệch gần thực tế, đo lock, WAL/redo, replication lag và dung lượng tạm.

## Quản trị retention và truy vấn

Drop/detach partition cũ có thể rẻ hơn xóa từng row, nhưng chỉ an toàn khi chính sách retention cho phép loại bỏ toàn bộ khoảng dữ liệu đó và downstream đã hoàn tất. Quy trình cần tính đến late-arriving events, foreign references, archive, backup và yêu cầu khôi phục. Tạo partition trước kỳ ghi; thiếu partition cần cảnh báo trước khi insert bắt đầu lỗi.

Kiểm tra `EXPLAIN` để xác nhận pruning thực sự diễn ra với các predicate production. Hàm bọc partition column, cast sai kiểu, điều kiện thiếu khoảng thời gian hoặc kế hoạch generic có thể khiến engine mở nhiều partition. Đo cả query latency, số partition được truy cập, thời gian insert và chi phí bảo trì.

## Quyết định

Partition khi có workload/retention cụ thể giải quyết được và đội vận hành có khả năng quản lý partition lifecycle. Nếu chỉ cần tăng tốc truy vấn, thử index và query shape trước. Nếu cần phân phối ghi/dữ liệu qua nhiều máy, đó là bài toán sharding với routing, rebalancing và failure domain riêng.
