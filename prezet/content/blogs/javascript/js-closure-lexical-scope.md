---
title: "Closure & Lexical Scope: Bí mật của hàm JS"
excerpt: "Hiểu cách hàm nhớ được môi trường xung quanh nó. Ứng dụng trong việc tạo biến private và quản lý state."
date: 2026-04-18
category: JavaScript
image: /prezet/img/ogimages/blogs-javascript-js-closure-lexical-scope.webp
tags: [javascript, closure, scope, functional-programming]
---

## Environment được giữ lại

Closure là function cùng các lexical binding mà function có thể truy cập. Engine không nhất thiết giữ nguyên toàn bộ scope như một object nguyên khối; nó chỉ cần bảo toàn binding còn reachable theo semantics. Khi closure còn được tham chiếu, dữ liệu cần cho binding đó không thể được thu gom.

## Encapsulation, không phải security boundary

```javascript
function createCounter() {
  let count = 0;
  return {
    increment: () => ++count,
    value: () => count,
  };
}
const counter = createCounter();
counter.increment();
```

`count` không thể truy cập qua API trả về, nhưng closure không phải ranh giới bảo mật chống code đã có quyền gọi các method đó. Đây là encapsulation hữu ích cho module nhỏ, state machine và factory.

## Binding theo thời điểm tạo

```javascript
const callbacks = [];
for (var i = 0; i < 3; i++) callbacks.push(() => i);
// Mỗi callback đọc cùng binding i, kết quả đều là 3.

const independent = [];
for (let j = 0; j < 3; j++) independent.push(() => j);
// Mỗi iteration có binding riêng, kết quả 0, 1, 2.
```

Closure đọc binding tại thời điểm thực thi, không chụp snapshot giá trị mặc định. Đây là nguồn lỗi stale state trong callback async: callback có thể giữ render-era value hoặc đọc mutable binding đã đổi. Chọn snapshot rõ ràng, functional state update hoặc token/version tùy semantics.

Closure không tự động gây memory leak. Leak hình thành khi một reference sống lâu (timer, listener, registry, cache) giữ closure và từ đó giữ object graph không còn cần. Hủy đúng resource owner; không đặt `null` tùy tiện vì còn alias khác và nulling không thay thế cleanup lifecycle.
