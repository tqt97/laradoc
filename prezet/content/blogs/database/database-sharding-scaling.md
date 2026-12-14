---
title: "Database sharding: partitioning dữ liệu qua nhiều node"
excerpt: "Đánh giá shard key, routing, hot shard, giao dịch xuyên shard và chi phí vận hành trước khi chia database."
date: 2026-04-18
category: Database
image: /prezet/img/ogimages/blogs-database-database-sharding-scaling.webp
tags: [database, sharding, scalability, distributed-systems]
---

Sharding phân phối các hàng của cùng logical dataset lên nhiều database node và yêu cầu ứng dụng hoặc proxy định tuyến truy vấn. Nó tăng dung lượng và khả năng ghi theo chiều ngang, nhưng chuyển nhiều trách nhiệm từ một database sang hệ phân tán: routing, di chuyển dữ liệu, quan sát, backup, schema migration và xử lý giao dịch đa shard. Trước khi sharding, xác định bottleneck bằng workload/metrics; index, query plan, partitioning trong một node, read replica hoặc vertical scaling có thể giải quyết với chi phí thấp hơn.

## Chọn shard key theo truy vấn và lifecycle

Shard key tốt có cardinality/phân bố đủ đều, nằm trong phần lớn truy vấn cần định tuyến, và gom dữ liệu thường được đọc/cập nhật cùng nhau. Tenant ID thường giúp truy vấn tenant-local và cô lập workload, nhưng tenant lớn tạo hot shard. Hash phân bố đều hơn range theo thời gian nhưng làm range scan đắt; range giúp truy vấn tuần tự nhưng dễ nóng ở đầu range. Đánh giá cùng lúc:

- **Skew và hot key:** một tenant, celebrity account hoặc partition mới nhận phần lớn traffic.
- **Locality:** order, item và account có cần cùng transaction/query không.
- **Uniqueness:** unique constraint thường chỉ được đảm bảo trong shard; ID global cần cơ chế riêng.
- **Evolution:** thêm shard, đổi thuật toán/hash ring, split tenant hoặc chuyển vùng sẽ diễn ra thế nào.

`hash(key) % N` đơn giản nhưng thay đổi N có thể remap phần lớn key. Consistent hashing/vnode giảm remap trong một số thiết kế nhưng không loại bỏ migration, routing metadata hay cân bằng shard.

## Cross-shard là ranh giới kiến trúc

Query theo shard key có thể route tới một node. Query không có key có thể fan-out, tốn kết nối và latency theo shard chậm nhất, rồi cần merge/sort/paginate ở application. Pagination toàn cục đòi cursor/ordering nhất quán; `OFFSET` trên mỗi shard không tạo ra thứ tự toàn cục đúng một cách tự động.

Transaction ACID nhiều row trong cùng shard thường giữ được tính cục bộ. Cross-shard transaction cần distributed coordination hoặc thiết kế saga/outbox với trạng thái trung gian và bù trừ; không giả định một transaction Laravel có thể atomic qua nhiều connection/node. Các báo cáo toàn cục thường phù hợp với read model/warehouse được cập nhật bất đồng bộ hơn là fan-out trên đường request.

## Di chuyển và vận hành

Tách routing khỏi business logic để có thể ánh xạ key → shard qua metadata/config có version. Mở rộng thường cần dual-read/dual-write có kiểm soát, backfill idempotent, kiểm tra checksum/row counts, chuyển traffic theo cohort và có rollback plan. Tránh đổi mapping âm thầm khi request đang chạy; mọi bước phải quan sát được theo shard.

Theo dõi QPS, p95/p99, storage, replication lag, lock contention và tỷ lệ lỗi riêng từng shard. Sharding không chữa query kém hiệu quả; nó nhân số nơi phải tối ưu và tăng hậu quả của shard nóng. Chỉ triển khai khi có dữ liệu tải chứng minh node đơn là giới hạn và tổ chức có năng lực vận hành migration phân tán.
