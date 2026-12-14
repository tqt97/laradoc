---
title: "CI/CD cho Laravel với Github Actions: Tự động hóa quy trình Deploy"
excerpt: "Hướng dẫn xây dựng Pipeline CI/CD chuyên nghiệp cho ứng dụng Laravel bằng Github Actions, từ bước chạy Unit Test đến tự động Deploy lên Server qua SSH."
date: 2026-04-18
category: DevOps
image: /prezet/img/ogimages/blogs-devops-cicd-github-actions.webp
tags: [devops, github-actions, cicd, laravel, automation, deployment]
---

Bạn vẫn đang dùng FTP để upload code lên server? Hay phải SSH vào server và gõ `git pull` thủ công mỗi khi có thay đổi? Đã đến lúc để **Github Actions** lo việc đó. Một quy trình CI/CD chuẩn sẽ giúp bạn yên tâm hơn mỗi khi bấm nút "Merge".

## CI là cổng chất lượng có điều kiện

CI nên chạy trên pull request và commit được merge: cài dependency theo lock file, kiểm syntax/static analysis, test, build assets và đóng gói artifact. Branch protection phải yêu cầu đúng status checks; chỉ workflow xanh không tự ngăn merge nếu repository không bật policy đó. Tách unit/feature/integration job để biết failure domain và có thể cache dependency mà không cache secret/artifact sinh từ untrusted PR.

## Build một lần, promote cùng artifact

Không build lại source khác nhau ở mỗi môi trường. Tạo image/artifact immutable từ commit đã kiểm tra, gắn commit digest và promote artifact đó qua staging/production. Nếu cần SSH, deploy user chỉ có quyền thao tác release cần thiết; không chạy script tùy ý với credential production cho workflow từ fork hoặc branch chưa tin cậy. Pin third-party Actions theo full commit SHA, giới hạn `permissions`, bảo vệ environment bằng reviewer/ruleset và ưu tiên short-lived credentials/OIDC khi hạ tầng hỗ trợ.

## Deploy Laravel mà giữ đường phục hồi

Deploy release mới vào thư mục/image riêng, chuẩn bị vendor/assets/config, health-check trước khi nhận traffic rồi chuyển traffic/symlink. Giữ release trước để rollback code. Không chạy `artisan down` trong quy trình cần zero downtime; không chạy nhiều migration song song từ từng replica. Chọn một migration job duy nhất, có lock/ownership và quyền DB tách biệt nếu cần.

Schema phải dùng expand-contract: thêm cấu trúc tương thích với code cũ, deploy code đọc/ghi tương thích, backfill theo batch, chuyển caller, rồi xóa cột cũ ở release sau. Rollback code không thể tự rollback migration đã làm mất dữ liệu. Queue worker cần restart có kiểm soát sau deploy; payload job cũ và mới có thể cùng tồn tại trong queue nên serialization/schema phải tương thích.

## Pipeline cần có policy và observability

- Dùng concurrency group để không cho deploy cũ ghi đè release mới hơn.
- Ghi commit/artifact digest, migration version, release ID và người phê duyệt.
- Smoke test health/readiness cùng một đường nghiệp vụ đại diện; health endpoint không chỉ trả 200 khi dependency chết.
- Chỉ chuyển traffic sau khi readiness đạt; theo dõi error rate/latency sau chuyển và có ngưỡng tự dừng/rollback.
- Giữ secret ngoài log và artifact; rotate credential khi runner hoặc deploy host bị lộ.

Zero downtime là mục tiêu của toàn bộ app, DB, queue và dependency chain, không phải thuộc tính tự có từ thao tác symlink. Chọn chiến lược theo khả năng chạy hai phiên bản cùng lúc, thời gian migration, session/job compatibility và yêu cầu rollback.
