---
title: "Refactoring – Cải thiện cấu trúc mà giữ contract có chủ đích"
excerpt: "Lộ trình thực hành refactoring PHP/Laravel: nhận diện smell, giữ contract, thay đổi an toàn và xử lý ownership, conditionals, coupling, data types cùng API lifecycle."
category: Refactoring
date: 2026-03-08
order: 1
image: /prezet/img/ogimages/series-refactoring-index.webp
---

# Refactoring: giảm chi phí thay đổi, không chạy theo “code đẹp”

Refactoring thay đổi cấu trúc nội bộ để code dễ hiểu/test/điều chỉnh hơn, đồng thời giữ behavior quan sát được mà sản phẩm đang cam kết. Trong hệ thống legacy, behavior có thể chưa được tài liệu hóa và đôi khi bao gồm cả chi tiết vô tình phụ thuộc: thứ tự, rounding, exception, query, event, retry và dữ liệu đã lưu.

Vì vậy, câu hỏi đầu tiên không phải “class này có bao nhiêu dòng?”, mà là: **thay đổi cụ thể nào đang khó hoặc nguy hiểm, contract nào cần giữ, và bằng chứng nào sẽ phát hiện regression?** Refactor không đồng nghĩa viết lại, cũng không làm an toàn tuyệt đối chỉ vì test đang pass.

## Lộ trình

1. [Code Smells – nhận diện bằng evidence](basic-concept): smell là tín hiệu xem xét, không phải lỗi cần sửa máy móc.
2. [Quy trình refactor an toàn](safe-refactoring-workflow): characterization tests, thay đổi nhỏ, schema rollout và failure boundaries.
3. [Long Method](long-method): nhận diện qua decision/state/side effects, không đếm dòng cứng.
4. [Refactor Long Method](refactor-long-method): Extract Method, Parameter Object, conditional decomposition và khi nào không extract.
5. [Large Class](large-class): đánh giá cohesion, nhóm state và change history.
6. [Refactor Large Class](refactor-large-class): Extract Class, subtype contract, interface và tách UI/domain.
7. [Refactor Duplicate Code](refactor-duplicate-code): phân biệt shared knowledge với similarity tình cờ.
8. [Refactor Primitive Obsession](refactor-primitive-obsession): dùng Value Object/type khi có invariant và contract thực.
9. [Conditional Complexity](refactor-conditional-complexity): bảo toàn thứ tự nhánh, default và policy khi đơn giản hóa decision tree.
10. [Feature Envy](refactor-feature-envy): đặt behavior cạnh owner của invariant, đồng thời kiểm tra query/transaction boundary.
11. [Data Clumps](refactor-data-clumps): phân biệt Parameter Object, DTO và Value Object bằng invariant/lifecycle.
12. [Dead Code và Speculative Generality](refactor-dead-code): xác nhận consumer và gỡ abstraction/flag theo compatibility window.
13. [Divergent Change và Shotgun Surgery](refactor-change-coupling): phân biệt nhiều lý do đổi với một policy bị rải qua nhiều module.
14. [Message Chains và Middle Man](refactor-message-chains): giảm knowledge leakage, đồng thời giữ rõ query, command và forwarding responsibility.

## Phân biệt bài nhận diện và bài kỹ thuật

`Long Method` và `Large Class` tập trung chẩn đoán smell; các bài `Refactor ...` đi vào lựa chọn kỹ thuật và hệ quả của từng bước. Workflow là nền cho mọi refactor: tạo baseline, tách structural change khỏi behavior change và bảo vệ database/external side effects. Các bài bổ sung mở rộng coverage từ smell cục bộ sang ownership, change coupling, query/navigation boundary và vòng đời code/API.

## Một refactor có thể kiểm chứng

Trước khi sửa, xác định consumer, invariant, side effect, data version và failure mode. Tạo tests/fixtures phù hợp, thay đổi từng bước, kiểm tra diff và quan sát rollout. Unit tests bảo vệ logic thuần; integration tests cần thiết cho SQL, queue, filesystem và provider; migration compatibility/rollback phải được xem xét riêng.

Không phải smell nào cũng đáng refactor ngay. Ưu tiên code thường thay đổi, đã gây defect/review delay, hoặc có blast radius cao. Duplicated code có thể là hai policy khác nhau; class dài có thể vẫn cohesive; wrapper mới có thể chỉ thêm indirection. Chọn kỹ thuật theo evidence và chi phí sở hữu tổng thể.
