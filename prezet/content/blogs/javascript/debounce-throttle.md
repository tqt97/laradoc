---
title: "Debounce và Throttle: timing contract, cleanup và backpressure"
excerpt: "Chọn trailing debounce, throttle hay requestAnimationFrame theo loại event; làm rõ leading/trailing, cancel và giới hạn concurrency."
date: 2026-04-18
category: JavaScript
image: /prezet/img/ogimages/blogs-javascript-debounce-throttle.webp
tags: [javascript, performance, event-handling, async]
---

Debounce trì hoãn callback tới khi không có event mới trong một khoảng `wait`; throttle giới hạn callback tối đa một lần mỗi cửa sổ thời gian. Debounce trailing phù hợp autosuggest/save khi người dùng dừng thao tác; throttle phù hợp telemetry hoặc cập nhật định kỳ. Với visual work gắn frame, `requestAnimationFrame` thường phù hợp hơn throttle theo milliseconds.

## Debounce trailing với cancel

```js
function debounce(fn, wait) {
  let timer;

  function wrapped(...args) {
    const receiver = this;
    clearTimeout(timer);
    timer = setTimeout(() => {
      timer = undefined;
      fn.apply(receiver, args);
    }, wait);
  }

  wrapped.cancel = () => {
    clearTimeout(timer);
    timer = undefined;
  };
  return wrapped;
}
```

Đây là trailing-only version: callback có thể không chạy nếu event tiếp tục đến liên tục. Leading/trailing/maxWait là policy riêng; thư viện phổ biến hỗ trợ các option đó nhưng cần đọc semantics và test. Timer callback không phải chính xác deadline; event loop load có thể làm nó chạy trễ.

## Throttle và event loop

Throttle cần quyết định gọi ngay lần đầu (leading), gọi lần cuối sau burst (trailing), và hành vi khi tab bị background/throttled. Timestamp-based throttle giới hạn cadence theo clock; timeout-based throttle đơn giản hơn nhưng drift theo event loop. `requestAnimationFrame` co nhiều scroll/resize events vào một frame, không bảo đảm giảm API request nếu callback vẫn fetch mỗi frame.

Debounce/throttle chỉ giảm số lần gọi, không tự giới hạn số request đang chạy. Với network search, combine debounce với abort/version guard và xử lý response đảo thứ tự. Với batch I/O, dùng concurrency limiter/backpressure; đừng tạo hàng nghìn Promise rồi hy vọng throttle event handler làm chúng biến mất.

## React lifecycle

Tạo wrapper ổn định qua component lifecycle, nhưng vẫn cần đảm bảo callback cập nhật đúng props/state. Identity của handler ảnh hưởng dependency; có thể dùng ref/callback pattern theo React version, và cancel timer khi unmount hoặc query/entity đổi. Việc tạo debounce mới mỗi render rồi không cancel có thể để timer cũ chạy với closure cũ.

Test event đơn, burst, delay 0, leading/trailing policy, cancel trước timeout, callback throw, unmount và background tab. Đừng áp debounce lên thao tác cần phản hồi tức thì (keyboard accessibility, submit) nếu không có flush/feedback phù hợp.
