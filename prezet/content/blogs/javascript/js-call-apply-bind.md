---
title: "JavaScript call, apply và bind: quy tắc this khi gọi hàm"
excerpt: "Phân biệt invocation với tạo hàm mới, strict mode, arrow function, callback và constructor của bound function."
date: 2026-04-18
category: JavaScript
image: /prezet/img/ogimages/blogs-javascript-js-call-apply-bind.webp
tags: [javascript, this, functions, callbacks]
---

`this` của function thông thường được xác định bởi cách gọi, không phải nơi function được định nghĩa. Ba method `call`, `apply`, `bind` điều khiển `this` và cách chuyển arguments, nhưng có semantics khác nhau.

```javascript
function describe(prefix, suffix) {
  return `${prefix}${this.name}${suffix}`;
}

const user = { name: 'Lan' };
describe.call(user, 'Hi ', '!');       // gọi ngay, args rời
describe.apply(user, ['Hi ', '!']);    // gọi ngay, args dạng array-like
const greet = describe.bind(user, 'Hi '); // tạo function mới, partial application
greet('!');
```

| API | Kết quả | Arguments |
| --- | --- | --- |
| `call(thisArg, ...args)` | Giá trị trả về của lần gọi | Danh sách rời |
| `apply(thisArg, args)` | Giá trị trả về của lần gọi | Array hoặc array-like |
| `bind(thisArg, ...args)` | Function mới | Có thể bind trước một phần |

Trong strict mode, `thisArg` được giữ nguyên, kể cả `undefined`/`null`; ở sloppy mode, function có thể chuyển chúng thành global object và box primitive. Với method của object, `obj.method()` đặt `this` là `obj`, nhưng tách method ra rồi gọi độc lập sẽ mất receiver. `bind` tạo bound function giữ receiver và arguments đã bind; gọi `.bind()` thêm lần nữa không thay receiver đã khóa.

## Arrow function và callback

Arrow function không có `this` riêng và không thể đổi `this` bằng `call`/`apply`/`bind`; chúng đọc `this` lexical từ scope tạo ra. Đây là lý do arrow thường tiện cho callback cần giữ instance, nhưng dùng arrow làm object method thường khiến `this` không phải object đó.

```javascript
class Poller {
  constructor() {
    this.count = 0;
    this.onTick = this.onTick.bind(this);
  }

  onTick() { this.count++; }
}
```

Có thể thay bằng class-field arrow `onTick = () => { ... }`; đổi lại mỗi instance có function riêng thay vì method dùng chung trên prototype. Chọn theo API/lifecycle, không bind lại mỗi lần render hoặc mỗi lần đăng ký event vì identity thay đổi và việc remove listener sẽ khó.

## Bound function với `new`

Bound function giữ arguments đã bind nhưng khi được gọi bằng `new`, receiver đã bind bị bỏ qua; object mới được tạo theo semantics constructor. Tuy vậy `bind` không phù hợp để biến arrow thành constructor, và không phải cách thay thế rõ ràng cho subclassing. Dùng `call`/`apply` cho invocation có chủ đích, `bind` khi cần lưu callback có receiver ổn định; với code hiện đại, closure thường truyền dependency tường minh hơn việc dựa vào `this`.
