---
title: "React Stale Closure: render snapshot và callback sống lâu"
excerpt: "Chẩn đoán callback giữ props/state của render cũ; chọn functional update, dependency, ref hoặc request version theo semantics."
date: 2026-04-18
category: React
image: /prezet/img/ogimages/blogs-react-stale-state-closure.webp
tags: [react, closure, state, hooks]
---

Mỗi render của function component có snapshot props/state riêng; callback tạo trong render đó đọc các binding của render đó. Callback không “tự cập nhật” sang snapshot mới. Stale closure là bug khi callback còn được dùng sau render mới nhưng logic kỳ vọng dữ liệu mới.

## State update dựa trên state trước

```jsx
useEffect(() => {
  const timer = setInterval(() => {
    setCount((current) => current + 1);
  }, 1000);
  return () => clearInterval(timer);
}, []);
```

Functional updater đúng khi next state chỉ phụ thuộc previous state; nó không cập nhật các props khác mà callback đang capture. Nếu callback dùng `step`, dependency phải phản ánh giá trị đó hoặc thiết kế effect sao cho callback nhận giá trị tường minh.

## Chọn cách sửa theo intent

- **Dependency:** effect cần đồng bộ với giá trị mới; cleanup resource cũ và setup lại khi dependency đổi.
- **Functional update:** phép chuyển state chỉ cần giá trị trước, ví dụ counter/append.
- **Ref:** callback ổn định cần đọc latest mutable value mà không trigger render; ref không thay state cần hiển thị và phải update theo lifecycle rõ.
- **Request/version guard:** async result cũ không được ghi đè kết quả mới; `AbortController` giảm work nhưng sequence/version bảo vệ correctness.
- **Reducer:** nhiều event/state transition cần gom rule thuần và kiểm thử riêng.

Đừng bỏ dependency để “giữ effect chạy một lần”; điều đó có thể đóng băng closure. `useCallback` chỉ memoize identity theo dependency, không biến capture thành latest value. `useEffectEvent`/API tương tự phụ thuộc React version; không sao chép nếu framework chưa cung cấp.

Test bằng thay đổi props trong lúc timer/listener còn hoạt động, response async đảo thứ tự, unmount/remount và React Strict Mode development cycle. Kiểm tra cả cleanup và đúng state transition, không chỉ số lần render.
