---
title: "Quickselect: chọn order statistic mà không sort toàn mảng"
excerpt: "Dùng partition ba vùng để tìm phần tử thứ k; xác định indexing, duplicate semantics, expected cost và worst case."
date: 2026-04-18
category: Algorithms
image: /prezet/img/ogimages/blogs-algorithms-quick-select.webp
tags: [algorithms, selection, sorting, complexity]
---

Quickselect tìm phần tử có rank k theo thứ tự mà không cần sắp toàn bộ mảng. Mảng có thể bị mutate/partition nhưng kết quả trước/sau pivot không được bảo đảm sorted. Bài này định nghĩa k là 1-based từ nhỏ nhất; “k lớn nhất” tương ứng rank `n-k+1` nếu không có tie policy khác.

## Partition ba vùng

Partition thành `< pivot`, `== pivot`, `> pivot`. Nếu target index nằm ở vùng bằng pivot thì trả kết quả; nếu ở vùng còn lại, chỉ tiếp tục vùng đó. Ba vùng tránh suy giảm khi input có nhiều duplicate.

```php
/** @param list<int> $values */
function selectKthSmallest(array &$values, int $k): int
{
    $n = count($values);
    if (!array_is_list($values) || $k < 1 || $k > $n) {
        throw new InvalidArgumentException('Expected a non-empty list and valid k.');
    }
    foreach ($values as $value) {
        if (!is_int($value)) {
            throw new InvalidArgumentException('Values must be integers.');
        }
    }

    $target = $k - 1;
    $left = 0;
    $right = $n - 1;

    while ($left <= $right) {
        $pivot = $values[mt_rand($left, $right)];
        $lt = $left; $i = $left; $gt = $right;

        while ($i <= $gt) {
            if ($values[$i] < $pivot) {
                [$values[$lt], $values[$i]] = [$values[$i], $values[$lt]];
                $lt++; $i++;
            } elseif ($values[$i] > $pivot) {
                [$values[$i], $values[$gt]] = [$values[$gt], $values[$i]];
                $gt--;
            } else {
                $i++;
            }
        }

        if ($target < $lt) $right = $lt - 1;
        elseif ($target > $gt) $left = $gt + 1;
        else return $pivot;
    }

    throw new LogicException('Unreachable');
}
```

Contract của code là list liên tục gồm integer; validation O(n) cùng bậc với selection và ngăn lỗi key index/type. Đổi comparator và kiểu trả về nếu chọn object; với comparator không xác định thứ tự toàn phần, phải định nghĩa equality/tie semantics. Hàm mutate input; copy trước khi gọi nếu caller cần giữ nguyên thứ tự.

## Complexity và lựa chọn

Randomized pivot cho expected O(n) partition work, worst-case O(n²); memory phụ O(1) trong implementation iterative ngoài chi phí swap/runtime. Deterministic median-of-medians có worst-case O(n) nhưng constant/implementation complexity cao hơn. Introselect có thể fallback khi partition quá lệch.

Nếu cần top K phần tử đã sắp xếp, Quickselect tìm boundary rồi sort K phần tử với cost xấp xỉ O(n + k log k) expected; nếu chỉ cần stream top K, min-heap size K là O(n log k) và giữ K phần tử. Dùng library selection/sort khi semantics phù hợp; tự triển khai chỉ khi profile cho thấy giá trị đáng kể. Test k=1/n, duplicate toàn mảng, input sorted/reverse, random seed khác nhau và input rỗng.
