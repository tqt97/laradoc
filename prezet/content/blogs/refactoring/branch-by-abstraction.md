---
title: "Branch by Abstraction: thay implementation qua các bước tương thích"
excerpt: "Di chuyển từ implementation cũ sang mới khi hệ thống vẫn hoạt động; thiết kế seam, rollout, data compatibility và tiêu chí xóa nhánh cũ."
date: 2026-04-18
category: Refactoring
image: /prezet/img/ogimages/blogs-refactoring-branch-by-abstraction.webp
tags: [architecture, refactoring, legacy-code, migration]
---

Branch by Abstraction tạo một seam ổn định giữa caller và implementation hiện tại, rồi chuyển caller qua seam trước khi thay implementation. Khác feature branch dài sống, các bước nhỏ đều được merge vào mainline và hệ thống có thể tiếp tục phát triển. Kỹ thuật giảm rủi ro tích hợp, nhưng không tự bảo đảm zero downtime hay rollback an toàn.

## Các bước migration

1. **Characterize contract hiện tại:** ghi input/output, lỗi, side effect, latency và edge cases đang được caller dựa vào.
2. **Tạo abstraction hẹp:** đặt interface tại ranh giới use case, không copy toàn bộ API của legacy module.
3. **Bọc implementation cũ:** adapter mới gọi legacy và giữ behavior; chuyển từng caller qua abstraction, có test cho từng nhóm.
4. **Thêm implementation mới:** kiểm contract và side-by-side/shadow result nếu thao tác an toàn, không phát side effect kép.
5. **Chuyển traffic có kiểm soát:** theo cohort/feature flag hoặc config, đo mismatch/error/latency và có owner rollback.
6. **Xóa legacy:** chỉ sau khi không còn caller, dữ liệu đã tương thích và thời hạn rollback đã qua.

## Rủi ro dữ liệu và compatibility

Nếu implementation mới đổi schema, dùng expand-contract: thêm schema đọc được bởi cả hai version, deploy code tương thích, backfill idempotent, chuyển read/write, rồi mới xóa cột cũ sau khi kiểm mọi consumer. Trong rolling deployment, old/new binary có thể chạy đồng thời; rollback chỉ khả thi nếu schema và event/payload vẫn tương thích.

Không chạy cả hai payment gateway hoặc gửi cùng notification “để so sánh” nếu không có idempotency/sandbox. Shadow traffic chỉ phù hợp với read/pure operation hoặc có side effect được cô lập. Feature flag tạo nhánh vận hành và phải có expiration/cleanup plan.

## Quyết định kết thúc migration

Định nghĩa trước metric dừng: mismatch, error rate, p95/p99, queue backlog hoặc invariant nghiệp vụ. Rollback là chuyển routing/config về implementation cũ, không khôi phục dữ liệu đã ghi nếu format mới không tương thích. Khi không có test, characterization test quanh public boundary trước; thêm test cho desired behavior riêng nếu phát hiện bug cũ.

Branch by Abstraction đáng dùng khi migration phải diễn ra qua nhiều deploy hoặc nhiều caller. Với module nhỏ có thể thay cùng một lần deploy và rollback đơn giản, abstraction tạm thời có thể làm tăng code hơn giá trị. Đánh giá số caller, thời gian coexistence và chi phí xóa seam trước khi bắt đầu.
