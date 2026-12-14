---
title: "PHP Internals & Function Building: Đi sâu vào Zend Engine"
description: "Khám phá cách PHP vận hành bên dưới lớp vỏ bọc, cấu trúc của Zend Engine, cách một hàm được thực thi và cách xây dựng các hàm core-like."
date: 2026-01-18
tags: [php, internals, zend-engine, c, performance, programming]
image: /prezet/img/ogimages/knowledge-php-internals-functions.webp
---

> Hiểu PHP internals giúp giải thích behavior, memory và performance; chỉ tối ưu sau khi đo trên đúng PHP version, SAPI và workload.

## Người mới bắt đầu (Beginner)

<details>
  <summary>Q1: Zend Engine là gì?</summary>

  **Trả lời:**
  Là "trái tim" của PHP, chịu trách nhiệm biên dịch (compile) mã nguồn PHP thành Opcode và thực thi chúng (execute) trên máy ảo (Virtual Machine).
</details>

<details>
  <summary>Q2: PHP được viết bằng ngôn ngữ gì?</summary>

  **Trả lời:**
  Phần lõi (Core) của PHP được viết bằng ngôn ngữ **C**. Đó là lý do tại sao nhiều hàm PHP có tên và hành vi giống hệt các hàm trong thư viện chuẩn của C.
</details>

<details>
  <summary>Q3: Opcode là gì?</summary>

  **Trả lời:**
  Viết tắt của "Operation Code". Là các chỉ thị máy mức thấp mà Zend VM có thể hiểu được. Mã PHP của bạn không chạy trực tiếp, nó được dịch sang Opcode trước khi chạy.
</details>

## Trung cấp (Intermediate)

<details>
  <summary>Q1: Giải thích cấu trúc của `zval`.</summary>

  **Trả lời:**
  `zval` là tagged value: phần dữ liệu và type tag mô tả giá trị mà biến PHP đang giữ. Với kiểu refcounted (string, array, object...), metadata refcount/GC nằm trong header của allocation được tham chiếu, không phải một refcount độc lập có trong mọi zval. Struct/layout cụ thể là chi tiết engine và thay đổi theo PHP version/build; không suy ra rằng mọi phép gán đều copy toàn bộ giá trị.
</details>

<details>
  <summary>Q2: Một lời gọi hàm (Function Call) diễn ra như thế nào bên dưới Zend Engine?</summary>

  **Trả lời:**
  PHP source được tokenize/parse/compile thành op array; OPcache có thể giữ bytecode đã compile giữa request tùy SAPI/config. Khi gọi, engine tạo call frame, resolve callable (nhiều symbol được resolve lúc compile, dynamic callable cần runtime lookup), kiểm tra/chuẩn bị argument theo signature rồi thực thi userland opcode hoặc internal handler. Kết quả/lỗi đi qua return/exception mechanism. Đây là mô hình khái niệm; không nên mô tả mọi call như lookup tên trong một bảng rồi nhảy thẳng đến opcode.
</details>

<details>
  <summary>Q3: Phân biệt User-land function và Internal function.</summary>

  **Trả lời:**
  - **User-land:** Hàm do bạn viết bằng PHP (ví dụ: `function mySum() { ... }`).
  - **Internal:** Function được cung cấp bởi core/extension, thường có handler C (ví dụ `strlen()`); userland function được compile thành opcode. Internal function không mặc định nhanh hơn: conversion/copy, callback userland, allocation và thuật toán có thể chi phối. Đo end-to-end workload; ưu tiên built-in khi semantics phù hợp, không thay readability bằng micro-optimization không đo được.
</details>

## Nâng cao (Advanced)

<details>
  <summary>Q1: Cơ chế "Symbol Table" hoạt động như thế nào?</summary>

  **Trả lời:**
  Global/dynamic variable access có thể đi qua symbol table, nhưng biến local thông thường được compiler gán compiled-variable (CV) slot trong call frame; đọc `$a` không đồng nghĩa luôn hash-lookup tên biến. `global`, variable variables, `extract()` và dynamic behavior có thể yêu cầu symbol-table semantics, làm tối ưu và reasoning khó hơn.
