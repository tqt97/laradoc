---
title: "Currying và Function Composition: cấu hình function theo data flow"
excerpt: "Phân biệt currying với partial application; compose theo thứ tự rõ ràng và nhận diện khi abstraction hàm làm code khó đọc hơn."
date: 2026-04-18
category: JavaScript
image: /prezet/img/ogimages/blogs-javascript-js-currying-composition.webp
tags: [javascript, functional-programming, composition, currying]
---

Currying biến function nhiều argument `f(a, b)` thành chuỗi function một argument `f(a)(b)`. Partial application cố định một phần argument để tạo function mới; currying là một cách biểu diễn cho phép partial application theo từng bước, nhưng hai thuật ngữ không đồng nghĩa.

```js
const multiply = (a, b) => a * b;
const curriedMultiply = (a) => (b) => a * b;
const multiplyByTax = curriedMultiply(1.1);
multiplyByTax(100); // 110
```

Currying hữu ích khi policy/configuration ổn định còn data đến sau, hoặc API cần tạo validator/reducer có thể tái sử dụng. JavaScript không tự preserve function arity/type contract qua generic curry helper; variadic curry phải biết expected arity và xử lý placeholder/default/rest parameters nếu muốn semantics đầy đủ. Không viết helper tổng quát nếu project chỉ cần một closure nhỏ.

## Composition và hướng dữ liệu

Function composition nối output của function này vào input function khác. Quy ước toán học `compose(f, g)(x) = f(g(x))` chạy phải-sang-trái; pipeline thường đọc trái-sang-phải. Chọn một convention và đặt tên rõ:

```js
const compose = (f, g) => (x) => f(g(x));
const pipe = (f, g) => (x) => g(f(x));

const normalize = (text) => text.trim();
const slugify = (text) => text.toLowerCase().replaceAll(' ', '-');
const toSlug = pipe(normalize, slugify);
```

Ví dụ giả định các function đồng bộ và unary. Async composition cần quy ước Promise/error propagation; function nhiều argument cần adapter/tupling; side effect làm referential transparency yếu đi. Compose không tự “làm function atomic” hoặc loại coupling nếu functions vẫn chia sẻ mutable global state.

## Khi nào dừng

Dùng composition khi data flow tuyến tính và từng bước có contract nhỏ. Dùng named function, class/service hoặc pipeline object khi cần branching, logging, retry, async cancellation hoặc domain state. Inline `f(g(h(x)))` có thể khó debug; đặt tên intermediate values nếu đó là điểm cần quan sát. Test pure function theo input/output và test composition để đảm bảo thứ tự, lỗi và side-effect đúng.
