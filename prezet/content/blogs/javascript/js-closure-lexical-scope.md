---
title: "JavaScript Closure và Lexical Scope: binding, lifetime và stale state"
excerpt: "Theo dõi binding mà closure đọc, vòng đời reference và cách tránh stale value trong callback bất đồng bộ."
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

```javascript
function scheduleLabel(label, delay) {
  const capturedLabel = label;
  return setTimeout(() => console.log(capturedLabel), delay);
}
```

Ở đây mỗi lần gọi tạo lexical environment riêng và callback giữ binding `capturedLabel`. Nếu thay bằng một biến mutable dùng chung, nhiều callback có thể cùng đọc giá trị cuối; nếu chủ đích muốn đọc trạng thái mới nhất, hãy biểu diễn trạng thái đó bằng một owner có lifecycle rõ thay vì vô tình dựa vào mutation.

## Callback lâu sống và object retention

```javascript
function subscribe(element, largeData) {
  const onClick = () => useSelection(largeData);
  element.addEventListener('click', onClick);
  return () => element.removeEventListener('click', onClick);
}
```

Closure có thể giữ `largeData` reachable trong suốt thời gian listener còn đăng ký. Cleanup phải giữ đúng function identity và chạy khi owner kết thúc; anonymous callback được tạo lại không thể dùng để remove listener. Trong framework, effect cleanup hoặc subscription handle nên sở hữu vòng đời này. Xác nhận leak bằng heap snapshot/retainer path: thấy closure trong heap không đủ kết luận có leak nếu nó còn reachable có chủ đích.

Closure không tự động gây memory leak. Leak hình thành khi một reference sống lâu (timer, listener, registry, cache) giữ closure và từ đó giữ object graph không còn cần. Hủy đúng resource owner; không đặt `null` tùy tiện vì còn alias khác và nulling không thay thế cleanup lifecycle.
