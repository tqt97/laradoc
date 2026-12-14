---
title: "Value vs Reference: Bí mật Copy-On-Write"
excerpt: "Hiểu cách PHP tối ưu bộ nhớ bằng cách 'chia sẻ' dữ liệu và khi nào thì việc copy thực sự xảy ra."
date: 2026-04-18
category: PHP
image: /prezet/img/ogimages/blogs-php-value-vs-reference-cow.webp
tags: [php, internals, memory, optimization]
---

## Ngữ nghĩa giá trị không có nghĩa là copy ngay

Mặc định, phép gán và truyền tham số có ngữ nghĩa value: caller không nên quan sát thay đổi local như một mutation ngầm lên binding của caller. Để tránh copy mảng lớn không cần thiết, PHP có thể chia sẻ storage nội bộ cho đến khi một phía ghi — Copy-on-Write (COW). COW là chi tiết tối ưu của runtime, không phải hợp đồng rằng mọi giá trị đều được copy hoặc không copy tại một thời điểm cố định.

```php
function addFlag(array $options): array
{
    $options['enabled'] = true;
    return $options;
}

$original = ['limit' => 50];
$updated = addFlag($original);
// $original không có 'enabled'; $updated có.
```

Sửa nested array có thể khiến runtime copy các cấu trúc liên quan theo cách triển khai; không nên dựa vào số byte chính xác nếu chưa đo trên PHP version, extension và shape dữ liệu tương ứng. Object có semantics khác: biến thường giữ object handle; truyền object vào hàm không tạo một bản sao sâu của object. Thay property có thể được quan sát qua các handle cùng object.

## Reference `&` là semantics, không phải tối ưu hóa

Reference nối các variable name để chúng cùng truy cập một giá trị. Dùng nó khi hợp đồng thật sự cần output qua tham số hoặc alias có chủ đích, không chỉ để “tránh copy”. Với array COW, pass-by-value thường tránh copy nếu hàm chỉ đọc; truyền reference làm API có side effect và tối ưu phụ thuộc implementation. Chọn semantics rõ trước, rồi benchmark nếu đường nóng có bằng chứng.

```php
function normalizeInPlace(array &$values): void
{
    foreach ($values as &$value) {
        $value = trim($value);
    }
    unset($value); // không để loop variable còn alias phần tử cuối
}
```

`unset($value)` trong ví dụ xử lý alias của loop variable; nó không phải lời khuyên chung phải unset mọi mảng. Thường dễ kiểm thử hơn nếu hàm trả kết quả mới, nhất là khi caller cần giữ input ban đầu.

## Cách đo thay vì đoán

Benchmark riêng các tình huống: hàm chỉ đọc array, sửa một phần tử, copy nested array và mutate object. Dùng input đủ lớn nhưng đại diện, chạy nhiều vòng, quan sát thời gian cùng peak memory, và tránh trộn autoload/IO vào phép đo. Microbenchmark không chứng minh lợi ích production nếu dữ liệu thật nhỏ hơn hoặc allocator/opcache khác.

Quy tắc review: hỏi “caller có cần thấy mutation không?” trước khi hỏi “có tiết kiệm RAM không?”. Dùng value semantics làm mặc định dễ suy luận; chỉ dùng reference khi contract và test nêu rõ biến nào bị thay đổi.
