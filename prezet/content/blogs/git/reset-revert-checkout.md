---
title: "Git reset, revert và restore: ref, index, worktree khác nhau ra sao"
excerpt: "Chọn thao tác theo vùng muốn đổi và trạng thái commit đã chia sẻ; hiểu destructive reset, inverse commit và detached HEAD."
date: 2026-04-18
category: Git
image: /prezet/img/ogimages/blogs-git-reset-revert-checkout.webp
tags: [git, troubleshooting, workflow, recovery]
---

Git có ba vùng cần phân biệt: branch/ref trỏ commit, index là snapshot chuẩn bị commit, worktree là file đang sửa. `reset` di chuyển current branch/ref và có thể cập nhật index/worktree theo mode; `revert` tạo commit mới đảo thay đổi; `restore` khôi phục path trong index/worktree. `checkout` là lệnh đa nghĩa cũ, hiện thường thay bằng `switch` cho branch và `restore` cho file.

## Chọn thao tác theo mục tiêu

| Mục tiêu | Lệnh | Tác động |
| --- | --- | --- |
| Bỏ stage, giữ file sửa | `git restore --staged <path>` | Index nhận lại từ HEAD, worktree giữ thay đổi |
| Bỏ sửa worktree ở path | `git restore <path>` | Mất thay đổi chưa commit ở path; kiểm status/diff trước |
| Bỏ commit local nhưng giữ changes staged | `git reset --soft HEAD~1` | Ref lùi, index/worktree giữ nội dung |
| Bỏ commit local, giữ changes unstaged | `git reset --mixed HEAD~1` | Ref lùi, index reset, worktree giữ nội dung |
| Bỏ commit và thay đổi local | `git reset --hard HEAD~1` | Ref, index, worktree lùi; thay đổi có thể mất |
| Đảo commit đã chia sẻ | `git revert <commit>` | Tạo commit mới đảo patch, lịch sử được giữ |

`reset` mặc định là `--mixed`. Reset branch không nhất thiết xóa object ngay; commit có thể tìm qua reflog trong thời gian còn retention, nhưng không xem đó là backup. `reset --hard` có thể ghi đè tracked changes; file untracked cần xử lý riêng.

## Revert và merge commit

Revert phù hợp branch shared vì không bắt collaborator rewrite ancestry, nhưng patch nghịch có thể conflict hoặc không hoàn tác side effect/data migration. Revert merge commit cần chọn mainline parent (`-m`) và phải hiểu nhánh nào được giữ; revert merge không đơn giản “xóa merge” và có thể ảnh hưởng merge tiếp theo.

Trước thao tác destructive, chạy `git status`, `git diff`, tạo commit/stash/backup ref nếu còn thay đổi cần giữ. Nếu lỡ reset, ngừng thao tác ghi tiếp, xem `git reflog` để tìm ref cũ, rồi tạo branch cứu hộ; không chạy thêm `reset --hard` theo hash khi chưa kiểm target. Sau revert/reset, kiểm diff, tests và dữ liệu ngoài Git riêng vì Git không rollback database/deployment.
