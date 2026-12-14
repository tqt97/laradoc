---
title: "Garbage Collection trong PHP: Cơ chế dọn rác giúp server 'sống sót'"
excerpt: "Tìm hiểu sâu về Reference Counting, Cyclic References và cách Garbage Collector của PHP giải phóng bộ nhớ để ngăn chặn lỗi Memory Limit Exceeded."
date: 2026-04-18
category: PHP
image: /prezet/img/ogimages/blogs-php-garbage-collection-deep-dive.webp
tags: [php, internals, zend-engine, memory-management, performance]
---

Bạn đã bao giờ gặp lỗi `Allowed memory size exhausted`? Nguyên nhân thường là do biến của bạn chiếm dụng quá nhiều RAM và không được giải phóng kịp thời. Hiểu về **Garbage Collection (GC)** giúp bạn viết code tiết kiệm tài nguyên đến từng byte.

## 1. Request lifetime, refcount và memory manager

PHP giải phóng nhiều giá trị được quản lý bằng reference counting khi không còn reference sống. `unset($x)` bỏ binding của tên biến; nó không đảm bảo toàn bộ allocation được trả ngay cho hệ điều hành, vì Zend Memory Manager có thể giữ vùng nhớ để tái sử dụng trong process. Các kiểu scalar không phải mọi loại đều có cùng metadata/lifetime; refcount áp dụng cho những giá trị refcounted như string, array và object tùy implementation.

```php
$a = ['payload' => str_repeat('x', 1_000_000)];
$b = $a;          // COW: chưa nhất thiết copy toàn bộ array
unset($a);        // bỏ một reference; $b vẫn giữ dữ liệu
unset($b);        // dữ liệu có thể được giải phóng khỏi allocator
```

Trong PHP-FPM, request shutdown thường kết thúc vòng đời phần lớn request state. Với worker dài hạn, vòng lặp xử lý nhiều job trong cùng process nên reference còn sót, static cache không giới hạn, listener tích lũy hoặc object graph sống lâu có thể làm memory baseline tăng qua từng job. Không nên quy mọi memory growth cho GC.

## 2. Vì sao chu trình không được dọn bằng refcount đơn thuần

Nếu object A giữ B và B giữ A, sau khi bỏ các biến bên ngoài, mỗi object vẫn có reference từ object kia. Refcount không về 0 dù cả đồ thị không còn reachable từ root. PHP có cycle collector để phát hiện các chu trình rác trong tập giá trị có thể chứa cycle.

Collector dùng cơ chế trial deletion trên các candidate roots để phân biệt các node còn được tham chiếu từ bên ngoài với đồ thị chỉ tự tham chiếu. Đây không phải việc quét toàn bộ heap sau mỗi phép gán, cũng không nên mô tả bằng một ngưỡng buffer cố định áp dụng cho mọi phiên bản/cấu hình. Chi phí và thống kê phụ thuộc phiên bản PHP và workload.

```php
final class Node
{
    public ?Node $next = null;
}

$a = new Node();
$b = new Node();
$a->next = $b;
$b->next = $a;
unset($a, $b); // chu trình không reachable; collector có thể thu gom
```

Chu trình còn được giữ bởi một root sống, chẳng hạn static registry, không phải rác để collector thu. Hủy liên kết bằng `unset()` hoặc tháo subscriber ở đúng ranh giới vòng đời có thể quan trọng hơn ép chạy GC.

## 3. Chẩn đoán worker tăng bộ nhớ

Đo `memory_get_usage()` và `memory_get_peak_usage()` quanh từng job, ghi baseline sau khi job hoàn tất và quan sát qua cùng loại workload. Đọc thêm queue size, payload size và số đối tượng được giữ; peak cao do một job hợp lệ khác với baseline tăng đều. Phân biệt allocator giữ memory để tái sử dụng với live object leak bằng cách so sánh nhiều chu kỳ và heap/profiler phù hợp.

Kiểm các root dài hạn: static property, singleton trong container, callback/listener, cache không có giới hạn, closure lưu job context và buffer tích lũy. Dùng `gc_status()`/`gc_collect_cycles()` như công cụ quan sát có chủ đích, không gọi `gc_collect_cycles()` sau mỗi iteration như một biện pháp mặc định. `gc_disable()` có thể giảm một ít overhead trong workload đo được nhưng làm chu trình rác tồn tại lâu hơn; không bật chỉ dựa trên suy đoán.

## 4. Quy trình xử lý an toàn

1. Tạo benchmark/job đại diện và đo baseline, peak, thời lượng qua nhiều iteration.
2. Xác định dữ liệu nào cần sống qua job. Giới hạn cache/buffer và tháo listener theo lifecycle.
3. Giải phóng reference lớn sau khi xử lý nếu còn cần trong cùng process; `unset()` không phải lệnh trả RAM cho OS.
4. Nếu một job hợp lệ có đỉnh bộ nhớ cao, giảm batch hoặc chia nhỏ payload; cấu hình worker recycling là containment, không thay thế việc tìm root.
5. Thêm ngưỡng vận hành và tái hiện với phiên bản PHP/extension giống production.

Tắt GC toàn cục hoặc đặt `memory_limit` lớn hơn không sửa ownership sai. Thay đổi GC chỉ đáng giữ khi profiler chứng minh lợi ích và phép đo xác nhận chu trình không gây tăng bộ nhớ trong thời gian sống thực tế của process.
