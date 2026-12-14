---
title: "JavaScript Memory Leaks: Tìm và diệt"
excerpt: "Các nguyên nhân gây leak bộ nhớ phổ biến (Global variables, Closure, Event Listeners) và công cụ debug trên trình duyệt."
date: 2026-04-18
category: JavaScript
image: /prezet/img/ogimages/blogs-javascript-js-memory-leaks.webp
tags: [javascript, memory-management, debugging, performance]
---

## Leak là retained object không còn giá trị sử dụng

Heap tăng sau một thao tác không tự chứng minh leak. Browser có thể giữ memory đã cấp để tái sử dụng; cần tìm object còn reachable qua một root nhưng lẽ ra đã hết lifecycle. Các root thường gặp là listener trên `window`/`document`, timer, subscription, cache không bounded, detached DOM được giữ bởi closure hoặc collection toàn cục.

Closure không tự động gây leak. Chỉ những object được closure giữ lại và còn reachable qua callback sống lâu mới bị giữ. Tương tự, global state có thể là ownership có chủ đích; vấn đề là lifetime/size không được giới hạn.

## Cleanup gắn với ownership

Ghép cleanup với nơi tạo side effect. `AbortController` gom nhiều listener/request vào một lifecycle:

```javascript
function mountSearch(input, onSearch) {
  const controller = new AbortController();
  const { signal } = controller;

  input.addEventListener('input', onSearch, { signal });
  window.addEventListener('resize', onSearch, { signal });

  return () => controller.abort();
}
```

Trong React, effect trả cleanup cho timer/listener/subscription; request có thể abort khi query đổi hoặc component rời màn hình. Cleanup ngăn giữ resource và ngăn kết quả cũ cập nhật state mới, nhưng không thay thế logic xử lý lỗi `AbortError`.

## Tái hiện và xác định retaining path

1. Thực hiện cùng một user flow nhiều lần, sau đó chờ tác vụ hoàn tất.
2. Chụp heap snapshot sau GC và so với baseline; xem số lượng instance, retained size và retaining path.
3. Tìm root đang giữ instance (listener, closure, cache, detached node), rồi kiểm tra lifecycle có cleanup hay eviction không.
4. Lặp lại cùng flow sau thay đổi và xác nhận số instance/retained size ổn định, không chỉ nhìn tổng RAM.

Heap snapshot có thể chứa dữ liệu người dùng trong memory; dùng dữ liệu test phù hợp và không chia sẻ snapshot nhạy cảm. Kiểm tra trên browser/device gần mục tiêu vì heap và timing khác theo engine. `performance.memory` không phải API portable để kết luận mọi browser.
