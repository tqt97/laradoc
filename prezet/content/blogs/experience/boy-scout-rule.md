---
title: "Boy Scout Rule: cải thiện code trong phạm vi thay đổi"
excerpt: "Refactor nhỏ chỉ có lợi khi giảm rủi ro của thay đổi kế tiếp; dùng safety net và giới hạn blast radius."
date: 2026-04-18
category: Kinh nghiệm
image: /prezet/img/ogimages/blogs-experience-boy-scout-rule.webp
tags: [experience, technical-debt, refactoring, delivery]
---

Boy Scout Rule là heuristic: khi đã chạm vào code, có thể để nó dễ hiểu hơn một chút. Đây không phải yêu cầu refactor mọi file, không có quota 5–10 phút cho mọi change và không biện minh cho việc mở rộng scope. Mục tiêu là giảm ma sát ngay quanh nơi đang sửa, với rủi ro có thể kiểm soát.

## Chọn thay đổi có liên quan

Ví dụ phù hợp: đặt tên biến đang gây nhầm trong nhánh được sửa, bỏ duplication trực tiếp dẫn tới bug, hoặc tách pure calculation giúp kiểm tra invariant. Tránh format/rewrite cả module, đổi API không liên quan hoặc dọn toàn bộ nợ kỹ thuật trong cùng PR; diff lớn làm review khó và rollback nguy hiểm.

Trước khi refactor, xác định behavior cần giữ: input/output, side effects, ordering, error behavior, transaction boundary và compatibility của caller. Nếu test hiện có không khóa behavior quan trọng, bổ sung characterization coverage trước hoặc thực hiện các bước nhỏ có thể quan sát. Không thay đổi semantics cùng lúc với cấu trúc nếu không cần.

## Quyết định theo rủi ro và giá trị

Ưu tiên khi code nằm trên đường thay đổi thường xuyên, gây lỗi lặp lại hoặc làm reviewer không thể xác minh behavior. Ghi nhận riêng debt lớn nếu sửa tại chỗ cần migration/coordination vượt scope. Khi rủi ro production cao, chọn containment nhỏ, thêm telemetry hoặc lập migration có rollout/rollback thay vì “làm sạch” ngay.

Đo hiệu quả bằng việc giảm lỗi lặp, thời gian thay đổi hoặc độ phức tạp review; không hứa tốc độ dev sẽ tăng theo cấp số nhân và không mặc định dành một tỷ lệ sprint cố định. Nợ kỹ thuật có nhiều dạng: shortcut có chủ đích, thiếu kiến thức, thiết kế lệch hoặc code khó bảo trì; mỗi loại cần cách trả nợ khác nhau. Đưa tác động người dùng/lead time cụ thể vào ưu tiên để nhóm và product cùng quyết định.
