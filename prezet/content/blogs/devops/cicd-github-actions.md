---
title: "CI/CD cho Laravel với GitHub Actions: pipeline có kiểm soát rủi ro"
excerpt: "Thiết kế pipeline Laravel từ pull request đến production: trust boundary, artifact bất biến, migration tương thích, concurrency, rollout và bằng chứng phục hồi."
date: 2026-04-18
category: DevOps
image: /prezet/img/ogimages/blogs-devops-cicd-github-actions.webp
tags: [devops, github-actions, cicd, laravel, deployment, supply-chain]
---

Một workflow xanh chỉ chứng minh các lệnh trong workflow đã thành công. Nó không chứng minh code đã được kiểm tra đủ, artifact trên production đúng với artifact đã test, hay hệ thống có thể phục hồi sau một lần phát hành lỗi. Pipeline đáng tin cậy phải xác định rõ điều gì được chạy ở mỗi trust boundary, artifact nào được promote, và ai chịu trách nhiệm chuyển traffic.

## 1. Pull request là ranh giới tin cậy

Với pull request, đặc biệt là pull request từ fork, coi source và dữ liệu build là không đáng tin. Chạy dependency install, static analysis, test và asset build trong runner không có quyền deploy production. Không đưa secret vào job có thể thực thi code do contributor kiểm soát. Tránh cấp `write-all`; khai báo permission nhỏ nhất cần dùng ở cấp workflow hoặc job, rồi tách job có quyền ghi/publish khỏi job kiểm tra source.

Một pipeline Laravel thường cần các lớp kiểm tra sau:

1. **Cấu trúc và chất lượng:** Composer validation, formatter/linter, static analysis và kiểm tra cấu hình.
2. **Hành vi:** unit test cho logic thuần; feature test cho HTTP, authorization và transaction; integration test cho DB/cache/queue khi hợp đồng phụ thuộc dịch vụ đó.
3. **Đóng gói:** build frontend, tạo image hoặc archive, kiểm tra dependency và quét artifact theo policy của dự án.
4. **Tích hợp:** kiểm tra migration trên schema đại diện, khởi động ứng dụng từ artifact cuối và chạy smoke test.

Chạy job độc lập khi chúng có thể cho kết quả song song và failure domain khác nhau. Cache dependency chỉ là tối ưu thời gian, không phải nguồn dữ liệu đáng tin; cache key cần phản ánh lock file, runtime và nền tảng. Branch protection/ruleset phải yêu cầu đúng status check. Workflow xanh tự nó không ngăn merge.

## 2. Build một lần, promote cùng digest

Không build lại source riêng cho staging rồi production. Tạo artifact từ commit đã qua kiểm tra, lưu commit SHA và digest bất biến, sau đó promote cùng artifact qua các môi trường. Nếu mỗi môi trường build lại, khác biệt dependency, base image hoặc thời điểm tải package có thể khiến production không còn là thứ đã được kiểm tra.

Artifact nên chứa ứng dụng và dependency cần thiết; cấu hình môi trường, credential và secret được cấp lúc chạy. Không đưa `.env`, token, SSH key, file log hoặc dữ liệu production vào image. Bảo vệ provenance và quyền publish registry theo mức rủi ro của hệ thống; pin Action bên thứ ba theo full commit SHA để tránh tag có thể bị di chuyển. Đây là kiểm soát chuỗi cung ứng, không thay thế việc cập nhật Action có chủ đích.

Trong GitHub Actions, đặt permission tối thiểu như `contents: read`; chỉ cấp quyền ghi cho job thực sự publish/deploy. Dùng protected environment để áp dụng reviewer và giới hạn branch/tag. Ưu tiên credential ngắn hạn qua OIDC khi cloud/provider hỗ trợ; nếu dùng SSH key dài hạn, giới hạn user, host và lệnh deploy, đồng thời có lịch rotate và quy trình thu hồi.

