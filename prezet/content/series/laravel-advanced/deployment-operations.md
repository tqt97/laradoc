---
title: "Deployment và vận hành Laravel 13: release an toàn, rollback và capacity"
excerpt: "Ôn tập quy trình đưa Laravel 13 lên production: build artifact, config cache, zero-downtime migration, queue/Octane reload, health checks, rollback và xử lý incident."
date: 2026-04-10
category: Advanced Laravel
image: /prezet/img/ogimages/series-laravel-advanced-deployment.webp
tags: [laravel, deployment, devops, production, reliability]
order: 20
---

Deployment là thay đổi đồng bộ code, schema, config, workers, static assets và traffic. Một lệnh deploy thành công chưa chứng minh ứng dụng hoạt động: cần tương thích giữa phiên bản code chạy đồng thời, khả năng quan sát và cách phục hồi.

## 1. Build một artifact bất biến

CI chạy dependency install từ lockfile, static checks và tests, build frontend, tạo artifact có version/commit SHA. Deploy cùng artifact qua staging và production; không chạy `composer update` hoặc build tùy ý trên từng server. Secrets/config được cấp ngoài artifact. Ghi release ID vào log/health metadata để truy vết instance đang phục vụ code nào.

## 2. Release sequence và cache config

Release cơ bản: chuẩn bị thư mục release mới, link shared storage/secrets, cài artifact, chạy migration tương thích, build Laravel cache, switch symlink/traffic, gracefully reload queue/Octane, kiểm tra health và theo dõi metrics. Lệnh `php artisan optimize` cache config/events/routes/views; khi config cache bật, gọi `env()` ngoài file config trả về null. Runtime config phải đọc từ `config()`, không đọc `.env` trong code ứng dụng.

```sh
php artisan config:cache
php artisan event:cache
php artisan route:cache
php artisan view:cache
```

Chọn lệnh theo release và app; `optimize` có thể gom các cache tối ưu. Không dùng `optimize:clear` một cách vô thức trên production vì lệnh này cũng xóa keys trong default cache store theo tài liệu framework. Xác minh writable directory, symlink, permissions và opcache.

## 3. Expand-migrate-contract schema

Để code cũ và mới chạy song song: thêm cột nullable/table/index theo cách tương thích, deploy code đọc được cả schema cũ/mới, backfill có checkpoint, chuyển dần writes/reads, xác nhận dữ liệu rồi mới xóa cột cũ ở release sau. Tránh migration rename/drop cột mà worker cũ còn dùng. DDL lock behavior phụ thuộc engine, kích thước bảng và thuật toán; rehearsal trên dữ liệu đại diện, có timeout/monitoring và kế hoạch pause.

Rollback code không tự rollback dữ liệu/schema an toàn. Ưu tiên forward-compatible migration; nếu phải revert, xác định dữ liệu mới đã ghi có thể mất hay cần transform. Migration destructive cần backup/restore rehearsal, không chỉ dựa vào `down()`.

## 4. Queue và scheduler khi release

Queue worker là process dài hạn: `queue:restart` báo worker thoát sau job hiện tại; process manager phải khởi động bản mới. Cấu hình timeout nhỏ hơn `retry_after` theo driver, và graceful termination đủ thời gian xử lý. Payload job serialized từ release trước có thể được xử lý bởi code mới—giữ backward compatibility, version payload và hạn chế serialize model graph.

Đảm bảo chỉ một scheduler leader nếu triển khai nhiều node hoặc dùng cơ chế locking phù hợp. Scheduled command cần idempotent, có overlap protection/timeout và quan sát lần chạy cuối. Migration chạy đúng một lần qua release coordinator/lock, không để mọi replica cùng thực hiện.

## 5. Health, readiness và progressive delivery

Liveness cho biết process còn sống; readiness cho biết instance đủ điều kiện nhận traffic. Laravel health route hữu ích nhưng cần timeout/dependency policy để một Redis chậm không tạo restart storm. Với canary/blue-green: gửi ít traffic trước, so sánh error/latency/business metric, tăng dần, tự dừng khi vượt ngưỡng. Kiểm tra worker riêng và queue lag—HTTP health xanh không chứng minh asynchronous pipeline khỏe.

## 6. Capacity và security vận hành

Ước lượng PHP workers × DB connections/worker cùng queue workers, scheduler, admin jobs và replica budget. Set resource limits, file descriptors, request/job timeout và connection lifetime. TLS, least privilege DB credentials, secret rotation, filesystem permissions, debug mode off, log redaction và dependency patching là một phần của release checklist.

## 7. Rollback và incident runbook

Rollback cần định nghĩa: chuyển traffic về artifact cũ, reload workers, tương thích schema, cache/versioned keys, xử lý job đã enqueue từ release mới và giữ data integrity. Với sự cố payment, ưu tiên dừng side effect nguy hiểm, bảo toàn evidence, đối soát provider và replay idempotent; không xóa hàng queue để “làm sạch”. Runbook có owner, trigger, lệnh đã diễn tập và tiêu chí kết thúc.

## 8. Bài tập

Thiết kế deploy thêm `orders.currency` vào bảng lớn khi hai phiên bản app chạy cùng lúc. Viết từng release, backfill batch/resume, metrics, rollback path và cách giữ queue payload tương thích. Tham khảo [Deployment Laravel 13](https://laravel.com/docs/13.x/deployment), đặc biệt optimization, reload services và health route.
