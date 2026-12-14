---
title: "Git Workflow: Commit chuẩn và tích hợp thay đổi an toàn"
excerpt: "Chọn commit format, branching, merge/rebase và enforcement theo cách phát hành, hỗ trợ version cũ và khả năng review của đội."
date: 2026-04-18
category: Git
image: /prezet/img/ogimages/blogs-git-git-workflow-best-practices.webp
tags: [git, devops, workflow, best-practices]
---

## Commit message là contract cho người đọc lịch sử

Conventional Commits (`type(scope): subject`) hữu ích khi release tooling/changelog phụ thuộc vào type. Nếu repository không dùng tự động hóa đó, thông điệp vẫn nên nêu thay đổi và ngữ cảnh đủ để hiểu khi đọc `git log`. Đừng để format thay nội dung: `fix: update code` không giúp điều tra.

Chia commit theo một ý có thể review/revert độc lập; tránh gộp format không liên quan với migration phá dữ liệu. Với schema expand-contract, commit có thể thể hiện thứ tự deploy tương thích. Commit nhỏ không đồng nghĩa mỗi file một commit nếu các file chỉ tạo thành một contract.

## Chọn branching theo tốc độ tích hợp và phát hành

Trunk-based không dành riêng cho senior và cũng không có nghĩa mọi người commit trực tiếp vào production branch. Có thể dùng nhánh ngắn, PR nhỏ, CI nhanh và feature flags để tích hợp thường xuyên. GitFlow có thể phù hợp khi phải duy trì nhiều release line; đổi lại thêm branch và merge coordination. Chọn theo release cadence, hỗ trợ version cũ, khả năng deploy độc lập và chất lượng test.

## Merge, rebase và cherry-pick

Rebase làm lịch sử feature tuyến tính bằng cách tạo commit mới; merge thể hiện quan hệ nhánh và có thể fast-forward. Không có một cách luôn tốt hơn. Tránh rewrite branch đã người khác dựa vào nếu chưa phối hợp; `--force-with-lease` giảm nguy cơ ghi đè commit mới mà local chưa fetch nhưng vẫn là thao tác rewrite cần kiểm tra.

Cherry-pick hữu ích khi cần đưa một fix độc lập sang release branch, nhưng tạo commit mới và hai nhánh có thể cùng chứa nội dung với ancestry khác. Ghi lại commit gốc/PR để tránh cherry-pick lặp hoặc quên chuyển fix.

## Hook không thay CI

Pre-commit hook cải thiện feedback local nhưng người dùng có thể bỏ qua hook và environment khác nhau. Required status checks/branch protection mới là enforcement phía repository. CI chạy lint/test; integration/deployment test kiểm contract thật. Không mô tả hook là “ép buộc” chất lượng.

Trước rebase/reset/cherry-pick, kiểm `git status`, branch/ref và diff; với thay đổi chưa commit, stash/commit checkpoint hoặc tạo backup ref. Khi lộ credential, revoke/rotate ngay rồi mới xử lý lịch sử: xóa secret khỏi commit không thu hồi secret đã bị lộ.
