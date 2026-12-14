---
title: "React HOC và Hooks: hai cách tái sử dụng logic khác nhau"
excerpt: "Chọn composition, custom hook hay higher-order component theo mục tiêu API, lifecycle và nơi cần chia sẻ behavior."
date: 2026-04-18
category: React
image: /prezet/img/ogimages/blogs-react-hoc-vs-hooks.webp
tags: [react, hooks, hoc, composition]
---

HOC là function nhận component và trả component mới. Custom Hook là function dùng trong component để chia sẻ stateful logic mà không thêm node vào component tree. Hooks không “thay thế” mọi HOC: chúng giải quyết phần lớn trường hợp chia sẻ logic trong function component, còn HOC vẫn có giá trị tại boundary cần biến đổi component hoặc tương thích API hiện có.

```jsx
function withPermission(Component) {
  function Protected(props) {
    const allowed = usePermission('reports.read');
    if (!allowed) return <AccessDenied />;
    return <Component {...props} />;
  }

  Protected.displayName = `withPermission(${Component.displayName ?? Component.name ?? 'Component'})`;
  return Protected;
}
```

Ví dụ này có thể viết trực tiếp bằng hook trong component. HOC hữu ích khi muốn áp một wrapper thống nhất cho nhiều component từ bên ngoài, tích hợp thư viện cũ, hoặc cung cấp abstraction ở composition boundary. Các vấn đề thường gặp là prop collision, ref không tự forward, static properties không tự copy, thứ tự wrapper khó đọc và stack trace kém rõ nếu không đặt `displayName`.

## Chọn theo nơi cần composition

- Dùng custom hook khi component cần state/effect/handler nhưng không cần thêm component tree node.
- Dùng component composition/render prop khi cần chia sẻ cấu trúc UI hoặc kiểm soát vị trí render.
- Dùng HOC khi API nhận component là tự nhiên, đặc biệt ở adapter/integration boundary hoặc codebase còn class component.
- Dùng context/provider khi dữ liệu cần được chia sẻ qua nhiều nhánh; hook chỉ là cách đọc context, không tự tạo global store.

Error Boundary vẫn thường là class component trong React API phổ biến; custom hook không thể bắt lỗi render của component gọi nó vì hook không tạo boundary. Hooks phải được gọi ở top level; React yêu cầu thứ tự hook ổn định giữa các render, không phải vì người dùng cần biết cấu trúc linked list nội bộ. Chọn abstraction nhỏ nhất làm data flow, ownership và kiểm thử rõ hơn.
