---
title: "Heap và Priority Queue: chọn phần tử kế tiếp mà không sort toàn bộ"
excerpt: "Nắm invariant heap, độ phức tạp, tie-breaking và ứng dụng merge K stream/Top-K với điều kiện phù hợp."
date: 2026-04-18
category: Algorithms
image: /prezet/img/ogimages/blogs-algorithms-heap-priority-queue.webp
tags: [algorithms, heap, priority-queue, complexity]
---

Binary heap là cây nhị phân complete được lưu trong array. Min-heap duy trì `parent <= children`, max-heap duy trì `parent >= children`; chỉ phần tử root được bảo đảm là min/max. Heap không sắp xếp toàn bộ phần tử.

Với index zero-based, parent của `i` là `floor((i-1)/2)`, children là `2i+1` và `2i+2`. Insert thêm ở cuối rồi sift-up; extract root thay bằng phần tử cuối rồi sift-down.

| Operation | Binary heap |
| --- | ---: |
| peek min/max | O(1) |
| insert | O(log n) |
| extract root | O(log n) |
| build heap từ n phần tử | O(n) |
| tìm phần tử tùy ý | O(n) |

Priority queue là abstraction “lấy phần tử ưu tiên nhất”; heap là một implementation phổ biến. Comparator phải xác định thứ tự ổn định và tie-breaker nếu hai phần tử cùng priority. Với scheduler, starvation và fairness là policy riêng: heap luôn lấy priority cao nhất có thể khiến low priority chờ vô hạn.

## Merge K sorted streams

Giữ một candidate hiện tại từ mỗi stream trong min-heap, mỗi entry chứa `(value, streamId, sequence)`. Pop nhỏ nhất, emit value, rồi đẩy phần tử kế tiếp từ chính stream đó. Với N tổng phần tử và K stream, thời gian `O(N log K)`, heap `O(K)`; nếu cần giữ thứ tự ổn định khi value bằng nhau, dùng streamId/sequence làm tie-breaker. Điều kiện là mỗi stream đã sorted theo cùng comparator.

Pseudocode:

```text
heap = first item from each non-empty stream
while heap not empty:
    item = extract_min(heap)
    emit item.value
    if item.stream has next:
        insert(next item from same stream)
```

Nếu K nhỏ, pairwise merge có thể đơn giản và tận dụng sequential I/O; nếu dữ liệu lớn hơn RAM, external merge cần bounded buffers và xử lý backpressure. Không nạp tất cả đầu vào vào heap vì khi đó mất lợi ích streaming.

## Top-K là một workload riêng

Giữ min-heap kích thước K là cách phổ biến để tìm Top-K trong stream, nhưng cần xác định tie policy, input type và output ordering. Xem bài [Heap và Top K](/blogs/algorithms/top-k-elements-heap) cho invariant, implementation PHP và edge cases. Nếu priority của item thay đổi sau khi insert, heap tiêu chuẩn không tự hỗ trợ efficient arbitrary update/delete; cần indexed heap hoặc cấu trúc khác.

Không nhầm priority queue của database/job broker với binary heap trong ứng dụng. Laravel queue backend, Redis sorted set hay SQL query có semantics/ordering riêng; bài này mô tả cấu trúc dữ liệu, không khẳng định framework dùng heap bên trong.
