---
title: "JavaScript Prototype: property lookup, class semantics và method identity"
excerpt: "Theo dõi prototype chain và phân biệt instance [[Prototype]] với constructor.prototype; hiểu class fields, shadowing và this."
date: 2026-04-18
category: JavaScript
image: /prezet/img/ogimages/blogs-javascript-js-prototype-inheritance.webp
tags: [javascript, oop, prototype, internals]
---

Mỗi ordinary object có internal `[[Prototype]]` link tới object khác hoặc `null`. Khi đọc property, engine tìm own property trước rồi lần theo chain; inherited property không được copy vào object. Gán có thể tạo own property và shadow property kế thừa; getter/setter và writable/configurable descriptors làm semantics phức tạp hơn việc “đi tìm lên cha”.

```js
const animal = { eat() { return this.name; } };
const dog = Object.create(animal);
dog.name = 'Milo';
dog.eat(); // Milo; method kế thừa nhưng this là dog
Object.hasOwn(dog, 'eat'); // false
```

`Object.getPrototypeOf(dog)` đọc prototype link. `__proto__` là legacy accessor; tránh dùng làm API thường. Với constructor function, `Constructor.prototype` là object được gán làm `[[Prototype]]` cho instance tạo bằng `new Constructor()`. Đây là property khác với `[[Prototype]]` của constructor function itself.

## `class` không chỉ là syntax sugar

Class syntax dựa trên prototype delegation nhưng thêm semantics riêng: class body strict mode, method không enumerable, class constructor không gọi được như function thường, `super`, private fields và initialization order. Instance methods thường nằm trên prototype và được chia sẻ; public class fields được tạo own property trên từng instance. Vì thế “class chỉ là syntax sugar hoàn toàn tương đương function” là quá đơn giản.

Detached method có thể mất receiver:

```js
const readName = dog.eat;
readName(); // this không còn dog trong strict mode
```

Bind/arrow wrapper hoặc truyền receiver rõ tùy API; arrow class field giữ lexical `this` nhưng tạo function riêng mỗi instance. Chọn theo callback identity, memory và inheritance semantics.

## Rủi ro và lựa chọn

Prototype inheritance phù hợp chia sẻ behavior theo hierarchy ổn định; composition thường dễ thay đổi policy/collaborator độc lập hơn. Object làm dictionary có thể kế thừa key như `constructor`; dùng `Map` hoặc `Object.create(null)` cho dictionary phù hợp. Khi merge untrusted object, tránh prototype pollution và validate key.

Test `hasOwn`, inherited lookup, shadowing, descriptor, `super`, method extraction và object serialization. Debug bằng `Object.getPrototypeOf`/`Object.hasOwn`, không sửa `__proto__` runtime để “fix” state.
