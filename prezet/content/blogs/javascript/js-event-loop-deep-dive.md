---
title: "Event Loop: Cơ chế xử lý bất đồng bộ"
excerpt: "Giải mã Microtask, Macrotask và cách Event Loop duy trì hiệu năng mượt mà của JavaScript."
date: 2026-04-18
category: JavaScript
image: /prezet/img/ogimages/blogs-javascript-js-event-loop-deep-dive.webp
tags: [javascript, performance, event-loop]
---

## Một vòng trong browser

JavaScript chạy synchronous code trên execution thread hiện tại. Khi call stack rỗng, browser chọn task từ task source theo scheduling rules; sau task, runtime thực hiện microtask checkpoint và xử lý microtasks cho đến khi hàng đợi rỗng. Browser có thể chọn cơ hội render giữa các công việc này, nhưng không render sau từng callback. Promise reaction và `queueMicrotask()` là microtask; timer callback được đưa vào task queue sau khi delay tối thiểu và điều kiện scheduling cho phép.

```javascript
console.log('A');
setTimeout(() => console.log('timer'), 0);
Promise.resolve().then(() => {
  console.log('promise');
  queueMicrotask(() => console.log('nested microtask'));
});
console.log('B');
// A, B, promise, nested microtask, timer
```

Microtask được thêm trong checkpoint tiếp tục chạy trước task kế tiếp. Một vòng lặp tự enqueue microtask vô hạn có thể ngăn browser tới cơ hội render; `setTimeout(fn, 0)` chỉ nhường sang task sau, không có nghĩa chạy ngay hoặc đúng sau một millisecond.

## `await` không tạo thread

`await` tạm dừng continuation của async function cho đến khi Promise settle; phần đồng bộ sau `await` được lên lịch tiếp tục qua Promise job. Nó không làm CPU-bound code tự chạy song song. Tác vụ nặng trên main thread vẫn chặn input và render; cần chia nhỏ công việc có thể nhường giữa các phần hoặc chuyển tính toán phù hợp sang Web Worker.

## Browser và Node.js không có một queue duy nhất

Mô hình browser ở trên không mô tả đầy đủ Node.js. Node có phases cho timers, poll, check và xử lý I/O; `setImmediate`, timer, Promise microtasks và `process.nextTick()` có quy tắc riêng. Thứ tự giữa timer và I/O có thể phụ thuộc nơi callback được enqueue. Khi dự đoán thứ tự, ghi rõ runtime/version và vị trí thực thi thay vì gọi mọi callback là “macrotask”.

## Cách debug độ trễ

Tách thời gian chờ I/O khỏi CPU time của callback. Dùng Performance panel/Long Tasks để tìm đoạn main-thread dài, trace enqueue-to-run cho callback và kiểm xem microtask chain có làm trễ rendering. Một demo thứ tự callback hữu ích để học, nhưng không thay thế trace trên thiết bị và workload thực tế.
