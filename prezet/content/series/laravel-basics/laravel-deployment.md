---
title: "Deploy Laravel an toàn: Artifact, Migration và Rollback"
excerpt: "Ôn luồng build/deploy, secret và cache cấu hình, worker lifecycle, migration tương thích, health check và phục hồi khi release lỗi."
date: 2026-01-23
category: DevOps
image: /prezet/img/ogimages/series-laravel-basics-laravel-deployment.webp
tags: [laravel, devops, deployment, docker, cicd]
order: 27
---

Rất nhiều developer:

* Code chạy tốt ở local
* Nhưng fail khi lên production

Vì thiếu kiến thức về **Deployment & DevOps**.

## Deployment là gì?

> Là quá trình đưa code từ local lên môi trường production.

## Các môi trường (Environment)

* Local (dev)
* Staging (test)
* Production (live)

Promote cùng một artifact đã build/test qua staging rồi production; tránh build khác nhau ở mỗi môi trường. Local, CI, staging và production phải có cấu hình riêng, còn secret được cấp từ secret manager/environment chứ không commit trong repo.

## Flow deploy chuẩn

```txt
Code → Git → CI → Build → Deploy → Monitor
```

## Cấu hình môi trường (.env)

```txt
APP_ENV=production
APP_DEBUG=false
```

Không commit .env

## Tối ưu Laravel cho production

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Các lệnh cache tạo artifact từ config/routes/views hiện tại. Chạy sau khi cập nhật release và environment; không sửa `.env` tại chỗ rồi kỳ vọng config cache cũ tự đổi. `route:cache` cũng yêu cầu route definitions tương thích với cache.

## Queue & Scheduler

Worker là process dài hạn do process manager/container orchestrator giám sát; sau deploy phải restart để nạp code mới (`queue:restart` hoặc cơ chế của platform). Cấu hình `--timeout`, `retry_after`, memory và concurrency phải khớp.

Scheduler thường chạy qua một cron gọi `schedule:run` mỗi phút; `schedule:work` là process foreground hữu ích ở một số môi trường, không phải mô hình bắt buộc cho mọi production.

## Web Server

* Nginx hoặc Apache; lựa chọn phụ thuộc platform và đội vận hành.

Nginx + PHP-FPM là một cấu hình phổ biến, không phải điều kiện để chạy Laravel.

## Docker (rất quan trọng)

> Đóng gói ứng dụng thành container

Lợi ích:

* Giảm khác biệt runtime giữa môi trường nếu image/dependency giống nhau
* Dễ đóng gói và triển khai

Container không mang theo database state/secret tự động; environment-specific config vẫn phải được cấp và kiểm tra riêng.

## CI/CD là gì?

### CI (Continuous Integration)

* Run test
* Check code

### Continuous Delivery / Deployment

* Delivery giữ artifact sẵn sàng phát hành; Deployment tự động đưa thay đổi tới production. Pipeline có thể có approval gate theo mức rủi ro.

Tools:

* GitHub Actions
* GitLab CI

## Zero Downtime Deployment

> Deploy mà không làm gián đoạn user

### Cách làm

Symlink sang release mới chỉ nguyên tử ở đường dẫn file; nó không làm schema, worker và request đang chạy tương thích tự động. Một quy trình release thường gồm:

1. Build artifact bất biến; kiểm tra dependency, config và asset.
2. Tạo release directory, cài dependencies và chuẩn bị quyền/storage link.
3. Chạy migration theo expand-and-contract để code cũ/mới cùng đọc được trong giai đoạn chuyển tiếp.
4. Atomically đổi symlink hoặc rolling deploy, reload/restart process phù hợp.
5. Kiểm tra readiness, error rate, queue lag và smoke test; giữ release cũ để rollback code.

Rollback code không đồng nghĩa rollback database. Tránh migration destructive trong cùng release cần rollback nhanh.

## Real Case Production

**Laravel App**

* Nginx + PHP-FPM
* Redis (cache + queue)
* MySQL
* Supervisor (queue worker)

## Monitoring & Logging

* Log file
* Sentry
* New Relic

Phải theo dõi hệ thống

## Readiness, backup và rollback

Liveness trả lời process còn sống; readiness trả lời instance đã sẵn sàng nhận traffic. Health endpoint không nên lộ secret hoặc gọi mọi dependency theo cách gây cascade. Ghi runbook gồm người chịu trách nhiệm, lệnh/metric, điều kiện dừng rollout, rollback code, forward-fix schema và cách drain worker.

Backup chỉ hữu ích khi đã thử restore. Ghi RPO/RTO, encryption, retention, quyền truy cập và kết quả restore drill; bản backup cùng credentials bị lộ không phải kế hoạch khôi phục an toàn.

