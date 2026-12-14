---
title: "React reconciliation: identity, keys và các pha cập nhật"
excerpt: "Hiểu cách type, vị trí và key quyết định state identity; phân biệt render work với commit lên host environment."
date: 2026-04-18
category: React
image: /prezet/img/ogimages/blogs-react-react-reconciliation-engine.webp
tags: [react, reconciliation, fiber, performance]
---

Reconciliation là quá trình React so cây element mới với cây trước để xác định component/host node nào tiếp tục tồn tại, được cập nhật hay bị thay thế. Virtual DOM không bảo đảm nhanh hơn thao tác DOM trong mọi trường hợp; nó là biểu diễn giúp React mô tả và điều phối cập nhật theo mô hình declarative. Chi phí thật phụ thuộc render computation, số node đổi, layout/paint của browser và công việc phụ trợ.

## Identity: type, vị trí và key

State gắn với vị trí component trong cây reconciliation và identity của element. Cùng component type ở cùng vị trí thường giữ state; đổi type thường làm subtree cũ bị unmount và subtree mới mount. `key` tham gia xác định identity giữa các sibling cùng cấp, không phải global ID và không phải prop được truyền xuống component.

```jsx
items.map((item) => <Row key={item.id} item={item} />)
```

Stable key giúp state đi theo entity khi reorder/insert/delete. Index key chỉ an toàn khi danh sách thực sự bất biến về thứ tự và không chèn/xóa; nếu không, React có thể reuse state/local input cho item khác. Key thay đổi có chủ đích cũng reset state subtree, hữu ích cho form theo record nhưng có thể làm mất focus và dữ liệu nhập.

## Render và commit

Render phase gọi component để tính cây tiếp theo; trong môi trường hỗ trợ scheduling, một phần render work có thể bị trì hoãn, tiếp tục hoặc bỏ để ưu tiên update khác. Vì render có thể chạy lại, component render phải thuần: không mutate dữ liệu ngoài, ghi DB hay phát side effect. Commit phase áp thay đổi cần thiết vào host environment và chạy các effect theo semantics React. Không dựa vào số lần render như một contract ổn định.

Fiber là kiến trúc nội bộ hỗ trợ biểu diễn và lập lịch work; nó không biến mọi render thành background thread và không làm JavaScript chạy đồng thời trên nhiều core. Concurrent features điều phối thời điểm commit, còn render code vẫn cần idempotent/pure. `useEffect`/`useLayoutEffect` có thời điểm chạy khác nhau; dùng layout effect chỉ khi cần đồng bộ DOM trước paint.

## Tối ưu từ phép đo

Trước `memo`, `useMemo` hoặc `useCallback`, profile production-like workload và xác định component/query computation nào gây cost. Memoization hữu ích khi giá trị ổn định tránh được công việc đáng kể; nó thêm complexity và chỉ so dependencies theo semantics của hook. Tối ưu list lớn bằng virtualization có thể giảm số node mounted; memoization không thay thế việc giảm lượng công việc hoặc DOM. React DevTools Profiler giúp liên hệ commit và component render, còn browser performance tools giúp phân biệt JS với layout/paint.
