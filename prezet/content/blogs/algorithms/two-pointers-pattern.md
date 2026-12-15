---
title: "Two Pointers: chứng minh điều kiện dịch chuyển con trỏ"
excerpt: "Dùng hai vị trí để giảm tìm kiếm bậc hai khi thứ tự hoặc invariant cho phép loại bỏ candidate an toàn."
date: 2026-04-18
category: Algorithms
image: /prezet/img/ogimages/blogs-algorithms-two-pointers-pattern.webp
tags: [algorithms, arrays, two-pointers, complexity]
---

Two pointers là họ kỹ thuật, không phải một thuật toán duy nhất. Độ phức tạp O(n) chỉ đúng khi mỗi pointer tiến đơn điệu và mỗi bước loại được các candidate đã chứng minh không thể là đáp án. Điều kiện đó thường đến từ input sorted, partition hoặc invariant cửa sổ.

## Opposite ends trên mảng đã sort

Với `a` tăng dần và mục tiêu `T`, đặt `l=0`, `r=n-1`. Nếu `a[l]+a[r] < T`, mọi cặp `(l, j)` với `j <= r` cũng có tổng không lớn hơn giá trị vừa xét, nên `l` không thể ghép với candidate nào còn lại; tăng `l`. Nếu tổng lớn hơn T, mọi `(i, r)` với `i >= l` cũng quá lớn; giảm `r`.

```php
function findPair(array $values, int $target): ?array
{
    $left = 0;
    $right = count($values) - 1;

    while ($left < $right) {
        $sum = $values[$left] + $values[$right];
        if ($sum === $target) return [$left, $right];
        if ($sum < $target) $left++;
        else $right--;
    }

    return null;
}
```

Function đòi đầu vào integer array đã sort và tổng không overflow trong numeric domain của ứng dụng. Nếu cần index của input gốc, lưu cặp `(value, originalIndex)` trước khi sort. Nếu cần tất cả cặp với duplicate, một lần return không đủ; phải nhóm giá trị và định nghĩa output uniqueness.

## Same direction và read/write pointers

Với sorted array, read pointer duyệt input còn write pointer ghi vị trí compacted prefix, ví dụ loại duplicate tại chỗ. Với partition, một pointer tìm phần tử cần đổi chỗ từ trái, pointer kia từ phải. Với linked list, fast/slow pointers xử lý middle/cycle vì không có random access.

Không dùng two pointers khi chưa có invariant: trên mảng unsorted, quy tắc tăng/giảm theo tổng có thể loại mất đáp án; với số âm, điều kiện monotonicity thường không còn đúng cho subarray sum. Khi cần hash lookup trên unsorted data, dùng map; khi điều kiện là tổng/đếm prefix, dùng prefix sum/frequency map. Sort trước chỉ hợp lý nếu chi phí `O(n log n)` được bù bởi nhiều query hoặc yêu cầu khác.

Khi review lời giải, viết rõ mỗi nhánh loại bỏ tập candidate nào và chứng minh mỗi pointer tối đa đi qua n vị trí. Test duplicate, negative values, empty/singleton input, target ở biên và trường hợp không có đáp án.
