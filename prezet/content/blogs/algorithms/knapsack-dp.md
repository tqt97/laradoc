---
title: "0/1 Knapsack: Recurrence, loop direction và truy vết lựa chọn"
excerpt: "Tối đa hóa value dưới capacity với mỗi item dùng nhiều nhất một lần; phân biệt 0/1 với unbounded và hiểu chi phí pseudo-polynomial O(nW)."
date: 2026-04-18
category: Algorithms
image: /prezet/img/ogimages/blogs-algorithms-knapsack-dp.webp
tags: [algorithms, dynamic-programming, optimization]
---

Có n item, item i có weight `w[i]` và value `v[i]`; chọn subset sao cho tổng weight không vượt W và tổng value lớn nhất. Mỗi item chỉ chọn 0 hoặc 1 lần. Đây là 0/1 knapsack; nếu một item được dùng không giới hạn thì recurrence và thứ tự vòng lặp thay đổi.

## State hai chiều

Định nghĩa `dp[i][c]` là giá trị lớn nhất khi chỉ xét i item đầu tiên với capacity c. Với item i-1:

```text
dp[i][c] = dp[i - 1][c]                              nếu w[i-1] > c
dp[i][c] = max(dp[i - 1][c], v[i-1] + dp[i - 1][c - w[i-1]]) nếu w[i-1] <= c
```

Base `dp[0][c] = 0`: không có item thì value tối đa là 0. Time O(nW), space O(nW). W là giá trị số nguyên, nên đây là pseudo-polynomial: chi phí phụ thuộc độ lớn W chứ không chỉ số bit cần biểu diễn W.

## Nén một chiều cho giá trị tối ưu

Mỗi hàng chỉ phụ thuộc hàng trước, nên có thể giữ một mảng `dp[c]`. Duyệt capacity giảm để `dp[c - w]` vẫn là kết quả trước item hiện tại, không dùng lại item trong cùng lượt.

```php
function knapsack01(int $capacity, array $weights, array $values): int
{
    if ($capacity < 0 || !array_is_list($weights) || !array_is_list($values)
        || count($weights) !== count($values)) {
        throw new InvalidArgumentException('Invalid capacity or item arrays.');
    }

    $dp = array_fill(0, $capacity + 1, 0);
    $zeroWeightBonus = 0;

    foreach ($weights as $i => $weight) {
        if (!is_int($weight) || $weight < 0 || !is_int($values[$i])) {
            throw new InvalidArgumentException('Weights must be non-negative integers; values must be integers.');
        }
        $value = $values[$i];

        if ($weight === 0) {
            $zeroWeightBonus += max(0, $value); // item miễn phí chỉ chọn tối đa một lần
            continue;
        }

        for ($c = $capacity; $c >= $weight; $c--) {
            $dp[$c] = max($dp[$c], $value + $dp[$c - $weight]);
        }
    }

    return $dp[$capacity] + $zeroWeightBonus;
}
```

Hàm trả optimal value, không truy vết item nào được chọn. Giá trị âm được phép nhưng thường bị bỏ qua; item weight 0 với value dương được cộng đúng một lần. Space giảm còn O(W), còn time vẫn O(nW). Trước khi chạy, giới hạn W/n để không cấp mảng vượt memory budget.

## Vì sao chiều vòng lặp quan trọng

Với item weight 3, value 5 và capacity 6:

- Duyệt giảm trong 0/1 DP chỉ thêm item một lần, nên value tại 6 tối đa 5.
- Duyệt tăng có thể đọc `dp[3]` vừa cập nhật trong cùng item và tạo value 10 — đó là unbounded knapsack.

Đây là lỗi rất phổ biến khi nén state. Nếu đổi thứ tự vòng lặp, hãy chứng minh mỗi transition đọc phiên bản state nào.

## Truy vết nghiệm và biến thể

Nếu cần subset, lưu decision theo từng item/capacity (O(nW) space), hoặc dùng checkpoint/divide-and-conquer để trade memory với thời gian. Kiểm reconstructed list: mỗi index tối đa một lần, tổng weight ≤ W và tổng value bằng optimum.

Nếu weight là số thực, scale sang integer chỉ khi độ chính xác/đơn vị có ý nghĩa và không làm W phình quá mức; nếu không, cần cách tối ưu/xấp xỉ khác. Với W rất lớn, xem meet-in-the-middle cho n nhỏ, branch-and-bound, approximation scheme hoặc solver tối ưu tuyến tính tùy yêu cầu chính xác. DP không làm bài toán tổng quát trở thành polynomial theo input bit-length.

## Oracle nhỏ để kiểm chứng

Với n nhỏ, duyệt toàn bộ `2^n` subset rồi so với DP. Bao gồm mảng item rỗng, capacity 0, weight 0, item nặng hơn W, value âm, weight trùng, capacity đúng bằng tổng weight và arrays độ dài khác nhau. Đối chiếu cả optimum lẫn subset khi có reconstruction.
