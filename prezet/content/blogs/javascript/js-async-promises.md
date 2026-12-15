---
title: "JavaScript Promise: concurrency, failure propagation và cancellation"
excerpt: "Chọn tuần tự, song song hay bounded concurrency; hiểu combinator semantics, cleanup và lý do Promise không tự cancel công việc."
date: 2026-04-18
category: JavaScript
image: /prezet/img/ogimages/blogs-javascript-js-async-promises.webp
tags: [javascript, async, promise, concurrency]
---

Promise biểu diễn kết quả có thể hoàn tất trong tương lai; nó không tự tạo thread và không đảm bảo công việc chạy song song. `async` function luôn trả Promise; `await` tạm dừng continuation của function đó, không block toàn bộ event loop. I/O có concurrency theo runtime; CPU-bound JavaScript vẫn chiếm thread trừ khi chuyển sang worker/runtime phù hợp.

## Lựa chọn theo dependency và tải

Tuần tự khi bước sau cần kết quả bước trước:

```js
const user = await loadUser(id);
const permissions = await loadPermissions(user.id);
```

Nếu thao tác độc lập, khởi tạo chúng trước rồi chờ cùng nhau:

```js
const [profile, settings] = await Promise.all([
  loadProfile(id),
  loadSettings(id),
]);
```

`Promise.all` giữ thứ tự output theo input, reject khi một promise reject nhưng không hủy các công việc còn lại. `Promise.allSettled` đợi tất cả và trả status/value/reason từng phần tử; `Promise.race` settle theo promise đầu tiên nhưng không cancel phần còn lại; `Promise.any` resolve theo fulfillment đầu tiên và chỉ reject khi tất cả reject.

`array.map(async ...)` trả array các Promise, không phải kết quả đã resolve. `forEach` không await callback. Chọn `map + Promise.all` khi số tác vụ hữu hạn và concurrency đó an toàn; với lượng lớn, cần giới hạn concurrency/backpressure.

## Worker pool đơn giản

```js
async function mapLimit(items, limit, mapper) {
  if (!Number.isInteger(limit) || limit < 1) throw new RangeError('limit must be positive');
  const results = new Array(items.length);
  let next = 0;

  async function worker() {
    while (true) {
      const index = next++;
      if (index >= items.length) return;
      results[index] = await mapper(items[index], index);
    }
  }

  await Promise.all(Array.from({ length: Math.min(limit, items.length) }, worker));
  return results;
}
```

Ví dụ giữ tối đa `limit` mapper đang chạy và output theo input index; khi một mapper reject, `Promise.all` reject nhưng worker khác đã chạy vẫn tiếp tục. Production helper có thể cần stop scheduling sau lỗi, AbortSignal propagation, per-item result, timeout và fairness. Limit nên theo rate limit/service capacity, không chọn mặc định theo số CPU cho I/O.

## Error và cancellation

`try/catch` quanh `await` xử lý rejection tại điểm gọi; `finally` phù hợp cho cleanup. Đừng bỏ Promise không await/catch nếu lỗi có ý nghĩa. Promise chuẩn không có `cancel()`; công việc phải hỗ trợ cơ chế riêng như `AbortController` cho fetch hoặc cooperative cancellation. Abort client không chứng minh server đã dừng side effect. Thiết kế idempotency/retry ở boundary server khi operation có thể được gửi lại.

Kiểm thử thứ tự khi có dependency, hai tác vụ độc lập, một nhánh reject, partial success, timeout và cleanup. Tránh `Promise.all` vô giới hạn trên input lớn: nó tạo toàn bộ công việc cùng lúc và có thể làm quá tải downstream.
