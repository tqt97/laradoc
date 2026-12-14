---
title: "Advanced System Design: Thiết kế hệ thống chịu tải cao"
description: "Hệ thống câu hỏi về Sharding, Partitioning, Load Balancing tầng 4/7, và kiến trúc High Availability cho Senior Engineer."
date: 2026-04-18
tags: [system-design, high-availability, database, scalability, architect]
image: /prezet/img/ogimages/knowledge-advanced-system-design.webp
---

## Trình độ Chuyên gia (Senior/Architect)

<details>
  <summary>Q1: Phân biệt Database Sharding và Database Partitioning.</summary>

  **Trả lời:**
  - **Partitioning:** Chia một relation/table thành các partition theo key/range/list/hash. Partitioning thường được quản lý trong cùng logical database; vị trí vật lý và mức phân phối tùy engine/kiến trúc. Nó giúp partition pruning, quản lý retention và maintenance khi predicate khớp partition key, nhưng không tự bảo đảm query nhanh hay tăng tổng năng lực ghi.
  - **Sharding:** Phân phối các partition ngang qua nhiều database node, kèm routing theo shard key. Nó tăng capacity nhưng đưa thêm vấn đề phân bố lệch, cross-shard join/transaction, re-sharding, uniqueness và vận hành nhiều node. Sharding là một cách triển khai horizontal partitioning, không phải lựa chọn thay thế đơn giản cho mọi partition.

</details>

<details>
  <summary>Q2: Load Balancer tầng 4 (L4) và tầng 7 (L7) khác nhau như thế nào?</summary>

  **Trả lời:**
  - **L4:** Quyết định dựa trên thông tin transport/network như IP, port và protocol; không cần hiểu HTTP path/cookie. Phù hợp forwarding hiệu quả và giao thức không phải HTTP, nhưng policy routing theo request bị giới hạn.
  - **L7:** Hiểu application protocol (ví dụ HTTP) nên có thể route theo host/path/header, terminate TLS, áp dụng auth/rate limit hoặc retry policy. Việc parse/terminate và các tính năng bổ sung có cost; không thể kết luận mọi L4 luôn nhanh hơn mọi L7 nếu chưa benchmark cùng topology/config.

</details>

<details>
  <summary>Q3: Giải thích hiện tượng 'Thundering Herd' khi sử dụng Cache.</summary>

  **Trả lời:**
  Cache stampede xảy ra khi nhiều caller cùng miss một key và đồng thời chạy phép tính nguồn. Mức ảnh hưởng phụ thuộc arrival rate, thời gian rebuild và capacity của origin; không phải mọi hot-key expiry đều làm DB sập.
  **Giải pháp:** request coalescing/single-flight hoặc lock có TTL để giới hạn rebuild; stale-while-revalidate khi stale data được phép; TTL jitter để giảm synchronized expiry. Xác định lock timeout, lỗi rebuild, fallback và cách tránh owner lock chết làm key bị khóa lâu. Lock phân tán cần tính đến lease expiry/fencing nếu stale worker có thể ghi đè kết quả mới.

</details>

<details>
  <summary>Q4: CAP Theorem và sự đánh đổi giữa Consistency (C) và Availability (A)?</summary>

  **Trả lời:**
  CAP nói về một operation đọc/ghi tuyến tính hóa trong lúc network partition: hệ thống không thể đồng thời bảo đảm mọi request hoàn tất (availability theo định nghĩa) và consistency tuyến tính hóa. Partition tolerance là điều kiện failure model, không phải lựa chọn có thể bỏ trong mạng phân tán.
  - **CP behavior:** một số request bị từ chối/chờ để không trả kết quả vi phạm consistency.
  - **AP behavior:** request tiếp tục được phục vụ nhưng replica/operation có thể trả về hoặc tạo state chưa hội tụ.
  Đây không phải nhãn cố định cho cả database, cũng không có nghĩa AP được trả "bất cứ dữ liệu gì". Nêu rõ operation, consistency model, read/write path và hành vi khi partition; phần lớn quyết định thực tế là theo từng API/operation và thời điểm lỗi.

</details>

<details>
  <summary>Q5: Thiết kế hệ thống 'Distributed ID Generator' (như Snowflake của Twitter).</summary>

  **Trả lời:**
  Auto-increment vẫn phù hợp trong một database hoặc khi ID được cấp bởi một sequence authority; nó không phải mặc định "thảm họa". Snowflake-style ID cho phép node sinh ID cục bộ theo một bit layout, thường gồm:
  - 1 bit dự phòng.
  - 41 bit Timestamp (ms).
  - 10 bit Machine ID (phân biệt các server).
  - 12 bit Sequence (số thứ tự sinh ra trong cùng 1 ms).
  Tính duy nhất chỉ được giữ nếu worker ID không trùng trong cùng epoch/namespace và clock/sequence được xử lý đúng. Clock rollback, sequence cạn trong một millisecond, worker restart và timestamp rollover cần policy rõ (wait, reject, reserve range hoặc coordinator). ID gần sắp theo thời gian nhưng không phải thứ tự toàn cục tuyệt đối. Chọn layout/epoch theo retention horizon và yêu cầu privacy; ID có timestamp có thể lộ metadata.

</details>

## Tình huống phỏng vấn thực tế

**S1: Hệ thống của bạn đang bị DDOS ở tầng ứng dụng (L7). Bạn xử lý thế nào?**
**Xử lý:**
1. Xác định traffic vector và bảo vệ origin trước: upstream DDoS mitigation/CDN/WAF, autoscaling có giới hạn và network controls.
2. Rate limit theo nhiều tín hiệu (IP/prefix, account, token, endpoint) với quota phù hợp; IP-only dễ gây collateral damage và attacker có thể phân tán nguồn.
3. Cache/serve static và idempotent read ở edge; giữ dependency thiết yếu và đặt timeout/admission control cho backend.
4. Quan sát request rate, saturation, error/latency và false positive; chuẩn bị rule rollback/runbook. CAPTCHA/Proof-of-Work chỉ là friction cho một số abuse flow, không thay thế mitigation volumetric ở upstream.

**S2: Làm thế nào để thực hiện chuyển đổi Database từ MySQL sang PostgreSQL mà không làm gián đoạn hệ thống (Zero Downtime)?**
**Xử lý:**
1. Inventory schema, SQL semantics, collation/timezone/identity, constraints, stored procedures và workload; chọn source of truth và tiêu chí parity.
2. Tạo schema đích và backfill theo key range/checkpoint; job phải resumable, idempotent và kiểm soát replica/production load.
3. Đồng bộ các thay đổi phát sinh trong backfill bằng CDC/logical replication hoặc dual-write có outbox/reconciliation. Hai write độc lập không atomic; định nghĩa partial failure, retry, ordering và conflict resolution.
4. So sánh row counts/checksum theo partition và business invariants; chạy shadow reads/differential queries nếu rủi ro phù hợp.
5. Cut over theo cohort hoặc endpoint, theo dõi error/latency/replication lag; giữ rollback window và đường đồng bộ ngược nếu cần.
6. Chỉ ngừng nguồn cũ sau khi xác nhận consumer, backup/restore và retention requirements.
