---
title: "Sliding Window: invariant cho đoạn liên tiếp và giới hạn áp dụng"
excerpt: "Tối ưu bài toán subarray bằng state cửa sổ; phân biệt fixed window với variable window và điều kiện monotonicity."
date: 2026-04-18
category: Algorithms
image: /prezet/img/ogimages/blogs-algorithms-sliding-window-pattern.webp
tags: [algorithms, arrays, sliding-window, complexity]
---

Sliding window duy trì thông tin của một đoạn liên tiếp `[left, right]` khi biên dịch chuyển. Tối ưu từ O(nk) xuống O(n) khi state có thể cập nhật bằng cách thêm phần tử mới và bỏ phần tử cũ trong O(1), đồng thời mỗi pointer chỉ tiến tối đa n lần.

## Fixed-size window

Với window dài k, khởi tạo aggregate cho `[0,k)`, sau đó mỗi bước bỏ `a[i-k]`, thêm `a[i]`. Thời gian O(n), bộ nhớ phụ O(1) cho sum; tránh gọi `array_slice` lặp lại vì nó tạo bản sao và có thể đưa complexity/memory lên cao.

```php
function maxWindowSum(array $values, int $k): ?int
{
    $n = count($values);
    if ($k <= 0 || $k > $n) return null;

    $sum = 0;
    for ($i = 0; $i < $k; $i++) $sum += $values[$i];
    $best = $sum;

    for ($right = $k; $right < $n; $right++) {
        $sum += $values[$right] - $values[$right - $k];
        $best = max($best, $sum);
    }

    return $best;
}
```

Code hỗ trợ số âm vì window có size cố định; `null` biểu thị input k không hợp lệ. Với integer có thể overflow theo nền tảng/domain, chọn numeric representation phù hợp.

## Variable window và monotonicity

Mẫu co giãn thường mở rộng `right`, rồi tăng `left` khi constraint bị vi phạm hoặc khi có thể rút ngắn mà vẫn thỏa mãn. Nó áp dụng khi việc loại phần tử bên trái có tác động đơn điệu để không bỏ mất nghiệm tối ưu. Ví dụ minimum-length subarray có sum ≥ S chỉ dùng quy tắc sum tăng khi mở rộng và giảm khi thu hẹp nếu các giá trị không âm.

Với số âm, thêm phần tử có thể làm sum giảm; điều kiện không còn monotonic và thuật toán hai con trỏ có thể sai. Khi đó cân nhắc prefix sum + monotonic deque hoặc cấu trúc khác theo yêu cầu. Tương tự, “distinct count ≤ K” cần frequency map và số lần xuất hiện để bỏ giá trị khỏi set đúng lúc.

Sliding window hợp với subarray/substring liên tiếp, không phải tập con tùy ý. Xác định invariant (sum, frequency, distinct count, max/min), thời điểm cập nhật đáp án và điều kiện dịch từng biên. Kiểm empty input, k=0, k>n, duplicate, negative values và điều kiện không bao giờ thỏa mãn.