## 3. Serialize deploy và kiểm soát thứ tự

Hai pipeline cùng deploy có thể làm release cũ ghi đè release mới, hoặc migration và chuyển traffic chạy sai thứ tự. Dùng concurrency group theo ứng dụng/môi trường để chỉ có một deploy hoạt động tại một thời điểm. Hủy một workflow đang chờ chỉ an toàn khi pipeline có thể tạo lại deploy từ artifact đã xác định; không hủy giữa một bước migration không thể đảo ngược rồi giả định môi trường vẫn sạch.

Tách quyền và trách nhiệm theo giai đoạn: kiểm tra source ở pull request; publish artifact sau khi merge vào nhánh được bảo vệ; deploy staging tự động; production cần điều kiện phê duyệt phù hợp với mức độ ảnh hưởng. Lưu release ID, commit, artifact digest, người phê duyệt, migration đã chạy và thời điểm chuyển traffic để có thể trả lời “production đang chạy chính xác thứ gì?”.

## 4. Migration là một phần của rollout

Không chạy migration từ entrypoint của mọi replica: scale từ 1 lên nhiều instance có thể khởi chạy nhiều migration đồng thời. Cũng không mặc định `flock` trên một host bảo vệ được nhiều host; lock chỉ có tác dụng trong phạm vi cơ chế chia sẻ và filesystem thực tế. Chạy migration như một bước duy nhất có ownership rõ ràng, quan sát được và có quyền DB phù hợp.

Dùng expand-contract để phiên bản cũ và mới có thể cùng tồn tại:

1. Thêm bảng/cột/index theo cách code cũ vẫn hoạt động; đánh giá lock, thời gian chạy và khả năng DDL online của đúng DB engine/version.
2. Deploy code đọc được schema cũ/mới, ghi theo chiến lược chuyển tiếp và có thể chạy đồng thời với phiên bản trước.
3. Backfill theo batch có checkpoint, giới hạn tải, khả năng tiếp tục và metric tiến độ; tránh transaction khổng lồ gây lock hoặc replication lag.
4. Chuyển toàn bộ caller, xác nhận không còn đọc/ghi cấu trúc cũ, rồi xóa cấu trúc đó trong một release sau.

Rollback code không phục hồi dữ liệu đã bị migration xóa hay biến đổi. Với thay đổi không đảo ngược, kế hoạch phục hồi có thể là forward-fix, khôi phục từ backup theo RPO/RTO hoặc chuyển traffic về phiên bản còn tương thích; phải diễn tập đường đó trước khi cần dùng.

## 5. Readiness, rollout và rollback

Health endpoint cần phân biệt process còn sống với instance đủ điều kiện nhận traffic. Liveness thất bại có thể khiến orchestrator restart; readiness thất bại nên loại instance khỏi traffic. Không để probe phụ thuộc mọi dịch vụ tùy chọn theo cách tạo restart storm khi một dependency chập chờn. Smoke test nên kiểm một đường nghiệp vụ đại diện và xác nhận kết quả, không chỉ nhận HTTP 200.

Sau khi chuyển traffic, theo dõi error rate, latency, saturation, queue age và lỗi theo release ID. Định nghĩa trước ngưỡng dừng rollout và rollback; canary chỉ có ý nghĩa khi traffic được giới hạn, metric có thể phân biệt phiên bản và người trực biết hành động tiếp theo. Queue worker phải được triển khai cùng kế hoạch tương thích payload: producer mới có thể tạo job mà worker cũ chưa hiểu, còn job cũ có thể sống qua nhiều lần release.

SLO, thời gian migration, khả năng chạy song song hai phiên bản và mục tiêu phục hồi quyết định mức tự động hóa cần thiết. Pipeline tốt làm rủi ro nhìn thấy và đường phục hồi kiểm chứng được; nó không biến mọi deploy thành an toàn chỉ vì nút “Deploy” màu xanh.
