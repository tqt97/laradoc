---
title: "Code Review & Engineering Practices: Quy trình Kỹ thuật Chuẩn"
description: "Hệ thống câu hỏi về Git workflow, quy trình Review, tiêu chuẩn Commit và các thói quen tốt của một kỹ sư phần mềm."
date: 2026-04-18
tags: [code-review, git, workflow, engineering, practices]
image: /prezet/img/ogimages/knowledge-code-review-engineering-practices.webp
---

## Người mới bắt đầu (Beginner)

<details>
  <summary>Q1: Git là gì? Tại sao cần dùng Git?</summary>

  **Trả lời:**
  Hệ thống quản lý phiên bản phân tán. Giúp lưu lại lịch sử thay đổi code, làm việc nhóm không bị ghi đè dữ liệu của nhau và dễ dàng quay lại các bản cũ khi có lỗi.
</details>

<details>
  <summary>Q2: Pull Request (PR) hoặc Merge Request (MR) là gì?</summary>

  **Trả lời:**
  Lời yêu cầu merge code từ nhánh của bạn vào nhánh chung. Đây là nơi diễn ra các thảo luận và review code trước khi thay đổi chính thức được chấp nhận.
</details>

<details>
  <summary>Q3: Tại sao tin nhắn commit (Commit Message) lại quan trọng?</summary>

  **Trả lời:**
  Giúp đồng nghiệp (và chính bạn sau này) hiểu nhanh thay đổi này làm gì mà không cần đọc từng dòng code. Một commit message tốt giúp việc debug và tạo changelog dễ dàng hơn.
</details>

<details>
  <summary>Q4: Quy trình Git cơ bản: clone, add, commit, push, pull.</summary>

  **Trả lời:**

- `clone`: Tải code về máy.
- `add`: Chọn các thay đổi chuẩn bị lưu.
- `commit`: Lưu các thay đổi kèm mô tả.
- `push`: Đẩy code lên server.
- `pull`: Tải các thay đổi mới nhất từ server về.

</details>

## Trung cấp (Intermediate)

<details>
  <summary>Q1: Giải thích mô hình "GitFlow".</summary>

  **Trả lời:**
  GitFlow dùng nhánh dài hạn như `main`/`master` và `develop`, cùng feature/release/hotfix branches. Nó có thể hợp với release theo phiên bản và nhiều release line, nhưng tăng merge/coordination cost. Trunk-based với branch ngắn và integration thường xuyên hợp continuous delivery khi CI, feature flags và rollout đủ trưởng thành. Chọn theo release topology, không coi một model là chuẩn cho mọi team.
</details>

<details>
  <summary>Q2: Bạn nên kiểm tra những gì khi Review code của đồng nghiệp?</summary>

  **Trả lời:**

  Review theo thứ tự risk: requirement/invariants, data loss/security/authorization, failure/retry/concurrency, compatibility/migration, observability/performance, maintainability. Xem diff trong ngữ cảnh caller/schema/deployment; kiểm tra test có oracle đúng behavior và edge cases không, thay vì chỉ hỏi có unit test hay không. Phân biệt blocker với preference; formatter/linter nên tự động hóa để reviewer tập trung semantics.

</details>

<details>
  <summary>Q3: Phân biệt `git merge` và `git rebase`.</summary>

  **Trả lời:**

- `merge`: Kết hợp histories; có thể tạo merge commit hoặc fast-forward tùy graph/config, giữ ancestry của nhánh.
- `rebase`: Replay commit lên base mới và tạo commit IDs mới. Hữu ích để cập nhật branch riêng; tránh rewrite branch đã chia sẻ nếu team chưa đồng thuận vì làm thay đổi ancestry mà người khác đang dựa vào.

</details>

<details>
  <summary>Q4: Tiêu chuẩn "Conventional Commits" là gì?</summary>

  **Trả lời:**
  Quy tắc đặt tên commit: `<type>(scope): <description>`. Ví dụ: `feat(auth): add google login`, `fix(api): handle null response`.
</details>

<details>
  <summary>Q5: "Trunk-based Development" khác gì GitFlow?</summary>

  **Trả lời:**
  Mọi người cùng làm việc trên 1 nhánh chính (`main`/`trunk`). Commit nhỏ, thường xuyên merge và dùng Feature Flags để ẩn tính năng chưa xong. Giúp CI/CD nhanh hơn GitFlow.
