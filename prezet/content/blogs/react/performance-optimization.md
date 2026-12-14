---
title: "React Performance: Tối ưu Render với memo và useMemo"
excerpt: "Khi nào nên 'ghi nhớ' (memoize) để tránh re-render lãng phí và khi nào nó lại trở thành gánh nặng?"
date: 2026-04-18
category: React
image: /prezet/img/ogimages/blogs-react-performance-optimization.webp
tags: [react, performance, memoization, optimization]
---

## Render, commit và DOM là ba việc khác nhau

Khi parent render, React có thể gọi component con để tính cây element mới; điều đó không có nghĩa mọi node DOM bị tạo lại hoặc mọi effect chạy lại. React so sánh output rồi commit phần thay đổi cần thiết. Tránh kết luận hiệu năng từ số lần log render nếu chưa biết bottleneck là render CPU, commit/layout, network hay JavaScript tải ban đầu.

## Đo trước khi memoize

Dùng React Profiler hoặc browser Performance trace trên tương tác chậm thực tế. Ghi component/commit duration, số lần render, props/state/context làm thay đổi output và kích thước list. Tối ưu source: tránh state đặt quá cao khiến nhiều nhánh phụ thuộc, tách state cập nhật thường xuyên, dùng list virtualization khi DOM quá lớn và giảm công việc lặp trong render.

## `memo`, `useMemo`, `useCallback`

- `memo(Component)` có thể bỏ qua render do parent khi props shallow-equal; state/context của chính component vẫn có thể làm nó render. Custom comparator cần đúng semantics và cũng có cost.
- `useMemo` cache kết quả tính toán giữa các render khi dependencies không đổi; dùng cho phép tính đo được là đáng kể hoặc để giữ identity khi một consumer cần.
- `useCallback` giữ identity của function theo dependency; chủ yếu có ích khi identity đó tham gia memoization/subscription contract.

```jsx
const Row = memo(function Row({ item, onOpen }) {
  return <button onClick={() => onOpen(item.id)}>{item.name}</button>;
});

function Results({ items, onOpen }) {
  return items.map(item => <Row key={item.id} item={item} onOpen={onOpen} />);
}
```

Nếu `onOpen` được tạo mới mỗi render, `Row` nhận prop khác identity và memo có thể không bỏ qua render. Có thể ổn định callback khi profiler chứng minh cần và dependencies đúng; không bỏ dependency để ép function đứng yên vì stale closure tạo bug dữ liệu.

## Cân nhắc chi phí và correctness

Memoization giữ reference/cache và thêm dependency/comparison logic. `useMemo` không phải nơi lưu state semantic; React có thể bỏ cache theo lifecycle/runtime behavior, nên kết quả tính toán phải tái tạo được. Tránh memo hóa primitive/rẻ nếu không có lợi ích đo được. Với component list lớn, đo cả render và DOM; chỉ `memo` không giảm số node, còn virtualization thay đổi số node hiện diện.

Sau mỗi thay đổi, chạy lại cùng interaction và so sánh trace, memory cùng correctness. Kiểm click, keyboard, dữ liệu đổi, locale/context đổi và callback side effect để đảm bảo tối ưu không làm UI dùng stale props.