## Release state machine và tiêu chí dừng

Một release đi qua built → validated → migrated compatibly → traffic shifted → healthy → old release retired. Mỗi bước cần health signal và abort condition. Smoke test nên gọi critical read/write path với dữ liệu test, không chỉ homepage trả 200. Canary theo instance/traffic giúp phát hiện lỗi sớm; theo dõi exception rate, p95/p99, DB connections, queue age và provider failure.

Artifact nên bất biến, gắn commit/dependency lock/checksum; production không chạy `composer update` để resolve version khác CI. Tách build-time config và runtime secret. Nếu config cache được tạo trong image nhưng secret inject lúc container start, bảo đảm cache được tạo với đúng runtime config.

## Migration, worker và compatibility window

Code cũ/mới có thể chạy đồng thời trong rolling deploy; worker cũ còn sống sau khi web đổi. Dùng expand-contract, deploy reader/writer tương thích, backfill resumable, drain worker cũ rồi mới contract. Migration khóa bảng dài nên tách bước hoặc chọn online DDL phù hợp engine.

Hiểu grace period của process manager, timeout và `retry_after`; job bị terminate/retry không được tạo side effect trùng. Giữ payload job tương thích khi backlog tồn tại qua deploy; xóa/rename class job quá sớm có thể làm job cũ không deserialize được.

## Rollback code và khôi phục dữ liệu

Rollback code là chuyển traffic về artifact trước; rollback schema là bài toán riêng. Nếu release đã ghi format mới, code cũ có thể không đọc được. Ưu tiên forward-fix khi đã có writes không tương thích. Khi restore backup, xác định RPO, downtime, event replay, secret rotation sau sự cố và cách xác minh dữ liệu nhất quán.

Diễn tập rollback trên staging với migration đại diện và queue có backlog. Ghi thời gian, người quyết định, metric kích hoạt, data loss chấp nhận được và quy trình thông báo. Nút rollback platform không thay kế hoạch đầy đủ.

## Bài tập ôn tập

Viết checklist release có migration thêm cột bắt buộc, hai web release đồng thời và worker cũ đang chạy. Nêu bước expand/backfill/contract, health signals để pause rollout, lệnh restart worker, cách rollback code và vì sao không chạy migration `down` phá dữ liệu như một thao tác rollback mặc định.

## Tài liệu tham khảo

* [Deployment – Laravel 13](https://laravel.com/docs/13.x/deployment)
* [Queues – Laravel 13](https://laravel.com/docs/13.x/queues)
* [Task Scheduling – Laravel 13](https://laravel.com/docs/13.x/scheduling)

## Anti-pattern

* **Deploy thủ công** Dễ lỗi

* **Không có staging** Bug lên production

* **Không backup** Mất dữ liệu

## Performance Tips

* Cache config
* Optimize autoload

```bash
composer install --optimize-autoloader --no-dev
```

## Mindset

Junior:

> Code xong là xong

Senior:

> Code phải deploy được, chạy ổn định và monitor được

## Câu hỏi thường gặp (Interview)

<details open>
<summary>1. Deployment là gì?</summary>

Là chuyển artifact/config/schema/process sang trạng thái phục vụ traffic có kiểm soát, gồm readiness, compatibility, quan sát sau phát hành và phục hồi.

</details>

<details open>
<summary>2. CI/CD là gì?</summary>

CI kiểm tra/build thay đổi; continuous delivery giữ artifact sẵn sàng phát hành, còn continuous deployment tự động đưa artifact qua production theo policy. Cả hai cần provenance và kiểm soát secret.

</details>

<details open>
<summary>3. Docker dùng để làm gì?</summary>

Đóng gói runtime/dependency thành image bất biến; image không bao gồm secret/runtime state và không thay orchestration, health check hay backup.

</details>

<details open>
<summary>4. Zero downtime deployment là gì?</summary>

Giữ service nhận traffic khi release chuyển đổi; cần schema/API compatibility, readiness, graceful worker drain và rollback/forward-fix. Đổi symlink một mình không bảo đảm zero downtime.

</details>

<details open>
<summary>5. Tại sao cần staging?</summary>

Staging kiểm tra config/integration/release procedure gần production; chỉ có giá trị nếu artifact/schema/permissions đủ tương đồng. Nó không thay canary vì tải và dữ liệu production khác.

</details>

## Kết luận

Deployment & DevOps giúp bạn:

* Đưa sản phẩm đến user
* Đảm bảo hệ thống ổn định
* Scale hệ thống

Đây là kỹ năng bắt buộc của backend engineer hiện đại.
