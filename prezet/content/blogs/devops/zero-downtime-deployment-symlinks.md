---
title: "Zero-downtime deployment: release directories, traffic switch và giới hạn rollback"
excerpt: "Phân tích release symlink và blue-green qua tính tương thích giữa phiên bản, atomic switch, OPcache, queue, schema migration và tiêu chí phục hồi."
date: 2026-04-18
category: DevOps
image: /prezet/img/ogimages/blogs-devops-zero-downtime-deployment-symlinks.webp
tags: [devops, deployment, release, laravel, linux, rollback]
---

“Zero downtime” là thuộc tính của cả request path trong một lần chuyển phiên bản, không phải của riêng lệnh đổi symlink hay load balancer. Mục tiêu thực tế thường là không có lỗi vượt SLO trong cửa sổ deploy; vẫn có thể có request dài, kết nối bị đóng hoặc dependency gián đoạn. Trước khi chọn chiến lược, xác định thời gian gián đoạn cho phép, cách đo, khả năng chạy đồng thời hai phiên bản và giới hạn phục hồi.

## 1. Release directory và symlink

Mỗi release có thư mục riêng, ví dụ `releases/<release-id>`, được dựng từ artifact bất biến. `shared/` chứa state cần tồn tại qua release như `.env` và storage được mount/link có chủ đích. `current` trỏ đến release đang phục vụ. Quy trình thường là:

1. Tạo release mới và đưa artifact vào đúng vị trí.
2. Gắn cấu hình/state dùng chung; không copy ngược log hoặc upload giữa các bản release.
3. Kiểm tra dependency, quyền, cấu hình, asset và khả năng khởi động trước khi nhận traffic.
4. Chạy migration tương thích ở bước được điều phối riêng; xác nhận kết quả.
5. Chuyển symlink bằng thao tác rename trong cùng filesystem, hoặc đổi upstream nếu web server trỏ trực tiếp vào release.
6. Theo dõi metric theo release; giữ một số release trước để phục hồi code.

Rename một symlink có thể là atomic ở mức filesystem khi thao tác đúng trên cùng filesystem, nhưng request đang chạy, nhiều host, cache đường dẫn, PHP-FPM và cấu hình web server vẫn có thể quan sát trạng thái cũ/mới khác nhau. Không dùng quy trình `rm current; ln -s ... current` vì giữa hai lệnh đường dẫn có thể không tồn tại. Nếu nhiều máy phục vụ traffic, cần rollout hoặc điều phối từng máy; đổi link trên một host không chuyển cả cụm.

Storage dùng chung cần kiểm tra ownership và semantics. Release mới ghi trực tiếp vào cùng thư mục upload có thể gây tương thích ngược với code cũ; asset có hash giúp tránh ghi đè file cũ. Giữ `.env` chung không có nghĩa cấu hình cache trong framework tự cập nhật. Sau deploy, cần xác định lệnh config/cache nào chạy trong build và lúc khởi động, tránh chạy lệnh ghi vào shared state từ nhiều host cùng lúc.

## 2. OPcache và tiến trình PHP

Không mặc định symlink switch luôn đòi restart PHP-FPM, cũng không mặc định OPcache chắc chắn nạp release mới. Hành vi phụ thuộc `opcache.validate_timestamps`, `opcache.revalidate_freq`, `opcache.use_cwd`, realpath cache, cách web server đặt document root và cách PHP resolve đường dẫn. Với timestamp validation bị tắt, code có thể tiếp tục dùng bytecode cũ cho tới khi process/cache được làm mới. Với một số cấu hình, đường dẫn đã resolve qua symlink khiến release mới có cache key khác.

Chọn một cơ chế nhất quán: reload/restart PHP-FPM có kiểm soát, deploy mỗi release vào đường dẫn vật lý và cấu hình worker/web server phù hợp, hoặc dùng nền tảng quản lý process/cache đã được kiểm chứng. Reload cần graceful để request đang chạy hoàn tất; thao tác reset OPcache từ một HTTP endpoint công khai vừa không đáng tin giữa nhiều FPM process, vừa tạo rủi ro bảo mật. Diễn tập trên đúng cấu hình production-like và xác minh response mang release ID mới trước khi chuyển toàn bộ traffic.

