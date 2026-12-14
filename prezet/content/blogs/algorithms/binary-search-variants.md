---
title: "Binary Search: Lower Bound, Upper Bound và miền đơn điệu"
excerpt: "Dùng invariant khoảng nửa mở để tìm biên trong dữ liệu có thứ tự, xử lý duplicate và tránh lỗi off-by-one trong PHP."
date: 2026-01-18
category: Algorithms
image: /prezet/img/ogimages/blogs-algorithms-binary-search-variants.webp
tags: [algorithms, binary-search, performance]
---

Binary search áp dụng khi predicate trên miền tìm kiếm có tính đơn điệu, không chỉ khi cần tìm một giá trị trong array đã sort. Với array tăng dần, predicate `$a[$i] < $target` đổi từ true sang false tối đa một lần; ta tìm ranh giới chuyển tiếp bằng O(log n) phép truy cập.

## Invariant khoảng nửa mở

Dùng khoảng `[lo, hi)` với `0 <= lo <= hi <= n`. Trong lower bound, mọi index trước `lo` đều `< target`; mọi index từ `hi` trở đi đều `>= target`. Mỗi vòng giảm khoảng còn tối đa một nửa; khi `lo === hi`, đó là insertion point đầu tiên không nhỏ hơn target.

```php
/** @param list<int> $values ascending */
function lowerBound(array $values, int $target): int
{
    $lo = 0;
    $hi = count($values);

    while ($lo < $hi) {
        $mid = $lo + intdiv($hi - $lo, 2);
        if ($values[$mid] < $target) {
            $lo = $mid + 1;
        } else {
            $hi = $mid;
        }
    }

    return $lo;
}

function upperBound(array $values, int $target): int
{
    $lo = 0;
    $hi = count($values);

    while ($lo < $hi) {
        $mid = $lo + intdiv($hi - $lo, 2);
        if ($values[$mid] <= $target) {
            $lo = $mid + 1;
        } else {
            $hi = $mid;
        }
    }

    return $lo;
}
```

Trên `[1, 2, 2, 2, 5]`, `lowerBound(2)` trả `1`, `upperBound(2)` trả `4`; range `[1, 4)` chứa mọi giá trị bằng 2. Exact search kiểm `lowerBound` còn trong bounds và bằng target. Insertion point cuối mảng hợp lệ bằng `n`, nên không được truy cập `$values[$n]`.

## Correctness, complexity và precondition

Với packed list có truy cập theo index O(1), thời gian O(log n), bộ nhớ phụ O(1). Nếu input chưa sorted, sort một lần tốn O(n log n); chỉ đáng làm khi có nhiều lần query trên cùng dữ liệu hoặc cần các lợi ích khác từ sort. Với linked list/iterator tuần tự, tìm `mid` không O(1), nên binary search có thể mất lợi thế.

Hàm trên giả định giá trị integer đồng kiểu, thứ tự tăng dần và input là list liên tiếp index từ 0. Trong production, kiểm precondition tại boundary hoặc giữ invariant ở nơi tạo dữ liệu; nếu cần custom ordering, dùng cùng comparator cho sorting và search. So sánh loose (`==`) có thể làm PHP ép kiểu dữ liệu và đổi semantics.

## Tìm trên đáp án đơn điệu

Biến thể phổ quát là tìm giá trị nhỏ nhất thỏa predicate `P(x)` khi P chuyển một chiều từ false sang true. Ví dụ tìm capacity nhỏ nhất đủ xử lý batch nếu “capacity x thì chạy được” kéo theo “mọi capacity lớn hơn cũng chạy được”. Cần xác định bounds có đáp án và predicate đơn điệu trước khi viết vòng lặp; nếu dữ liệu noisy/non-monotonic, binary search không hợp lệ.

## Checklist lỗi biên

- Mảng rỗng: cả hai bound trả `0`.
- Target nhỏ hơn mọi phần tử: bound trả `0`; lớn hơn mọi phần tử: trả `n`.
- Duplicate: lower/upper phải bao toàn bộ dải bằng nhau.
- Giữa hai phần tử: lower bound là vị trí insert ổn định.
- Mid tính bằng `lo + intdiv(hi - lo, 2)` tránh cộng hai endpoint trước khi chia.
- Test array chỉ một phần tử, mọi phần tử giống nhau và target không tồn tại.

Binary search không “tự động nhanh hơn” linear scan với mọi n: constant factor, locality và số lần query đều quan trọng. Dùng bound làm cấu trúc đúng trước, rồi benchmark workload thật nếu lựa chọn thuật toán đang nằm trên hot path.