</details>

<details>
  <summary>Q2: Copy-on-write và interned strings trong PHP hoạt động khác nhau thế nào?</summary>

  **Trả lời:**
  Không phải mọi PHP string đều immutable/interned. PHP string có semantics value với copy-on-write; ghi vào một biến có thể tách buffer khi còn alias. Engine có interned strings cho một số identifier/literal tùy version/context, cho phép chia sẻ storage; lifetime có thể khác giữa request-local và persistent interned table. Không dựa vào pointer identity hoặc giả định mọi chuỗi chỉ có một bản.
</details>

<details>
  <summary>Q3: Tối ưu hóa Hash Table trong PHP internals.</summary>

  **Trả lời:**
  PHP array dùng Zend HashTable: ordered map hỗ trợ integer/string keys, có layout tối ưu dạng packed cho key liên tiếp và general hash layout khi cần. Lookup thường O(1) trung bình nhưng phụ thuộc collisions, resize và workload; iteration giữ thứ tự chèn theo semantics array. Tránh khẳng định một thuật toán hash/layout là bất biến giữa các PHP version/build; nếu cần internals chi tiết, đối chiếu source release đang chạy.
</details>

## Kiến trúc sư (Architect)

<details>
  <summary>Q1: Làm thế nào để viết một PHP Extension đơn giản bằng C?</summary>

  **Trả lời:**
  1. Định nghĩa `zend_function_entry` để khai báo hàm.
  2. Viết logic xử lý dùng macro `PHP_FUNCTION`.
  3. Sử dụng `ZEND_PARSE_PARAMETERS_START` để lấy input từ PHP.
  4. Build thành file `.so` (Linux) hoặc `.dll` (Windows) và nạp vào `php.ini`.
</details>

<details>
  <summary>Q2: Variadic parameters và `func_get_args()` khác nhau thế nào về contract và cost?</summary>

  **Trả lời:**
  Variadic parameter (`function f(...$args)`) cung cấp đối số dư dưới dạng array cho userland; `func_get_args()` cũng trả array đối số. Không nên khẳng định variadic tránh tạo mảng/copy hoặc luôn giảm overhead. Chọn variadic vì contract linh hoạt và type/named-argument semantics; benchmark nếu call path thực sự nóng.
</details>

## Câu hỏi Phỏng vấn (Interview Style)

<details>
  <summary>Q: Tại sao `count($array)` trong PHP lại có độ phức tạp O(1)?</summary>

  **Trả lời:**
  `count()` trên PHP array thường O(1) vì HashTable theo dõi số phần tử. Nhưng `count()` nhận `Countable` có thể gọi user code với cost bất kỳ; complexity claim phải gắn với loại input, không phải mọi lần gọi hàm.
</details>

<details>
  <summary>Q: "Reference counting" có nhược điểm gì? GC giải quyết nó như thế nào?</summary>

  **Trả lời:**
  Refcount thuần không thu hồi được cycle mà các node chỉ giữ tham chiếu lẫn nhau. PHP có cycle collector cho refcounted values; nó theo dõi candidate roots và phân tích reachability để thu hồi cycle không còn reachable, không phải quét "cụm độc lập với Symbol Table" theo mô tả đơn giản. GC cũng không tự giải phóng mọi external resource; dùng `finally`/resource lifecycle phù hợp.
</details>

## Mẹo và thủ thuật

- **Type declarations:** Dùng để diễn đạt contract và bắt lỗi sớm; không xem type hint là thủ thuật tăng tốc. `strict_types` chủ yếu ảnh hưởng scalar coercion tại call boundary, không biến PHP thành static typing.
- **References (`&`):** Dùng khi semantics alias/mutation cần thiết. Reference ảnh hưởng reasoning và có thể tương tác phức tạp với copy-on-write; không có quy tắc mọi reference đều chậm hoặc luôn vô hiệu hóa COW.
- **Performance:** Benchmark trên cùng PHP minor, OPcache/JIT/SAPI, input distribution và concurrency; microbenchmark riêng lẻ không dự đoán chắc production latency.
