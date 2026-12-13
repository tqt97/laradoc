---
title: "Laravel 13 có gì mới: AI SDK, JSON:API, queue routing và vector search"
excerpt: "Tổng hợp các khả năng đáng chú ý của Laravel 13 và cách đánh giá khi áp dụng: yêu cầu PHP, AI SDK, JSON:API resources, vector search, queue routing và security changes."
date: 2026-02-19
category: Advanced Laravel
image: /prezet/img/ogimages/series-laravel-advanced-laravel-13.webp
tags: [laravel, laravel-13, upgrade, ai, api]
order: 21
---

Laravel 13 phát hành ngày 17/03/2026, yêu cầu PHP 8.3–8.6 theo support matrix hiện tại. Framework giữ thay đổi breaking ở mức thấp, đồng thời bổ sung first-party APIs. Khi ôn tập, phân biệt tính năng framework với package/runtime bên ngoài; kiểm tra migration guide và yêu cầu provider/database trước khi thiết kế dựa trên capability mới. Tham khảo [Laravel 13 Release Notes](https://laravel.com/docs/13.x/releases) và [Upgrade Guide](https://laravel.com/docs/13.x/upgrade).

## 1. Laravel AI SDK

SDK cung cấp abstraction Laravel cho generation, agents, tools, embeddings, image/audio và vector stores. Lợi ích là integration có cấu trúc với provider; nó không khiến model output đáng tin như dữ liệu đã validate. Rủi ro cần thiết kế: prompt injection, dữ liệu nhạy cảm gửi provider, tool authorization, cost/rate limits, timeout, retry/duplicate tool calls, audit và model/provider drift.

Đặt AI sau application boundary: use case xác thực user/resource, xây prompt từ dữ liệu đã lọc, gọi provider với timeout/budget, validate structured output, rồi yêu cầu domain layer kiểm tra invariant trước side effect. Không cho agent chạy tool quyền rộng trực tiếp. Log provider/model/latency/token/cost theo policy nhưng redact prompt/PII nhạy cảm. Test bằng fake provider và golden/behavioral cases; không giả định đầu ra deterministic.

## 2. JSON:API resources

Laravel 13 có first-party JSON:API resources hỗ trợ resource object, relationship inclusion, sparse fieldsets, links và headers theo spec. Dùng khi hệ sinh thái client/consumer cần interoperability của JSON:API; API resource thông thường vẫn phù hợp nếu contract riêng đã ổn định. Trước adoption, định nghĩa relationship authorization, pagination, error format, filtering, sparse fieldsets và compatibility. Include relation không được vượt tenant/policy scope; serialization format không thay authorization.

## 3. Semantic/vector search

Query builder có vector similarity support, thường kết hợp PostgreSQL + `pgvector` và embeddings. Vector search trả hàng gần về mặt embedding, không chứng minh chúng đúng hoặc được phép xem. Pipeline cần embedding model/version, chuẩn hóa/chunking, backfill, re-embedding strategy, index type/recall-latency tuning và hybrid lexical filtering. Áp authorization/tenant filter trong truy vấn trước khi dữ liệu ra response; đánh giá recall/precision trên dataset domain. Bảo vệ prompt/data ingestion trước nội dung độc hại.

## 4. Queue routing theo class và PHP attributes

`Queue::route(...)` cho phép khai báo connection/queue mặc định theo job class ở một nơi, giúp routing nhất quán khi job không tự chọn queue. Kiểm tra routing precedence nếu job gọi `onConnection`/`onQueue` và tránh đưa job critical vào queue bị starvation. Laravel 13 mở rộng attributes cho middleware/authorization, job control như tries/backoff/timeout, Eloquent/events/testing. Attributes thay cách khai báo chứ không thay việc hiểu lifetime, authorization và retry semantics.

## 5. Request forgery protection và cache TTL

CSRF middleware được formalize thành `PreventRequestForgery` và bổ sung origin-aware verification gồm `Sec-Fetch-Site`, vẫn giữ CSRF token. Không tắt token protection cho browser cookie auth; kiểm tra reverse proxy/origin, CORS và custom middleware trong upgrade. `Cache::touch(...)` gia hạn TTL entry hiện có mà không cần đọc rồi ghi lại; thao tác này không atomic với cập nhật business state và không thay cache invalidation/versioning.

## 6. Chiến lược áp dụng

Với từng feature, ghi use case, capability package/provider/database, failure mode, security review và fallback. Nâng cấp PHP/runtime trước framework, chạy upgrade guide, sau đó bật feature theo từng vertical slice. Giữ interface ở ranh giới nếu provider có thể đổi; không dựng abstraction lớn cho feature chưa dùng. Theo dõi cost/latency/data quality trước và sau rollout.

## 7. Câu hỏi ôn tập

1. Khi nào JSON:API resource phù hợp hơn API Resource tùy chỉnh?
2. Làm thế nào bảo đảm vector search không vượt tenant boundary?
3. Job có attribute timeout nhưng provider HTTP client timeout dài hơn thì điều gì xảy ra?
4. Vì sao AI tool output cần authorization và validation lần nữa?
5. `Cache::touch` giải quyết vấn đề nào, và vấn đề nào không?