## 3. Blue-green và canary

Blue-green duy trì hai môi trường đủ khả năng chạy ứng dụng. Cài release vào Green, kiểm tra qua đường nội bộ, rồi chuyển load balancer hoặc service routing. Cách này cho đường quay lui traffic rõ khi Blue vẫn hoạt động, nhưng cần tài nguyên cho hai phiên bản, dữ liệu/session/cache dùng chung có tương thích, và kiểm tra trạng thái trước/sau switch. Không thể gọi là rollback tức thì nếu request đang chạy, queue đã nhận payload mới hoặc migration đã thay đổi schema.

Canary chuyển một phần traffic trước, theo dõi error rate, latency, saturation và lỗi nghiệp vụ theo release. Chỉ có giá trị nếu định tuyến phân biệt được phiên bản, mẫu traffic đủ đại diện, ngưỡng dừng được định nghĩa trước và có người/cơ chế thực hiện bước kế tiếp. Với ít traffic, khoảng thời gian canary ngắn có thể không phát hiện lỗi hiếm; tăng thời lượng hoặc dùng kiểm thử chủ động thay vì kết luận từ vài request thành công.

## 4. Schema migration và rollback code

Trong lúc chuyển traffic có thể cùng lúc tồn tại request từ code cũ và mới. Dùng expand-contract: thêm cấu trúc mới mà code cũ bỏ qua; deploy code tương thích; backfill theo batch; chuyển reader/writer; kiểm tra không còn caller cũ; xóa cột/bảng ở một release sau. Đánh giá lock, thời gian DDL, dung lượng log và replication lag theo DB engine/version thực tế.

Rollback code chỉ an toàn khi schema và dữ liệu vẫn tương thích với release cũ. Nếu release mới ghi định dạng mà code cũ không đọc được, traffic switch ngược có thể làm lỗi nặng hơn. Với migration phá hủy dữ liệu, xác định trước forward-fix, restore và RPO/RTO; backup chưa được restore thử không phải bằng chứng rằng có thể phục hồi trong thời gian yêu cầu.

## 5. Queue, scheduler và side effect

`php artisan queue:restart` yêu cầu worker Laravel đang chạy kiểm tra tín hiệu restart theo cơ chế framework và thoát sau job hiện tại; process manager phải khởi tạo worker mới từ release cần thiết. Lệnh này không tự đảm bảo mọi worker nhận tín hiệu, cũng không dừng ngay job treo. Đặt timeout, retry_after/visibility timeout và shutdown grace period theo queue driver; tránh để một job bị worker mới nhận khi worker cũ còn tiếp tục xử lý.

Queue có thể chứa payload do phiên bản trước tạo. Giữ schema payload tương thích qua thời gian lưu job, dùng version rõ ràng khi cần và triển khai consumer hiểu cả dạng cũ/mới trước khi producer chuyển hẳn. Các side effect ngoài DB cần idempotency hoặc cơ chế đối soát; deploy/rollback không đảm bảo một email, webhook hay thanh toán chỉ xảy ra một lần. Scheduler cần một cơ chế lock/leader phù hợp nếu chạy trên nhiều replica, không khởi chạy cron độc lập trên mọi container mà thiếu điều phối.

## 6. Tiêu chí xác nhận một chiến lược

Trước rollout, ghi nhận release ID hiện tại, metric nền, trạng thái migration và số job đang chạy. Chuyển một phạm vi nhỏ, gọi smoke test qua đường traffic thực, xác nhận release ID và theo dõi ngưỡng đã chọn. Sau switch, xác nhận mọi instance đã hội tụ, worker mới đã nhận job, queue age không tăng bất thường và lỗi nghiệp vụ không vượt ngưỡng. Chỉ dọn release cũ khi hết cửa sổ phục hồi và biết chắc request/process nào còn tham chiếu đến nó.

Symlink giảm thời gian thay code trên một host; blue-green giảm blast radius khi chuyển traffic; canary cung cấp tín hiệu trên một phần tải. Không chiến lược nào thay thế schema tương thích, observability và diễn tập phục hồi. Bài [CI/CD Laravel](/blogs/devops/cicd-github-actions) đi sâu vào policy pipeline và artifact; phần này tập trung vào semantics runtime của lần chuyển release.
