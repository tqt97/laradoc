---
title: "PHP vs Laravel: Đo chi phí runtime theo cùng một request"
excerpt: "Phân biệt bootstrap, I/O và application work khi profiling PHP tối giản với Laravel; framework selection cần cùng contract và benchmark tái lập."
date: 2026-04-18
category: PHP
image: /prezet/img/ogimages/blogs-php-php-vs-laravel-tradeoff.webp
tags: [php, laravel, architecture, performance, mindset]
---

## Tách chi phí runtime khỏi chi phí nghiệp vụ

Một CLI script nhỏ có thể chỉ cần bootstrap tối thiểu; endpoint Laravel đi qua router, middleware, container, validation, logging và serialization. So sánh số đó chỉ có ý nghĩa khi hai bên thực hiện cùng contract. “Ít framework” không đồng nghĩa tự động nhanh hơn: nếu bỏ validation, authorization, error handling hoặc observability, phép so đã đổi behavior.

Laravel cung cấp convention, container, request lifecycle, database tooling, queue và tích hợp hệ sinh thái. Đổi lại là bootstrap, object graph và framework behavior cần hiểu khi debug. Chi phí phụ thuộc version, config cache, dependency, server model (FPM/persistent worker), I/O và code path. Không dùng con số cố định như “Laravel luôn thêm 5–10 ms” để quyết định.

| Tiêu chí | PHP tối giản | Laravel |
| --- | --- | --- |
| Thời gian ra tính năng có validation/auth/logging | Tự chọn và ghép từng phần; ban đầu ít cấu trúc nhưng phải xây hợp đồng | Nhiều primitive sẵn, convention giảm quyết định lặp |
| Kiểm soát runtime/footprint | Có thể nhỏ nếu ứng dụng cũng nhỏ | Cần đo bootstrap và dependency graph trên workload thật |
| Bảo mật vận hành | Tự chịu trách nhiệm cho mọi ranh giới | Có cơ chế hỗ trợ, nhưng cấu hình sai hoặc gọi sai API vẫn tạo lỗ hổng |
| Tích hợp đội ngũ | Cần quy ước nội bộ rõ | Convention phổ biến giúp onboarding, nhưng cần biết framework lifecycle |

## Thiết kế benchmark có thể tái lập

Chốt cùng request, payload, validation, authorization, truy cập DB, log và response. Warm/cold start đo riêng; dùng cùng PHP build, opcache, DB/network, worker count và concurrency. Ghi latency p50/p95/p99, throughput, CPU, memory và error rate. Warm FPM request không giống Octane worker reuse; nêu rõ chế độ chạy. So sánh script trả `OK` với endpoint Laravel đầy đủ nghiệp vụ là benchmark sai contract.

Nếu framework bootstrap chiếm phần lớn latency ở workload ngắn, thử cache/config tối ưu, persistent worker hoặc service nhỏ chuyên biệt rồi đo lại. Nếu DB/network chiếm 95% thời gian request, đổi framework không xử lý bottleneck. Tối ưu theo profile của production-like workload, đồng thời tính cả chi phí duy trì giải pháp.

## Khi cần một service tối giản

Tách service khỏi Laravel khi có lý do đo được như cold-start budget, artifact/runtime bắt buộc, isolation bảo mật, ownership team hoặc scaling profile khác. Giữ contract API/event rõ, timeout và retry bounded, auth, trace ID, health check, deploy/rollback và quyền sở hữu dữ liệu. Một endpoint đẩy message vẫn cần xác thực, chống request trùng và xử lý lỗi broker; tối giản binary không làm biến mất các trách nhiệm này.

Trong ứng dụng Laravel, dùng container/provider để tích hợp extension thay vì fork framework nếu chưa có yêu cầu cụ thể. Chi phí bootstrap có thể quan trọng với workload rất ngắn và tần suất cao; nếu DB/network chiếm phần chính, đổi framework không giải quyết bottleneck. Bài [Framework Trade-offs](/blogs/architecture/framework-tradeoffs) đi sâu quyết định kiến trúc và chi phí vòng đời; bài [PHP Runtime Foundations](/blogs/php/php-vs-laravel-architect-mindset) tập trung request, memory, serialization và I/O.
