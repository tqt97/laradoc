---
title: "Laravel Octane: worker dài hạn, state isolation và rollout"
excerpt: "Đánh giá Octane theo bootstrap cost và concurrency; kiểm state qua request, memory growth, dependency lifecycle và khả năng rollback."
date: 2026-04-18
category: Performance
image: /prezet/img/ogimages/blogs-performance-laravel-octane-pha-dao.webp
tags: [laravel, octane, performance, swoole, roadrunner, high-availability]
---

Trong mô hình PHP-FPM phổ biến, request mới chạy qua lifecycle ứng dụng mới; OPcache có thể giữ compiled bytecode nên “đọc lại hàng trăm file” không đồng nghĩa parse/compile lại toàn bộ source. Laravel vẫn chịu chi phí bootstrap/container cho request. Octane giữ worker sống qua nhiều request để khấu hao một phần chi phí khởi tạo, đổi lại ứng dụng phải quản lý state và lifetime dài hơn.

## Runtime đổi từ request lifecycle sang worker dài hạn

PHP-FPM worker process có thể phục vụ nhiều request tuần tự. Framework khởi tạo và kết thúc request/application lifecycle cho từng request; OPcache giữ bytecode nhưng không đồng nghĩa giữ nguyên application container an toàn giữa các request. Không nên mô tả process PHP là “mỗi request khởi động rồi chết”.

Octane giữ application worker sống và tái sử dụng qua nhiều request để khấu hao bootstrap. Tác động hiệu năng phụ thuộc tỷ lệ bootstrap trên critical path; nếu request chủ yếu chờ DB hoặc upstream, Octane không làm dependency nhanh hơn. Nếu tăng concurrency, DB connection pool và downstream capacity có thể thành bottleneck sớm hơn.

| Dữ liệu/đối tượng | Lifetime mong muốn | Rủi ro khi giữ qua request |
|---|---|---|
| Config bất biến và compiled metadata | Worker/application | Thay đổi runtime có thể không được thấy cho đến khi worker restart |
| Authenticated user, request, locale | Request | Request kế tiếp có thể quan sát principal/context cũ |
| Mutable collection/static cache không bounded | Có giới hạn hoặc request-scoped | Tăng memory theo thời gian, dữ liệu cũ hoặc cross-request leak |
| DB client/HTTP client | Worker nếu connection lifecycle hỗ trợ | Stale connection, timeout và cleanup phải theo driver |

Không phải mọi singleton đều lỗi. Rủi ro là state mutable phụ thuộc request bị giữ trong object sống lâu, hoặc resource ngoài không được quản lý qua reconnect/recycle.

## Chọn runtime theo compatibility và vận hành

Octane có thể chạy với các application server như Swoole hoặc RoadRunner:

- **Swoole:** PHP extension cung cấp server/runtime và coroutine APIs. Coroutine concurrency không đồng nghĩa code PHP tùy ý chạy song song trên nhiều thread; phải hiểu hook, blocking call và extension compatibility.
- **RoadRunner:** Worker PHP được quản lý bởi binary Go và giao tiếp qua process protocol. Cả hai runtime có yêu cầu version, extension và lifecycle riêng; kiểm đúng phiên bản Octane/runtime cùng dependency của ứng dụng trước khi chọn.

Chạy test compatibility cho extension, signal handling, graceful shutdown, health check, worker restart và deploy artifact. Không suy ra coroutine/concurrency an toàn chỉ từ việc cài Swoole: blocking I/O có thể vẫn chặn worker, và coroutine không làm mọi đoạn PHP tự chạy song song.

## Kiểm soát state và memory qua nhiều request

Không lưu principal, request, mutable collection hay per-request cache vào property sống lâu. Truyền context vào method; nếu dependency cần reset, dùng lifecycle hook được hỗ trợ bởi đúng version và xác nhận bằng test trên cùng worker.

Thiết kế test state isolation bằng hai request tuần tự trên cùng worker: user A rồi user B; tenant A rồi tenant B; locale A rồi locale B. So cả response, log context và query scope. Test chạy mỗi request trên process mới có thể bỏ sót lỗi này.

Theo dõi RSS/memory theo số request xử lý, không chỉ memory ở thời điểm startup. Một đường tăng ổn định có thể chỉ ra reference bị giữ, cache không bounded hoặc buffer; đặt ngưỡng recycle theo khả năng vận hành và điều tra nguyên nhân thay vì xem recycle là cách sửa leak.

## Benchmark và rollout

So cùng request contract trên runtime thực tế: validation, authorization, serialization, DB và downstream đều giữ nguyên. Tách warm/cold start; cố định PHP build/extensions, worker count, concurrency, payload, connection pool và dataset. Ghi p50/p95/p99, throughput, error rate, CPU, RSS theo thời gian, DB connections, queueing và upstream latency.

Canary một phần traffic, kiểm error rate và memory sau nhiều chu kỳ request, thử graceful restart trong deploy rồi giữ đường rollback về FPM. Đọc đúng tài liệu phiên bản đang deploy cho worker recycling, lifecycle callback và process manager; không sao chép config từ version khác.

Chọn Octane khi profile cho thấy bootstrap là phần đáng kể của latency và team có thể vận hành worker dài hạn. Nếu DB/network chiếm phần chính, tối ưu query, pool và downstream trước; FPM có thể là lựa chọn đơn giản hơn. Quyết định cần dựa trên lợi ích đo được sau khi tính chi phí state isolation, capacity và rollout.
