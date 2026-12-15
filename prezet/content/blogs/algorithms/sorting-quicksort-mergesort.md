---
title: "Merge Sort và Quick Sort: stability, memory và worst case"
excerpt: "So sánh hai divide-and-conquer sort theo guarantees, partition/merge invariants và trade-off thực tế thay vì gọi một thuật toán luôn nhanh hơn."
date: 2026-04-18
category: Algorithms
image: /prezet/img/ogimages/blogs-algorithms-sorting-quicksort-mergesort.webp
tags: [algorithms, sorting, complexity, performance]
---

Merge Sort và Quick Sort đều chia bài toán nhưng có cấu trúc cost khác nhau. Merge Sort chia input, sort hai nửa rồi merge; Quick Sort partition quanh pivot rồi xử lý các vùng. Không có thuật toán “tốt nhất” độc lập với memory budget, stability, worst-case requirement, data layout và implementation runtime.

| Thuật toán | Thời gian | Auxiliary space | Stable? | Bảo đảm |
| --- | --- | --- | --- | --- |
| Merge Sort trên array | O(n log n) | O(n) buffer + recursion O(log n) | Có nếu merge lấy trái trước khi bằng nhau | Worst-case O(n log n) |
| Quick Sort | Average O(n log n), worst O(n²) | In-place variants thường O(log n) stack average | Thường không | Pivot strategy ảnh hưởng worst case |

Quick Sort có locality tốt trong một số array implementation và ít buffer hơn; điều này không tự bảo đảm nhanh hơn. Introsort/hybrid có thể chuyển thuật toán để chặn worst case. Không suy luận nội bộ `sort()` của PHP từ tên thuật toán; kiểm docs/source đúng PHP version nếu cần guarantee cụ thể.

## Merge phải linear

Merge hai sorted ranges bằng hai index tiến đơn điệu. Không dùng `array_shift()` trong loop: phải xóa phần tử đầu và dịch index, có thể làm tổng cost quadratic. Stable merge chọn phần tử bên trái khi comparator báo bằng nhau.

```text
i = leftStart; j = rightStart
while i < leftEnd and j < rightEnd:
    if compare(left[i], right[j]) <= 0: output left[i]; i++
    else: output right[j]; j++
copy remaining range
```

Recurrence `T(n)=2T(n/2)+O(n)` cho O(n log n); merge buffer O(n) và recursion depth O(log n). Với dữ liệu vượt RAM, external merge sort chia sorted runs ra storage rồi merge K stream bằng bounded buffers; I/O, temporary storage và failure recovery trở thành chi phí chính.

## Chọn và kiểm chứng

Chọn Merge Sort khi stability/worst-case guarantee hoặc sequential external merge là yêu cầu. Quick Sort/hybrid phù hợp khi in-place/locality có lợi và worst-case được kiểm soát bởi implementation. Với production, thường dùng runtime/library sort đã tối ưu thay vì tự viết, trừ khi cần semantics đặc biệt.

Benchmark cùng comparator, data shape (sorted/reverse/random/duplicates), memory measurement, PHP/runtime version và warmup; so cả wall time lẫn peak memory. Test stability bằng record có sort key bằng nhau nhưng sequence khác; test comparator transitivity và duplicate-heavy input. Bài [External Sorting](/blogs/algorithms/external-sorting) bàn chi tiết về dữ liệu vượt RAM.
