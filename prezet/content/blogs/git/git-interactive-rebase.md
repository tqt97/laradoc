---
title: "Git Interactive Rebase: chỉnh commit history trước khi chia sẻ"
excerpt: "Dùng todo list để fixup, reorder, edit hoặc tách commit; xử lý conflict an toàn và hiểu giới hạn khi rewrite branch."
date: 2026-04-18
category: Git
image: /prezet/img/ogimages/blogs-git-git-interactive-rebase.webp
tags: [git, rebase, workflow, history]
---

Interactive rebase phát lại commit trên base mới và cho phép chỉnh todo list. Nó tạo commit identity mới cho commit được replay; không sửa object tại chỗ. Dùng để chuẩn bị branch cá nhân cho review, không phải để che lỗi trên shared branch mà không phối hợp.

```sh
git status
git branch backup/topic-before-rebase
git rebase -i origin/main
```

Trong todo list, `pick` giữ commit, `reword` sửa message, `squash` gộp và sửa message, `fixup` gộp bỏ message, `edit` dừng để amend hoặc split, `drop` bỏ commit. Thứ tự dòng xác định thứ tự replay. Với `--autosquash`, commit có message `fixup!`/`squash!` có thể được sắp gần target khi todo được tạo.

## Conflict và recovery

```sh
git status                 # xem commit đang replay và file conflict
# giải quyết file, stage các path đã kiểm tra
git add <paths>
git rebase --continue
# hủy toàn bộ lần rebase đang dở
git rebase --abort
```

Không dùng `git add .` theo thói quen nếu còn file không liên quan. Sau rebase, kiểm `git log --graph`, diff với base và chạy review/test phù hợp; test pass không chứng minh commit sequence giữ đầy đủ intent. Backup branch/ref giúp phục hồi dễ hơn reflog khi chưa chắc todo.

## Shared branch và tách commit

Rebase commit đã public làm thay ancestry và buộc collaborator xử lý divergence; tránh nếu người khác đã dựa vào đó, hoặc phối hợp một migration rõ. Nếu phải cập nhật remote cá nhân, fetch trước và dùng `--force-with-lease` để từ chối ghi đè ref remote đã tiến ngoài kỳ vọng; lệnh này không biến rewrite shared history thành an toàn tuyệt đối.

Để tách commit: `edit`, reset mềm commit đang dừng để đưa thay đổi về index/worktree, stage theo hunk bằng `git add -p`, tạo commit nhỏ, rồi `git rebase --continue`. Kiểm tra cả file rename/binary/generated và thay đổi phụ thuộc giữa commit. Giữ commit atomic theo thay đổi có thể review/revert, không ép mỗi commit chỉ sửa một file.
