---
title: "Race condition trong UI bất đồng bộ: bảo vệ tính mới của kết quả"
excerpt: "Phân biệt hủy I/O với vô hiệu hóa kết quả cũ; dùng AbortController và sequence guard đúng mục đích."
date: 2026-04-18
category: JavaScript
image: /prezet/img/ogimages/blogs-javascript-race-conditions.webp
tags: [javascript, async, race-condition, fetch]
---

Khi người dùng gõ nhiều truy vấn liên tiếp, response có thể về sai thứ tự. Hủy request cũ giúp tiết kiệm công việc còn có thể hủy ở client, nhưng không đủ làm quy tắc correctness: server có thể đã xử lý xong, API khác có thể không hỗ trợ abort, hoặc callback cũ đã đi qua bước fetch. Cần định nghĩa rõ response nào được phép cập nhật state.

## Latest request wins

```javascript
let activeController;
let latestRequest = 0;

async function search(query) {
  const requestId = ++latestRequest;
  activeController?.abort();
  const controller = new AbortController();
  activeController = controller;

  try {
    const response = await fetch(`/api/search?q=${encodeURIComponent(query)}`, {
      signal: controller.signal,
    });
    if (!response.ok) throw new Error(`Search failed: ${response.status}`);

    const data = await response.json();
    if (requestId !== latestRequest) return;
    renderResults(data);
  } catch (error) {
    if (error.name === 'AbortError') return;
    if (requestId === latestRequest) showSearchError(error);
  } finally {
    if (requestId === latestRequest) activeController = undefined;
  }
}
```

`AbortController` giảm request/body processing còn có thể dừng; sequence guard là điều kiện quyết định kết quả được commit vào UI. Hai cơ chế bổ trợ nhau. Encode query để ký tự đặc biệt không làm hỏng URL. Ứng dụng thực tế cần định nghĩa xử lý HTTP error, loading và lỗi mạng phù hợp với UX.

## Những giới hạn thường bị bỏ qua

- Abort ở browser không đảm bảo backend dừng tác vụ hay rollback side effect. Với mutation, dùng idempotency key, version/ETag hoặc optimistic concurrency ở server.
- Với nhiều component/instance, controller và sequence phải thuộc đúng instance; biến module global có thể làm một màn hình hủy request của màn hình khác.
- Nếu có nhiều nguồn cập nhật cùng một resource, “request mới nhất” theo thời gian gửi có thể không đồng nghĩa dữ liệu mới nhất ở domain. Dùng version từ server hoặc quy tắc merge.
- `Promise.race()` chọn promise settle trước, nhưng không tự hủy các promise còn lại và không ngăn callback riêng ghi state.

Trong React, đặt controller và request token trong lifecycle phù hợp; cleanup effect có thể abort request khi query đổi hoặc component unmount. Dù vậy vẫn giữ guard nếu có bước async không hỗ trợ abort. Với autocomplete, debounce giảm số request; debounce không thay correctness guard vì response vẫn có thể đảo thứ tự.
