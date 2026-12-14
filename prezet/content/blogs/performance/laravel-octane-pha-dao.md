---
title: "Laravel Octane: Phá bỏ giới hạn hiệu năng của PHP-FPM"
excerpt: "Tìm hiểu sâu về Laravel Octane, cách nó sử dụng Swoole và RoadRunner để giữ ứng dụng luôn trong RAM, xử lý hàng nghìn request mỗi giây và những lưu ý \"sống còn\" về State Management."
date: 2026-04-18
category: Performance
image: /prezet/img/ogimages/blogs-performance-laravel-octane-pha-dao.webp
tags: [laravel, octane, performance, swoole, roadrunner, high-availability]
---

Trong mô hình PHP-FPM phổ biến, request mới chạy qua lifecycle ứng dụng mới; OPcache có thể giữ compiled bytecode nên “đọc lại hàng trăm file” không đồng nghĩa parse/compile lại toàn bộ source. Laravel vẫn chịu chi phí bootstrap/container cho request. Octane giữ worker sống qua nhiều request để khấu hao một phần chi phí khởi tạo, đổi lại ứng dụng phải quản lý state và lifetime dài hơn.

## 1. Cơ chế hoạt động: Từ "Request-based" sang "Worker-based"

Trong mô hình PHP-FPM truyền thống, PHP là một ngôn ngữ "Shared-nothing": mỗi request là một thế giới riêng, chạy xong rồi chết (stateless).

Laravel Octane thay đổi luật chơi bằng cách chạy ứng dụng dưới dạng **Worker**.

- Nó boot Laravel framework **duy nhất 1 lần** và giữ toàn bộ instance đó trong RAM.
- Khi có request đến, Worker chỉ việc thực thi logic nghiệp vụ (Controller/Action) và trả về kết quả ngay lập tức.
- Kết quả phụ thuộc tỷ trọng bootstrap so với DB/network/CPU, server config và concurrency. Không có latency/throughput cố định do bật Octane; benchmark cùng endpoint, payload, PHP extension, số worker và dependency trước/sau.

## 2. Swoole vs RoadRunner: Chọn phe nào?

Octane hỗ trợ 2 "động cơ" chính:

- **Swoole:** PHP extension cung cấp server/runtime và coroutine APIs. Coroutine concurrency không đồng nghĩa code PHP tùy ý chạy song song trên nhiều thread; phải hiểu hook, blocking call và extension compatibility.
- **RoadRunner:** Worker PHP được quản lý bởi binary Go và giao tiếp qua process protocol. Cả hai runtime đều có yêu cầu version, deployment và lifecycle riêng; lựa chọn theo extension cần dùng, operating model và khả năng debug, không theo tuyên bố “ổn định hơn” chung chung.

## 3. "Hố tử thần": Vấn đề về State Management

Vì ứng dụng nằm trong RAM mãi mãi, bạn không còn sự bảo vệ của mô hình "Shared-nothing". Đây là nơi các bug Senior xuất hiện:

### 3.1 Memory Leak

Nếu bạn thêm một phần tử vào mảng `static` trong class ở mỗi request, mảng đó sẽ to dần lên theo thời gian và làm server hết RAM (OOM).

### 3.2 State Leak (Rò rỉ dữ liệu)

Service sống lâu có thể giữ mutable request/user data nếu developer ghi dữ liệu đó vào property static/singleton. Request kế tiếp trên cùng worker có thể quan sát state cũ nếu lifecycle không reset. Không phải mọi singleton đều unsafe; rủi ro nằm ở state phụ thuộc request được giữ qua boundary. Không lưu principal, request, mutable collection hay per-request cache vào object sống lâu trừ khi framework bảo đảm reset và behavior đó đã được kiểm chứng.

## 4.Câu hỏi nhanh

Không dựa vào một cấu hình “flush mọi custom singleton” nếu chưa xác minh trên Octane version/worker đang chạy. Cách an toàn nhất thường là stateless service: truyền dữ liệu request vào method, không giữ nó trong property. Nếu dependency cần reset, dùng lifecycle hook/documented listener của đúng version, viết test hai request liên tiếp trên cùng worker với hai user khác nhau và quan sát state đã được xóa.

## 5. Kết luận

Chỉ cân nhắc Octane khi profile cho thấy bootstrap/runtime overhead đáng kể và workload có đủ concurrency để lợi ích vượt chi phí vận hành. Trước rollout, kiểm state leakage, memory growth, worker recycle, graceful shutdown, extension compatibility và queue/HTTP lifecycle. Đo p95/p99, throughput, CPU/memory và error rate; giữ canary/rollback. Persistent worker không tự giải quyết DB bottleneck, và PHP-FPM có thể phù hợp hơn nếu ứng dụng stateless nhưng chủ yếu chờ I/O.
