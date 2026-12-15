---
title: "PHP Array: complexity, key semantics và tối ưu có đo lường"
excerpt: "Hiểu PHP array như ordered map, so sánh lookup/scan, type coercion và chi phí bộ nhớ trước khi đổi thuật toán."
date: 2026-04-18
category: Algorithms
image: /prezet/img/ogimages/blogs-algorithms-php-array-optimization.webp
tags: [algorithms, php, arrays, performance]
---

PHP `array` là ordered map dùng hash-table semantics, không phải vector thuần không metadata. Truy cập theo key thường expected O(1); tìm value bằng `in_array` là O(n). Thời gian/bộ nhớ thực tế phụ thuộc PHP version, key/value type, load factor và allocation; không biến expected complexity thành cam kết latency.

## Đổi membership scan thành set lookup

```php
$allowedIds = array_fill_keys($ids, true);

foreach ($records as $record) {
    if (isset($allowedIds[$record['id']])) {
        // xử lý record thuộc tập id cần thiết
    }
}
```

Xây set O(n) expected rồi lookup từng record O(1) expected; tổng O(n+m), đổi lại bộ nhớ O(n). Dùng `array_fill_keys` nếu set membership là ý định. `array_flip` chỉ nhận int/string values và có thể làm mất thông tin khi key collision/coercion; duplicate value bị coalesce. Không dùng nếu cần giữ multiplicity hoặc so sánh strict type.

`in_array($needle, $haystack, true)` bảo toàn strict equality nhưng tuyến tính. Với mảng nhỏ hoặc một lần kiểm tra, scan có thể nhanh và ít memory hơn việc dựng set. Nếu có nhiều query trên cùng tập lớn, amortize chi phí tạo map mới đáng kể.

## Các built-in không có một complexity chung

Không suy ra complexity của `array_unique`, `array_intersect`, `sort` hoặc callback từ tên hàm hay cấu trúc bên trong PHP. Semantics phụ thuộc flags, comparator, type juggling và implementation phiên bản. `array_unique` giữ key theo behavior của hàm; `array_intersect` dùng so sánh value theo contract của nó, không tương đương set strict tùy ý. Đọc manual/source cho runtime mục tiêu và benchmark với dữ liệu có phân bố giống production.

Để so sánh, ghi PHP version, OPcache/JIT, input size/type, duplicate ratio, warmup và peak RSS. Benchmark tách construction cost khỏi lookup phase; tránh `microtime` một lượt trên array nhỏ. PHP arrays tiện lợi nhưng associative map có overhead lớn trên mỗi entry; dataset lớn có thể cần generator/stream, database join/index hoặc extension structure thay vì thêm một map nữa.

Chọn đổi thuật toán khi chứng minh bottleneck nằm ở lookup lặp. Test key dạng số-string, `0`, `"0"`, null/false, duplicates và strict comparison để đảm bảo tối ưu không đổi kết quả.
