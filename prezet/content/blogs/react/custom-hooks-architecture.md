---
title: "Custom Hooks: thiết kế API cho logic stateful có thể dùng lại"
excerpt: "Tách đồng bộ với hệ thống ngoài khỏi component mà không biến mọi logic thành hook hoặc che giấu data flow."
date: 2026-04-18
category: React
image: /prezet/img/ogimages/blogs-react-custom-hooks-architecture.webp
tags: [react, hooks, architecture, testing]
---

Custom Hook là function bắt đầu bằng `use` và có thể gọi các Hook khác để đóng gói logic stateful. Nó không tạo instance dùng chung: mỗi lần gọi hook trong component tạo state/effect riêng của lần gọi đó. Vì vậy hook phù hợp để chia sẻ quy tắc và lifecycle, không phải tự động là nơi lưu cache toàn cục hay thay thế state management.

```jsx
function useUser(userId) {
  const [state, setState] = useState({ status: 'loading', data: null, error: null });

  useEffect(() => {
    const controller = new AbortController();
    let current = true;

    fetch(`/api/users/${encodeURIComponent(userId)}`, { signal: controller.signal })
      .then((response) => {
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        return response.json();
      })
      .then((data) => { if (current) setState({ status: 'success', data, error: null }); })
      .catch((error) => {
        if (current && error.name !== 'AbortError') setState({ status: 'error', data: null, error });
      });

    return () => { current = false; controller.abort(); };
  }, [userId]);

  return state;
}
```

Đây là minh họa lifecycle, không phải thư viện data fetching: production cần cân nhắc cache, deduplication, retry, server rendering và invalidation. Nếu nhiều màn hình cần cùng dữ liệu, hook cục bộ không tự chia sẻ request/cache.

## Thiết kế ranh giới hook

- Đóng gói một capability có contract rõ (`useIntersectionObserver`, `useOnlineStatus`), thay vì hook tổng quát nhận nhiều boolean/options không liên quan.
- Trả API tối thiểu và ổn định; tránh trả object/function mới khi caller dựa vào identity làm dependency hoặc memoization.
- Để component sở hữu quyết định trình bày. Hook có thể trả `status/data/error`, nhưng không nên lẫn markup hoặc policy giao diện nếu không có lý do.
- Tách pure function khỏi hook để kiểm tra business rule độc lập; test hook khi cần xác nhận tương tác lifecycle, subscription hoặc state transition.

Hook vẫn tuân Rules of Hooks: gọi ở top level của component hoặc custom hook, không trong nhánh điều kiện, vòng lặp hay callback thường. Điều kiện hóa behavior bên trong effect/hook, không điều kiện hóa thứ tự gọi. Thêm hook chỉ khi làm rõ ownership hoặc tái sử dụng thực sự; tách file không tự động làm component dễ hiểu hơn.
