---
title: "JavaScript Execution Context: scope, initialization và call stack"
excerpt: "Hiểu lexical environment, function/module context và TDZ mà không dựa vào mô hình hoisting như copy toàn bộ code lên đầu."
date: 2026-04-18
category: JavaScript
image: /prezet/img/ogimages/blogs-javascript-js-execution-context.webp
tags: [javascript, internals, scope, hoisting]
---

Khi JavaScript chạy, execution context giữ trạng thái cần cho script/function đang thực thi: lexical environment, variable environment, `this` binding và thông tin điều khiển khác theo loại context. Context được push lên execution stack khi bắt đầu và pop khi hoàn tất; async continuation/event callback chạy về sau trong context mới, không giữ nguyên stack đang chờ.

## Lexical scope và binding initialization

Scope được xác định bởi cấu trúc source (lexical), không bởi nơi function được gọi. Trước khi statement chạy, bindings được tạo theo declaration semantics; điều này không tương đương “mọi biến được chuyển lên đầu file”.

- Function declaration trong scope có thể được gọi trước vị trí khai báo theo semantics tương ứng.
- `var` binding thuộc function/global scope và có giá trị `undefined` trước assignment; block không tạo scope riêng cho `var`.
- `let`/`const` tạo lexical binding ở block scope, nhưng truy cập trước initialization ném `ReferenceError` trong Temporal Dead Zone.
- `const` ngăn reassign binding, không làm object/array bên trong immutable.
- Module top-level có lexical scope và `this` khác classic script; strict mode và module semantics ảnh hưởng `this`.

```js
console.log(value); // undefined
var value = 1;

// console.log(mode); // ReferenceError: TDZ
let mode = 'safe';
```

`var` ví dụ dễ đọc sai thành declaration được “chuyển lên đầu”; thực tế declaration instantiation và execution là các bước semantics, còn assignment vẫn ở vị trí source. Dùng `let`/`const` và khai báo gần nơi dùng để giảm phụ thuộc vào hoisting.

## Function calls, closures và async

Function call tạo function execution context với arguments/parameters, local bindings và `this` theo invocation semantics; arrow function lấy lexical `this` và không có own `arguments`. Closure giữ lexical bindings cần thiết sau khi outer function kết thúc, như bài [Closure và lexical scope](/blogs/javascript/js-closure-lexical-scope).

`await` tạm dừng function continuation và cho event loop xử lý công việc khác; nó không giữ call stack đồng bộ mở cho tới khi Promise settle. Microtask/job scheduling, browser task queue và Node event loop có chi tiết runtime riêng; không dùng “creation phase/execution phase” bản giản lược để dự đoán mọi scheduling.

Khi debug, xem declaration scope, initialization point, call site và async boundary. Test block/function/module scope, declaration trước/sau, shadowing, closure sau return và callback chạy sau await; tránh giải thích lỗi bằng sơ đồ “biến được nâng” nếu vấn đề là scope hoặc binding chưa initialized.
