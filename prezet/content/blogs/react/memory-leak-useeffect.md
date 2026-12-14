---
title: "useEffect cleanup: quản lý vòng đời tài nguyên bên ngoài React"
excerpt: "Cleanup không phải nghi thức chống mọi memory leak: dùng nó để đóng subscription, timer, listener và request đúng lifecycle."
date: 2026-04-18
category: React
image: /prezet/img/ogimages/blogs-react-memory-leak-useeffect.webp
tags: [react, useeffect, lifecycle, memory]
---

Effect đồng bộ component với hệ thống bên ngoài React: DOM event, timer, socket, observer hoặc subscription. Cleanup giải phóng đúng tài nguyên mà effect đã tạo. Một phép tính thuần hoặc request one-shot không tự động cần cleanup chỉ vì nó nằm trong `useEffect`.

```jsx
import { useEffect, useState } from 'react';

function WindowWidth() {
  const [width, setWidth] = useState(0);

  useEffect(() => {
    const update = () => setWidth(window.innerWidth);
    window.addEventListener('resize', update);
    update();
    return () => window.removeEventListener('resize', update);
  }, []);

  return <output>{width || 'Đang đo'}{width ? 'px' : ''}</output>;
}
```

Listener phải được gỡ bằng cùng event type, callback identity và options liên quan. Tạo inline callback mới khi remove sẽ không tháo listener cũ. Với timer, clear đúng handle; với socket/subscription, gọi API unsubscribe/disconnect tương ứng.

## Dependencies và chu kỳ setup/cleanup

Khi dependency thay đổi, React chạy cleanup của lần setup trước rồi setup lại với giá trị mới. Viết effect như một cặp acquire/release giúp tránh subscription giữ closure cũ. Trong Strict Mode ở môi trường phát triển, React có thể chạy thêm chu kỳ setup-cleanup để phát hiện effect không đối xứng; đây không phải bằng chứng rằng production mount hai lần.

```jsx
useEffect(() => {
  const controller = new AbortController();
  let current = true;

  fetch(`/api/users/${userId}`, { signal: controller.signal })
    .then((response) => {
      if (!response.ok) throw new Error(`HTTP ${response.status}`);
      return response.json();
    })
    .then((user) => { if (current) setUser(user); })
    .catch((error) => {
      if (error.name !== 'AbortError' && current) setError(error);
    });

  return () => {
    current = false;
    controller.abort();
  };
}, [userId]);
```

`AbortController` giảm việc còn có thể hủy; guard `current` chặn kết quả cũ cập nhật state khi nguồn async không tôn trọng abort. Cleanup phía client không đảm bảo server dừng xử lý. Với mutation, correctness phải được bảo vệ ở server bằng idempotency/versioning.

Không đồng nhất mọi callback sau unmount với memory leak. React 18 đã bỏ warning cũ về setState sau unmount vì warning thường báo cả trường hợp vô hại. Rò rỉ thực sự thường là tài nguyên còn được giữ và tiếp tục hoạt động: subscription không unsubscribe, timer lặp, listener global hoặc object được registry giữ lại. Không thêm cờ mounted cho mọi effect; quản lý resource và stale response theo semantics cụ thể.
