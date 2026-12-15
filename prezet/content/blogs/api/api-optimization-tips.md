---
title: "API performance: tối ưu theo critical path và hợp đồng dữ liệu"
excerpt: "Đo latency, query, serialization và payload; chọn pagination, cache và compression theo workload thay vì mẹo chung."
date: 2026-04-18
category: API
image: /prezet/img/ogimages/blogs-api-api-optimization-tips.webp
tags: [api, performance, optimization, pagination]
---

API chậm có thể do queueing, DB, downstream, serialization, network hoặc client render. Trước khi đổi code, ghi baseline p50/p95/p99, throughput, error rate, query count/time, payload bytes và dependency latency. Tối ưu thành phần chiếm critical path; giảm số query mà làm mỗi query trả hàng triệu row chưa phải cải thiện.

Pagination tác động query plan, payload và client navigation cùng lúc. Chọn offset khi cần nhảy trang/tổng trang; chọn keyset khi duyệt tuần tự được và có ordering/index ổn định. Page size phải có trần, còn token phải gắn với đúng filter/sort và không thay authorization. Chi tiết thứ tự, continuation predicate, consistency khi dữ liệu đổi và cursor integrity nằm trong [API Cursor Pagination](/blogs/api/api-pagination-cursor-contract).

## Query, payload và compression

Eager loading giải quyết N+1 khi endpoint cần relation, nhưng chỉ select field cần và tránh tải graph không được serialize. API Resource/DTO làm rõ public contract và ngăn vô tình lộ column; chúng không tự giảm query. Đo SQL plan, cardinality và hydration time riêng; xem [N+1 và Eloquent hydration](/blogs/experience/n-plus-1-hieu-lam) khi bottleneck nằm ở relation loading.

Compression có lợi cho payload đủ lớn và client/network phù hợp, nhưng tiêu tốn CPU và có thể vô ích với nội dung đã nén. Cấu hình ở edge/server có gzip/Brotli theo `Accept-Encoding`, kiểm `Vary`, cache variant và tránh nén response nhạy cảm trong bối cảnh compression side-channel. Không mặc định payload giảm một tỷ lệ cố định.

Cache theo semantics: key phải bao gồm mọi dimension ảnh hưởng response (tenant, locale, permission, filter); invalidation/freshness phải có contract. Conditional request giúp giảm transfer khi representation chưa đổi, nhưng không giảm chi phí tính response nếu server vẫn làm toàn bộ truy vấn. Xem [ETag và HTTP cache](/blogs/api/api-caching-etag) cho validator/revalidation và [Laravel Cache](/blogs/laravel/laravel-cache) cho cache-aside, invalidation và stampede.

Với export lớn, ưu tiên asynchronous job + object storage/download token khi latency/response size không phù hợp request đồng bộ. Streaming giảm buffer ở một số tầng nhưng không làm dữ liệu nhỏ hơn, và cần xử lý client disconnect, timeout, backpressure, transaction lifetime, driver buffering và partial response. Đo lại end-to-end sau mỗi thay đổi và kiểm regression trên endpoint tương tự.
