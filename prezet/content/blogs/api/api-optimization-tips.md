---
title: "API performance: tối ưu theo critical path và hợp đồng dữ liệu"
excerpt: "Đo latency, query, serialization và payload; chọn pagination, cache và compression theo workload thay vì mẹo chung."
date: 2026-04-18
category: API
image: /prezet/img/ogimages/blogs-api-api-optimization-tips.webp
tags: [api, performance, optimization, pagination]
---

API chậm có thể do queueing, DB, downstream, serialization, network hoặc client render. Trước khi đổi code, ghi baseline p50/p95/p99, throughput, error rate, query count/time, payload bytes và dependency latency. Tối ưu thành phần chiếm critical path; giảm số query mà làm mỗi query trả hàng triệu row chưa phải cải thiện.

## Pagination là contract

Offset pagination dễ hiểu và hỗ trợ nhảy trang, nhưng offset lớn có thể buộc DB scan/skip nhiều row và kết quả dịch chuyển khi dữ liệu thay đổi. Cursor/keyset pagination dựa trên ordering ổn định (thường gồm timestamp và unique tie-breaker) để lấy trang kế tiếp; không thể mặc định chỉ dùng `id > last_id` nếu sort theo cột khác, key không unique hoặc cần nhảy đến trang tùy ý.

Giới hạn page size, validate cursor và định nghĩa behavior khi record bị insert/update giữa các page. Index phải hỗ trợ filter + ordering theo thứ tự phù hợp. Cursor token nên được encode/sign nếu caller không được phép sửa điều kiện/query state; authorization vẫn kiểm tra ở mỗi request.

## Query, payload và compression

Eager loading giải quyết N+1 khi endpoint cần relation, nhưng chỉ select field cần và tránh tải graph không được serialize. API Resource/DTO làm rõ public contract và ngăn vô tình lộ column; chúng không tự giảm query. Đo SQL plan, cardinality và hydration time riêng.

Compression có lợi cho payload đủ lớn và client/network phù hợp, nhưng tiêu tốn CPU và có thể vô ích với nội dung đã nén. Cấu hình ở edge/server có gzip/Brotli theo `Accept-Encoding`, kiểm `Vary`, cache variant và tránh nén response nhạy cảm trong bối cảnh compression side-channel. Không mặc định payload giảm một tỷ lệ cố định.

Cache theo semantics: key phải bao gồm mọi dimension ảnh hưởng response (tenant, locale, permission, filter); invalidation/freshness phải có contract. HTTP conditional requests (`ETag`, `If-None-Match`) có thể giảm transfer nhưng không giảm chi phí tính response nếu server vẫn làm toàn bộ truy vấn.

Với export lớn, ưu tiên asynchronous job + object storage/download token khi latency/response size không phù hợp request đồng bộ. Streaming giảm buffer ở một số tầng nhưng không làm dữ liệu nhỏ hơn, và cần xử lý client disconnect, timeout, backpressure, transaction lifetime, driver buffering và partial response. Đo lại end-to-end sau mỗi thay đổi và kiểm regression trên endpoint tương tự.
