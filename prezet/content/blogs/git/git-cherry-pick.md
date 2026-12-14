---
title: "Git cherry-pick: chọn commit mà vẫn quản lý được lịch sử"
excerpt: "Áp dụng commit lên branch khác, hiểu commit identity mới, range semantics và cách tránh tách lịch sử release."
date: 2026-04-18
category: Git
image: /prezet/img/ogimages/blogs-git-git-cherry-pick.webp
tags: [git, workflow, release, cherry-pick]
---

`git cherry-pick <commit>` lấy thay đổi được biểu diễn bởi commit và tạo commit mới trên branch hiện tại với parent hiện tại. Commit mới có hash khác vì parent/metadata khác; nó không chuyển nguyên commit object hoặc tự mang theo mọi dependency của feature branch. Dùng cho backport fix có phạm vi rõ, không phải cách mặc định tích hợp một chuỗi feature dài.

```sh
git switch release/1.x
git cherry-pick -x <fix-commit>
```

`-x` ghi nguồn commit trong message, hữu ích khi áp dụng công khai giữa branch. Trước đó xác nhận commit đã bao gồm dependency/schema/migration cần thiết. Nếu commit phụ thuộc nhiều commit, cherry-pick theo thứ tự dependency hoặc chọn merge/rebase phù hợp để giữ quan hệ lịch sử.

## Range và conflict

`git cherry-pick A..B` chọn các commit reachable từ B nhưng không reachable từ A; đây không nhất thiết là chuỗi tuyến tính trên mọi graph. Kiểm tra danh sách trước bằng `git log --oneline A..B` và chỉ chọn các commit dự định.

Khi conflict, Git giữ trạng thái sequencer để tiếp tục:

```sh
git status
# sửa conflict, stage file đã giải quyết
git cherry-pick --continue
# hoặc hủy toàn bộ thao tác đang dở
git cherry-pick --abort
```

Không dùng `--skip` nếu chưa hiểu commit bị bỏ sẽ làm mất điều kiện nào cho commit sau. Khi backport cùng bugfix lên nhiều release branch, mỗi nhánh có commit identity riêng; sửa tiếp sau đó cần được truyền có chủ đích. Trước khi merge ngược về main, cân nhắc duplicate patch/conflict; `git patch-id` có thể hỗ trợ nhận diện nội dung tương tự nhưng không thay review.

Cherry-pick giúp chọn thay đổi, nhưng cũng tạo lịch sử song song và có thể làm đội ngũ mất dấu một fix đã áp dụng ở đâu. Ghi nhận branch/version đã nhận fix và dùng quy trình release/backport nhất quán.
