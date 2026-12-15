---
title: "JavaScript Proxy và Reflect: interception có invariant"
excerpt: "Dùng trap để quan sát/chặn operation trên object; hiểu receiver, Proxy invariants, identity và chi phí reactivity."
date: 2026-04-18
category: JavaScript
image: /prezet/img/ogimages/blogs-javascript-js-proxy-reflect.webp
tags: [javascript, metaprogramming, proxy, reflect]
---

`Proxy` tạo object thay mặt target và intercept các internal operations như property get/set, `in`, own keys, function call hoặc construction. `Reflect` cung cấp operation tương ứng với default semantics; nó không phải “bản an toàn hơn” một cách tuyệt đối mà giúp trap chuyển tiếp đúng receiver/arguments/result.

```js
const target = { count: 0 };
const proxy = new Proxy(target, {
  get(object, key, receiver) {
    console.debug('read', key);
    return Reflect.get(object, key, receiver);
  },
  set(object, key, value, receiver) {
    if (key === 'count' && !Number.isInteger(value)) return false;
    return Reflect.set(object, key, value, receiver);
  },
});
```

Trả `false` từ `set` báo operation thất bại; strict-mode assignment có thể throw. Trap phải tuân Proxy invariants của ECMAScript: ví dụ không thể báo value khác cho non-configurable, non-writable own data property theo cách vi phạm target. Reflect giúp giữ semantics, nhưng trap có thể thay đổi behavior nếu truyền sai receiver hoặc tự gọi lại proxy.

## Receiver và private fields

Accessor cần `receiver` để getter/setter quan sát đúng `this`. Một số built-in hoặc class private field kiểm tra brand của `this`; proxy không mang private brand của target, nên method/getter gọi qua proxy có thể throw. Bind method về target có thể làm private access hoạt động nhưng thay `this` identity và có thể khiến mutation bypass trap. Không tạo generic proxy “transparent” nếu chưa xác định các giới hạn này.

## Reactivity và identity

Framework reactivity dùng trap để track dependency khi đọc và trigger khi ghi. Cần xử lý nested object wrapping/cache để cùng target thường cho proxy identity ổn định; array mutation, Map/Set, iteration, delete, `ownKeys`, `has` và prototype changes cũng ảnh hưởng dependency. Chỉ intercept `get`/`set` là chưa đủ cho reactivity hoàn chỉnh.

Proxy có chi phí runtime/debugging, `===` khác target, không tự serialize như target trong mọi API và có thể tương tác khó với structured clone/built-ins. Dùng khi runtime interception là capability thật (validation boundary, instrumentation, reactive graph); với schema validation một lần, function wrapper hoặc explicit methods thường rõ hơn. Test frozen/non-configurable property, getter/setter receiver, delete/keys, private fields và identity.
