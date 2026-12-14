---
title: "Refactor Divergent Change và Shotgun Surgery – Giảm coupling theo trục thay đổi"
excerpt: "Dùng change history để phân biệt một module có nhiều lý do đổi với một thay đổi phải chạm nhiều module; chọn boundary theo cohesion, ownership và compatibility."
category: Refactoring
date: 2026-12-14
order: 14
image: /prezet/img/ogimages/series-refactoring-refactor-change-coupling.webp
---

Divergent Change và Shotgun Surgery mô tả hai chiều khác nhau của change coupling. **Divergent Change**: một module liên tục đổi vì nhiều loại yêu cầu không liên quan. **Shotgun Surgery**: một yêu cầu nghiệp vụ buộc sửa nhiều module/files. Một hệ thống có thể gặp cả hai, nhưng cách xử lý không giống nhau.

Không chẩn đoán chỉ bằng số file trong một PR. Thay đổi cross-cutting có thể đúng nếu contract thực sự nằm ở nhiều boundary; ngược lại, gom mọi thứ vào một class để giảm số file có thể tạo God Object.

## 1. Dùng change history làm bằng chứng

Chọn nhóm yêu cầu thực tế trong một khoảng thời gian và lập bản đồ: requirement → module/file → owner → loại policy. Tìm các vùng:

- Một module nhận PR cho nhiều actor/policy độc lập: ứng viên Divergent Change.
- Một rule nghiệp vụ có nhiều implementation/copy khiến PR sửa cùng logic ở nhiều nơi: ứng viên Shotgun Surgery.
- Nhiều file thay đổi cùng nhau chỉ vì schema/API contract chung: có thể là coupling hợp lệ, cần đánh giá ownership/versioning.

Git co-change/coupling metric chỉ cho thấy tương quan, không chứng minh nguyên nhân. Framework convention, generated files, formatting hoặc migrations có thể làm nhiều file đổi cùng nhau dù runtime coupling thấp. Kết hợp PR context, defect/review history và dependency graph.

## 2. Refactor Divergent Change bằng Extract Class theo policy owner

Giả sử `InvoiceService` thay đổi thường xuyên cho PDF rendering, tax rules, payment reminder và persistence. Không nhất thiết tách thành bốn class chỉ vì có bốn method; xác định ai thay đổi từng policy, state nào dùng chung và boundary nào có contract độc lập.

1. Chọn một change scenario cụ thể.
2. Tách policy/state có owner riêng qua API nhỏ.
3. Chuyển một caller, giữ behavior và quan sát dependency direction.
4. Di chuyển phần tiếp theo khi change history chứng minh boundary.

Nếu các phần cùng thay đổi vì một invariant duy nhất và chia sẻ transaction/state, tách file có thể chỉ làm indirection tăng. SRP là hướng dẫn phân nhóm theo actor/reason-to-change; không có nghĩa mỗi method phải ở class riêng.

## 3. Refactor Shotgun Surgery theo single source of policy

Nếu cùng eligibility rule nằm trong HTTP controller, queue job và CLI, trước tiên xác nhận chúng phải có cùng semantics. Tạo policy/domain operation có contract rõ rồi cho các adapter gọi cùng implementation. Giữ authorization/input validation ở boundary nếu semantics transport khác nhau; không ép UI/API error mapping vào domain policy.

Nếu thay đổi chạm nhiều nơi do field schema hoặc event contract, abstraction code không luôn giải quyết gốc rễ. Cần versioned schema, mapper, expand-contract migration hoặc consumer compatibility. Thay schema và đổi business rule cùng PR mà không có baseline sẽ khó truy regression.

## 4. Modularization phải theo dependency và ownership

Một boundary tốt làm dependency rõ, giảm lý do thay đổi chéo và cho phép thay đổi/deploy có kiểm soát. Xác định module owner, public API, direction của dependency, data ownership và transaction. Trong modular monolith, có thể bắt đầu bằng namespace/module và contract nội bộ; không cần microservice để giải quyết co-change.

Tránh shared `Common`/`Utils` module chứa nhiều policy không liên quan. Shared code tạo release coordination và consumer coupling; duplication nhỏ có thể rẻ hơn abstraction sai nếu owners/semantics khác nhau.

## 5. Kiểm chứng lợi ích và migration

Trước refactor ghi baseline như số caller cần sửa cho change scenario, số implementation của policy, PR lead time/review churn hoặc defect recurrence. Sau khi tách, theo dõi cùng chỉ số; số class/file giảm hay tăng không chứng minh thành công.

Contract tests bảo vệ semantics giữa module; integration tests xác nhận transaction/schema/event behavior. Với queued jobs, event consumers hoặc public package, giữ compatibility window; rollout code theo thứ tự producer/consumer phù hợp. Refactor cấu trúc có thể an toàn mà vẫn không làm API/data migration tự động an toàn.

## Checklist

1. Đây là nhiều reason-to-change trong một module hay một reason-to-change rải nhiều module?
2. Co-change do domain dependency hay do generated/format/schema side effect?
3. Policy có một source of truth thật sự không, hay consumer cần semantics khác?
4. Ai sở hữu data, invariant và public contract sau khi tách?
5. Boundary mới giảm thay đổi đồng bộ hay chỉ đổi số lượng file?
6. Có thể deploy old/new caller song song không?

Divergent Change gợi ý cohesive responsibility yếu; Shotgun Surgery gợi ý knowledge/dependency bị phân tán. Dùng lịch sử thay đổi để tìm friction, rồi refactor quanh ownership và contract thay vì tối ưu một con số co-change.
