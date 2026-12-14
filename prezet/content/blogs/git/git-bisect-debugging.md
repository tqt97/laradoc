---
title: "Git bisect: tìm commit gây regression bằng phép thử có oracle"
excerpt: "Thu hẹp lịch sử bằng binary search nhưng kiểm soát merge, build lỗi, flaky test và mã thoát của script tự động."
date: 2026-04-18
category: Git
image: /prezet/img/ogimages/blogs-git-git-bisect-debugging.webp
tags: [git, debugging, regression, workflow]
---

`git bisect` tìm ranh giới giữa revision tốt và xấu bằng binary search trên lịch sử commit. Với N commit tuyến tính, cần xấp xỉ `log2(N)` lần phân loại, nhưng chỉ khi mỗi lần kiểm tra có oracle đáng tin cậy: cùng điều kiện, deterministic và phân biệt rõ good/bad.

```sh
git bisect start
git bisect bad HEAD
git bisect good <known-good-commit>
```

Ở mỗi revision được checkout, chạy phép tái hiện. Dùng `git bisect good` nếu lỗi chưa tồn tại, `git bisect bad` nếu đã tồn tại, hoặc `git bisect skip` nếu revision không thể phân loại. Kết thúc bằng `git bisect reset` để quay về branch/ref ban đầu. Bisect di chuyển HEAD trong repository hiện tại; lưu/shelve thay đổi chưa commit trước khi bắt đầu.

## Tự động hóa mà không phân loại sai

```sh
git bisect run sh -c 'php artisan test --filter=RegressionTest'
```

Script phải trả mã 0 cho good, 1–127 (ngoại trừ 125) cho bad; mã 125 báo revision không kiểm tra được. Đảm bảo dependency/build setup không khiến một commit cũ bị đánh dấu bad chỉ vì môi trường hiện tại không tương thích. Script có side effect cần được cô lập.

```sh
git bisect run ./scripts/reproduce-regression.sh
git bisect log > /tmp/bisect-session.log
```

Các giới hạn quan trọng: flaky test làm hỏng giả định oracle; merge commit có thể làm lịch sử không tuyến tính; regression do tương tác nhiều commit không nhất thiết có một commit đơn lẻ; commit đầu/cuối chưa build được có thể cần skip. Với branch graph phức tạp, cân nhắc `git bisect start --first-parent` nếu câu hỏi là commit merge nào đưa regression vào nhánh chính. Sau khi tìm được commit, đọc diff và xác nhận bằng cách chạy lại phép tái hiện trên parent và commit đó; bisect chỉ định vị theo oracle đã cung cấp, không chứng minh nguyên nhân.