</details>

## Nâng cao (Advanced)

<details>
  <summary>Q1: Cách xử lý xung đột (Merge Conflicts) phức tạp trong team lớn.</summary>

  **Xử lý:** 1. Luôn pull code mới nhất trước khi làm. 2. Chia nhỏ PR để giảm phạm vi xung đột. 3. Sử dụng các công cụ so sánh (Diff tools). 4. Liên lạc trực tiếp với người viết đoạn code gây xung đột để hiểu ý đồ trước khi sửa.
</details>

<details>
  <summary>Q2: Làm thế nào để duy trì văn hóa Review tích cực?</summary>

  **Trả lời:**
  Dùng cấu trúc: "Tôi thấy... vì vậy tôi đề nghị..." thay vì "Bạn làm sai rồi". Khen ngợi những đoạn code hay. Review nhanh (trong vòng 24h) để không làm nghẽn tiến độ.
</details>

<details>
  <summary>Q3: Giải thích về "Pre-commit Hooks".</summary>

  **Trả lời:**
  Hook chạy ở client-side trước một số Git operation, hữu ích cho feedback nhanh nhưng có thể bị bỏ qua/không chạy ở mọi môi trường. Không dùng local hook làm security/CI enforcement duy nhất; chạy authoritative checks trong CI. Giữ hook nhanh để không tạo friction.
</details>

<details>
  <summary>Q4: Chiến lược "Automated Code Review" dùng công cụ nào?</summary>

  **Trả lời:**
  Static analysis/lint/security scanners phát hiện một số lớp lỗi theo rule/config, không chứng minh logic đúng và không thay threat modeling/review. Chọn rule set, baseline/triage false positive, dependency scanning và secret scanning; bảo vệ CI credentials và pin action/dependency theo policy.
</details>

## Kiến trúc sư (Architect)

<details>
  <summary>Q1: Thiết kế CI/CD để giảm xác suất lỗi lọt production và giới hạn blast radius.</summary>

  **Trả lời:**
  Không thể bảo đảm 0% logic defect bằng pipeline. Kết hợp lint/static analysis, unit/integration/contract tests theo risk, migration compatibility checks, artifact provenance, smoke test, gradual rollout và alert/rollback criteria. Canary size dựa traffic và khả năng phát hiện; theo dõi error/latency/business invariants, giữ rollback/forward-fix plan và diễn tập restore. CI giảm risk nhưng production observability/incident response vẫn cần.
</details>

<details>
  <summary>Q2: Tầm nhìn: "Code Review as a Knowledge Sharing Tool".</summary>

  **Trả lời:**
  Review không chỉ là bắt lỗi, mà là cách Senior dạy Junior và ngược lại. Architect cần đảm bảo Review là quá trình học hỏi lẫn nhau, giúp nâng tầm trình độ chung của cả team.
</details>

## Tình huống thực tế (Practical Scenarios)

<details>
  <summary>S1: PR của bạn có 50 file thay đổi và bị đồng nghiệp từ chối review vì quá lớn. Bạn làm gì?</summary>

  **Xử lý:** Tách theo dependency order và behavior có thể review/deploy độc lập; mỗi PR giữ buildable. Có thể tạo preparatory refactor/schema expand trước, rồi behavior change, sau đó cleanup. Không chia máy móc nếu các phần không deploy an toàn riêng; thêm overview hoặc reviewer walkthrough nếu cần.
</details>

<details>
  <summary>S2: Có tranh cãi nảy lửa về cách đặt tên biến trong PR. Bạn xử lý thế nào?</summary>

  **Xử lý:** 1. Tham chiếu tới Coding Standard của team. 2. Nếu không có, hãy chọn cách đơn giản nhất và kết thúc tranh cãi nhanh để làm việc khác. 3. Đưa vấn đề vào buổi họp team để thống nhất tiêu chuẩn chung sau này.
</details>

## Nên biết

- Các lệnh Git nâng cao: cherry-pick, stash, revert, reset.
- Cách viết một PR Description đầy đủ (Yêu cầu là gì? Đã làm gì? Ảnh minh chứng).

## Lưu ý

- Review hời hợt chỉ để merge nhanh.
- Commit những file không cần thiết (`vendor/`, `.env`, `node_modules/`).
- Để PR quá lâu không merge dẫn đến xung đột chồng chất.
