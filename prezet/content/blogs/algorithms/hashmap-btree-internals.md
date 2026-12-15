---
title: "Hash Map và B-Tree: lookup, range scan và locality"
excerpt: "So sánh cấu trúc tra cứu trong RAM với index database; phân biệt expected complexity, range semantics và chi phí I/O."
date: 2026-04-18
category: Algorithms
image: /prezet/img/ogimages/blogs-algorithms-hashmap-btree-internals.webp
tags: [algorithms, database, data-structures, indexing]
---

Hash map và B-Tree tối ưu cho access pattern khác nhau. Hash map ánh xạ key qua hash function vào bucket, hỗ trợ equality lookup expected O(1) dưới giả định phân bố/collision phù hợp; collision handling, resizing và memory overhead vẫn có chi phí. Hashing không giữ thứ tự nên không hỗ trợ range scan theo key.

B-Tree/B+Tree giữ key có thứ tự trong node nhiều nhánh, giảm chiều cao và số page I/O; lookup/range thường O(log n) theo số node, nhưng DB performance phụ thuộc buffer pool, page size, selectivity, row width và query plan. Leaf linkage ở B+Tree hỗ trợ range scan tuần tự. Không quy đổi O(log n) trực tiếp thành số lần đọc disk cố định; cache residency và implementation làm thay đổi số I/O thực tế.

## Ứng dụng: Two Sum với hash map

Cho mảng chưa sort, duyệt một lần và lưu `value → index` đã thấy. Với mỗi x, tra `target-x` trước khi thêm x để không dùng cùng một phần tử hai lần:

```php
function twoSum(array $values, int $target): ?array
{
    $seen = [];
    foreach ($values as $index => $value) {
        $needed = $target - $value;
        if (array_key_exists($needed, $seen)) {
            return [$seen[$needed], $index];
        }
        $seen[$value] = $index;
    }
    return null;
}
```

Expected O(n) time, O(n) extra space. PHP key coercion có thể làm value types đụng nhau; ví dụ này giả định input integer. Nếu giữ duplicate cần index đầu tiên, không ghi đè map; nếu yêu cầu tất cả cặp, cần định nghĩa duplicate/output semantics riêng. Với input sorted, two pointers có thể giảm extra space xuống O(1), nhưng không trả index gốc nếu không lưu mapping khi sort.

## Chọn cấu trúc theo truy vấn

- Equality lookup một key trong RAM: hash map/set.
- Range predicate, ordered pagination, min/max hoặc prefix scan: B-Tree/index có thứ tự.
- Database composite index: cột leading và thứ tự sort quyết định query nào tận dụng được; index tăng write/storage cost.
- Bộ nhớ hạn chế hoặc dataset vượt RAM: cân nhắc disk-backed index/DB thay vì PHP associative array.

Hash map expected O(1) không đồng nghĩa mọi key access đều nhanh hơn B-Tree; workload, cache locality và allocation quan trọng. Khi chọn index, đọc execution plan và đo actual rows/I/O thay vì chỉ nhìn Big-O.
