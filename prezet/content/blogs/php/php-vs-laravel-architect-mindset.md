---
title: "PHP Runtime Foundations: Request, memory, serialization và I/O"
excerpt: "Nắm mô hình runtime PHP trước khi đọc abstraction của framework: lifecycle request, process dài hạn, dữ liệu serialize và chi phí I/O."
date: 2026-04-18
category: PHP
image: /prezet/img/ogimages/blogs-php-php-vs-laravel-architect-mindset.webp
tags: [php, runtime, memory-management, serialization, io]
---

Framework thay cách tổ chức ứng dụng, không xóa mô hình runtime bên dưới. Khi trace sự cố, phân biệt code PHP được thực thi, process quản lý request, lifetime của dữ liệu và thời gian chờ dependency giúp tránh đổ mọi chi phí cho Laravel.

## Request lifecycle và opcode cache

Trong PHP-FPM, worker process có thể xử lý nhiều request tuần tự, nhưng ứng dụng thường khởi tạo request/application state cho mỗi request rồi kết thúc lifecycle đó. OPcache giữ compiled bytecode để tránh compile lại mọi source file; nó không có nghĩa service container hay toàn bộ object graph được giữ an toàn qua request. Cần phân biệt process lifetime với request lifetime.

Request đi từ web server/FastCGI vào front controller, bootstrap ứng dụng, resolve route/middleware, chạy action, tạo response và kết thúc request hooks. Framework thêm bước và object resolution, nhưng bottleneck có thể nằm ở SQL, network, filesystem, serialization hoặc CPU trong application code. Đo từng span trước khi tối ưu framework.

## Source, opcodes và JIT

PHP parser chuyển source thành cấu trúc cú pháp rồi compiler tạo opcode cho Zend VM thực thi. OPcache giữ opcode đã biên dịch để tránh lặp phần compile trong các request sau; nó không giữ nguyên trạng thái ứng dụng như container hay object graph. Chi tiết triển khai thay đổi theo PHP version/build, vì vậy tránh dựa vào kích thước `zval` hay layout bộ nhớ cố định để dự đoán RAM của một ứng dụng.

JIT có thể biên dịch một số đường thực thi sang machine code, nhưng không loại thời gian chờ DB/network và không tự biến PHP thành runtime song song. Với endpoint I/O-bound, query plan, round trip hoặc payload thường chi phối. Chỉ đánh giá JIT bằng benchmark CPU-bound có profile, cùng PHP build và workload; kiểm latency/throughput lẫn CPU/memory thay vì bật như một cờ tối ưu mặc định.

## Value, object handle và memory

PHP dùng refcounting cho nhiều giá trị và copy-on-write cho array/string ở những đường phù hợp. `unset()` bỏ reference của biến nhưng allocator có thể giữ vùng nhớ để tái sử dụng trong process. Object variable thường giữ handle tới object; truyền object vào hàm không tạo deep copy tự động.

Trong request-based runtime, request shutdown dọn phần lớn request-scoped state. Trong Octane/worker, static property, singleton chứa dữ liệu request và cache không bounded có thể sống lâu. Hãy thiết kế service stateless hoặc truyền context theo tham số; kiểm hai request/job liên tiếp trên cùng worker khi đổi sang persistent runtime.

## Serialization là hợp đồng dữ liệu

`serialize()`/unserialize PHP object gắn dữ liệu với class shape và magic hooks; không dùng serialized object không tin cậy vì object construction/gadget behavior có thể tạo rủi ro. Queue payload có thể sống lâu hơn một deployment, nên class rename, property thay đổi và model restore cần tương thích giữa worker cũ/mới. Khi payload là hợp đồng lâu dài, cân nhắc versioned scalar/JSON payload và migration strategy.

Serialization không đồng nghĩa snapshot toàn bộ runtime dependency. Tránh đưa credential, request object, service/container hoặc graph lớn vào payload. Chỉ lưu identifier cần thiết, rồi load state hiện tại tại nơi xử lý với kiểm tra quyền/invariant phù hợp.

## I/O, concurrency và phép đo

`await` hay Fiber không làm CPU-bound PHP song song tự động. Runtime có thể cho phép cooperative concurrency khi I/O được tích hợp/non-blocking; blocking call có thể chặn worker. Với FPM, tăng worker count giúp concurrency đến giới hạn CPU, DB connection và memory, nhưng không sửa N+1 hoặc downstream saturation.

Benchmark cần cố định PHP build/extensions, opcache, worker/runtime, warm/cold state, payload, DB/network và concurrency. Ghi p50/p95/p99, throughput, error rate, CPU và peak/resident memory. Dùng kết quả để quyết định có cần persistent worker hoặc process riêng; xem [framework trade-off theo workload](/blogs/architecture/framework-tradeoffs) cho phép so sánh ứng dụng hoàn chỉnh.
