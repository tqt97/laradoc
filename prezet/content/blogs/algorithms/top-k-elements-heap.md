---
title: "Heap và Top K: Giữ thứ hạng tốt nhất khi dữ liệu lớn"
excerpt: "Dùng min-heap kích thước K để tìm K giá trị lớn nhất trong stream, hiểu invariant, tie-breaker và lúc database sort phù hợp hơn."
date: 2026-04-18
category: Algorithms
image: /prezet/img/ogimages/blogs-algorithms-top-k-elements-heap.webp
tags: [algorithms, heap, performance, optimization]
---

## Hợp đồng bài toán

Tìm K record lớn nhất trong N phần tử chưa sắp xếp. Sort toàn bộ tốn O(N log N), còn min-heap có kích thước tối đa K tốn O(N log K) thời gian và O(K) bộ nhớ phụ. Khi K gần N, heap có thể không lợi; khi nguồn đã có index/order hoặc dữ liệu phân tán, database/streaming aggregation có thể phù hợp hơn.

## Invariant của min-heap

Giữ đúng K phần tử lớn nhất đã thấy. Root là nhỏ nhất trong K phần tử đang giữ, nên nó là ngưỡng bị loại. Khi gặp x lớn hơn root, thay root bằng x và sift down. Sau mỗi prefix input, heap chứa Top K của prefix đó. Đây là invariant giúp kiểm chứng implementation.

```php
function topKLargest(iterable $values, int $k): array
{
    if ($k < 0) {
        throw new InvalidArgumentException('$k must be non-negative.');
    }
    if ($k === 0) {
        return [];
    }

    $heap = new SplMinHeap();
    foreach ($values as $value) {
        if ($heap->count() < $k) {
            $heap->insert($value);
        } elseif ($value > $heap->top()) {
            $heap->extract();
            $heap->insert($value);
        }
    }

    $result = iterator_to_array($heap, false);
    rsort($result, SORT_NUMERIC);
    return $result;
}
```

Đoạn code giả định phần tử là số có thứ tự numeric. Với record, định nghĩa comparator trên score và tie-breaker ổn định; không so sánh object tùy tiện rồi ngầm dựa vào thứ tự property. Nếu nhiều record cùng score tại ranh giới K, quyết định contract là giữ đủ K hay giữ toàn bộ đồng hạng. Code trên trả đúng tối đa K phần tử.

## Edge cases và chi phí thật

- `k = 0` trả rỗng; `k > N` trả toàn bộ input đã sort.
- Dữ liệu trùng vẫn được giữ như các phần tử riêng. Nếu cần unique entity, deduplicate theo ID trước hoặc trong pipeline, có chi phí bộ nhớ riêng.
- Tie-breaker nên xác định thứ tự lặp lại, ví dụ score giảm dần rồi ID tăng dần.
- Heap cần so sánh O(log K) cho mỗi phần tử sau khi đầy; kết quả cuối không tự được sort nên cần bước sort O(K log K) nếu API cần thứ tự.
- Đọc stream giúp không phải giữ N phần tử, nhưng nguồn có thể đã materialize toàn bộ trước khi truyền vào hàm.

`SplMinHeap` là cấu trúc có sẵn; không nên khẳng định nó “luôn nhanh nhất” hoặc viết benchmark chỉ với một kích thước. So sánh với `sort()`/`usort()` trên phân phối N, K và kiểu record thực tế, bao gồm chi phí cấp phát, comparator và kết quả đầu ra.
