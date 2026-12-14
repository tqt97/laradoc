---
title: "Git Internals: Hệ thống lưu trữ DAG và Snapshot"
excerpt: "Giải mã bản chất của Git: Tại sao nó là một đồ thị có hướng không chu trình (DAG). Hiểu sâu để không bao giờ sợ mất code."
date: 2026-04-18
category: Git
image: /prezet/img/ogimages/blogs-git-git-internals-dag.webp
tags: [git, architecture, internals, data-structures]
---

## Object model: snapshot logic, delta vật lý

Ở tầng object model, commit trỏ tới tree đại diện trạng thái cây thư mục tại thời điểm đó; tree chứa mode, tên và object ID của blob/tree con. Blob lưu nội dung file, không giữ tên file. Commit còn chứa parent(s), author/committer metadata và message. Merge commit có nhiều parent. Object ID được tính từ type/content, nên thay nội dung tạo object khác.

Không diễn giải “Git không lưu diff” thành “Git luôn lưu full copy vật lý cho mọi commit”. Packfile có thể delta-compress object để giảm disk; diff là cách so sánh hai tree, còn snapshot là mô hình nội dung mà object graph biểu diễn.

## Refs, HEAD và DAG

Branch là ref có thể di chuyển trỏ tới commit; nó không nhất thiết luôn là một file text riêng vì refs có thể được lưu packed hoặc qua backend khác. `HEAD` thường trỏ tới branch đang checkout; detached HEAD trỏ trực tiếp tới commit. Tạo branch chủ yếu tạo/cập nhật ref nên rẻ, nhưng checkout vẫn có thể cần cập nhật nhiều file trong working tree.

Commit objects được định danh bằng nội dung và không sửa tại chỗ theo mô hình bình thường; rebase/amend tạo commit mới rồi di chuyển ref. Commit cũ có thể còn trong object database một thời gian và được phục hồi qua reflog trước khi garbage collection xóa object unreachable.

## Đọc thao tác lịch sử bằng graph

- `merge` tạo kết nối parent giữa hai lịch sử; có thể fast-forward nếu nhánh đích chưa phân kỳ.
- `rebase` phát lại commit trên base mới và tạo object commit mới; không rebase lịch sử đã chia sẻ nếu chưa phối hợp.
- `reset` di chuyển current branch ref và có thể cập nhật index/working tree tùy mode; `--hard` bỏ thay đổi tracked trong working tree/index.
- `switch --detach <commit>` đổi sang detached HEAD, không tạo branch tự động. Tạo ref nếu cần giữ commit mới.

Thực hành trên repository mẫu: dùng `git cat-file -p <commit>` để xem object, `git ls-tree <tree>` để lần tree, `git log --graph --decorate --oneline --all` để quan sát DAG và `git reflog` để tìm ref vừa di chuyển. Luôn kiểm `git status` trước `reset --hard`; untracked files không được bảo toàn theo ý muốn nếu bị dọn thủ công.
