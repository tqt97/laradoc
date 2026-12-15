---
title: "Subarray Sum Equals K: prefix frequency và vì sao sliding window sai"
excerpt: "Đếm đoạn liên tiếp có tổng K trong O(n) bằng prefix sum; xử lý đúng số âm, prefix trùng và biến thể trả vị trí."
date: 2026-04-18
category: Algorithms
image: /prezet/img/ogimages/blogs-algorithms-subarray-sum-k.webp
tags: [algorithms, prefix-sum, hashmap, arrays]
---

Với prefix sum `P[j]` là tổng `a[0..j)`, đoạn `[i,j)` có tổng K khi `P[j] - P[i] = K`, tương đương `P[i] = P[j] - K`. Khi duyệt từ trái sang phải, map tần suất prefix đã gặp cho phép đếm mọi điểm bắt đầu hợp lệ trong average O(1) mỗi phần tử.

```php
/** @param array<array-key, int> $values */
function countSubarraysWithSum(array $values, int $target): int
{
    $frequency = [0 => 1]; // prefix rỗng trước index 0
    $prefix = 0;
    $count = 0;

    foreach ($values as $value) {
        if (!is_int($value)) {
            throw new InvalidArgumentException('Values must be integers.');
        }
        if (($value > 0 && $prefix > PHP_INT_MAX - $value)
            || ($value < 0 && $prefix < PHP_INT_MIN - $value)) {
            throw new OverflowException('Prefix sum exceeds the integer range.');
        }
        $prefix += $value;
        $needed = $prefix - $target;
        $matches = is_int($needed) ? ($frequency[$needed] ?? 0) : 0;
        if ($matches > 0 && $count > PHP_INT_MAX - $matches) {
            throw new OverflowException('Subarray count exceeds the integer range.');
        }
        $count += $matches;
        $frequency[$prefix] = ($frequency[$prefix] ?? 0) + 1;
    }

    return $count;
}
```

Prefix rỗng với tần suất 1 đếm đoạn bắt đầu từ index 0. Phải query `prefix - target` trước khi tăng tần suất prefix hiện tại; nếu đảo thứ tự và target=0, có thể đếm đoạn rỗng. Prefix lặp nhiều lần phải giữ frequency chứ không chỉ một index.

## Vì sao không dùng sliding window tổng quát

Sliding window co trái khi tổng vượt ngưỡng chỉ có tính đơn điệu nếu phần tử không âm. Khi có số âm, bỏ phần tử có thể làm tổng tăng, nên quy tắc đó mất tính đúng. Prefix sum + hash frequency vẫn xử lý số âm vì dựa trên đẳng thức, không dựa trên monotonicity. Bài [Sliding Window](/blogs/algorithms/sliding-window-pattern) phân biệt điều kiện monotonicity của các biến thể cửa sổ.

Độ phức tạp expected O(n) thời gian và O(u) bộ nhớ với u prefix sum phân biệt; worst-case hash behavior phụ thuộc runtime. Nếu chỉ cần kiểm tra có đoạn hay không hoặc cần longest/shortest interval, lưu prefix đầu tiên/last index theo đúng mục tiêu thay vì frequency. Nếu cần trả toàn bộ đoạn, số output có thể O(n²), nên không thể hứa thuật toán O(n) tổng thể.

Code nhận integer values để prefix sum làm key số nguyên chính xác; nó ném `OverflowException` nếu prefix vượt miền integer. Tổng số đoạn cũng phải nằm trong miền integer của PHP; nếu bài toán có thể vượt giới hạn, dùng big integer hoặc biểu diễn kết quả khác. Associative array có semantics key coercion và chi phí bộ nhớ cao hơn hash map primitive tối giản. Test mảng rỗng, toàn số 0, target 0, số âm, prefix trùng và dữ liệu sát giới hạn integer.
