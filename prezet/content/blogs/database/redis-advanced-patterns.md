---
title: "Redis patterns: cache, atomicity, stream và giới hạn vận hành"
excerpt: "Chọn Redis primitive theo durability và consistency; tránh coi in-memory, Pub/Sub hay lock là semantics mặc định."
date: 2026-04-18
category: Database
image: /prezet/img/ogimages/blogs-database-redis-advanced-patterns.webp
tags: [redis, database, caching, streams, distributed-systems]
---

Redis là data structure server có thao tác in-memory và persistence/replication tùy cấu hình. Nhiều command được xử lý tuần tự trên execution thread chính, nhưng Redis hiện đại còn có I/O threading và các thành phần nền; “single-threaded nên không cần nghĩ về concurrency” là kết luận sai. Một command/script có thể atomic trong server nhưng client workflows nhiều lệnh vẫn cần protocol rõ.

## Cache: freshness, stampede và failure

Cache-aside đọc cache, miss thì lấy nguồn chuẩn và populate. Xác định TTL/freshness, invalidation khi write, cache key theo tenant/locale/permission và xử lý stale data. Jitter TTL giảm nhiều key hết hạn cùng lúc; stampede cùng một key cần single-flight/lock hoặc stale-while-revalidate có giới hạn. Nếu Redis outage, quyết định fail-open hay fail-closed theo tải DB và độ nhạy dữ liệu; fallback trực tiếp có thể gây overload nguồn chuẩn.

Cache không phải source of truth nếu eviction, restart hoặc replication lag có thể làm mất dữ liệu. Kiểm tra memory policy, maxmemory, persistence, replication và recovery theo yêu cầu RPO/RTO. Tránh đặt session/payment state ở cache best-effort nếu hệ thống yêu cầu bền vững mà chưa có persistence/backup tương ứng.

## Atomic operation và Lua

Các command như `INCR`, `SET ... NX PX` cung cấp thao tác server-side nguyên tử riêng lẻ. Chuỗi `GET` rồi `SET` từ client có race; dùng transaction/pipelining khi mục tiêu là giảm round trip chưa chắc làm read-modify-write atomic. `WATCH`/`MULTI` optimistic transaction hoặc Lua script phù hợp khi nhiều key operation phải được kiểm tra/cập nhật cùng nhau; script dài có thể chặn event loop, nên giới hạn thời gian và dữ liệu xử lý.

Distributed lock với lease cần owner token duy nhất và compare-and-delete atomic khi release; TTL hết hạn trong lúc holder còn chạy vẫn có thể cho phép hai worker cùng hoạt động. Lock không thay invariant ở database, unique constraint hay idempotency. Nếu resource nhận stale writes, cần fencing/version condition ở resource sở hữu dữ liệu.

## Pub/Sub, Streams và queue

Pub/Sub gửi realtime nhưng subscriber offline sẽ bỏ lỡ message; phù hợp notification best-effort. Redis Streams giữ entry và hỗ trợ consumer groups/pending entries, nhưng vẫn cần retention, reclaim pending, idempotent consumer và chiến lược backup/failover. “Có persistence” không tự đồng nghĩa exactly-once. Nếu message là business event không thể mất, chọn broker/storage theo durability, replay, ordering và vận hành cần thiết.

Theo dõi latency, command slowlog, hit ratio, evictions, memory fragmentation, replication lag và pending stream entries. Pipeline giảm network round trips nhưng có thể tạo burst memory/latency; đo batch size. Dùng Redis khi semantics và failure mode phù hợp, không chỉ vì benchmark một thao tác key-value nhanh.
