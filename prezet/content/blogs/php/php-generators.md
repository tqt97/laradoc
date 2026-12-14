---
title: "PHP Generators: Lazy iteration, backpressure và resource lifecycle"
excerpt: "Dùng yield để tạo iterable một lần theo nhu cầu, phân biệt giảm allocation với streaming thật và quản lý file/DB resource an toàn."
date: 2026-04-18
category: PHP
image: /prezet/img/ogimages/blogs-php-php-generators.webp
tags: [php, performance, memory-management, generators, big-data]
---

Generator function trả về `Generator` khi được gọi; thân hàm thực thi đến `yield` khi consumer yêu cầu phần tử. Runtime giữ execution state và tiếp tục từ vị trí yield ở lần resume sau. Điều này cho phép tạo iterable lazy, nhưng memory không mặc định “bằng đúng một phần tử”: producer, consumer, captured values và I/O driver vẫn có thể buffer.

## Streaming file với cleanup

```php
function lines(string $path): Generator
{
    $handle = fopen($path, 'rb');
    if ($handle === false) {
        throw new RuntimeException("Cannot open file: $path");
    }

    try {
        while (($line = fgets($handle)) !== false) {
            yield rtrim($line, "\r\n");
        }
    } finally {
        fclose($handle);
    }
}

foreach (lines('/var/log/app.log') as $line) {
    processLine($line);
}
```

Execution lazy có nghĩa file được mở khi iteration bắt đầu, không nhất thiết lúc function được gọi. `finally` chạy khi generator kết thúc bình thường hoặc bị đóng/unwound; consumer giữ generator không dùng có thể giữ resource lâu hơn. Dùng `break`/exception theo lifecycle rõ và tránh lưu generator vô thời hạn.

## `yield from`, key và return value

`yield $key => $value` tạo key cho iterator; duplicate keys có thể overwrite nếu consumer materialize thành associative array. `yield from $iterable` delegate các giá trị từ iterable khác và có thể nhận return value của generator con. Generator có thể `return $summary`, đọc sau khi iteration hoàn tất qua `getReturn()`; gọi trước completion hoặc resume sau close là sai lifecycle.

Generator thường là one-pass. Nếu cần lặp lại nhiều lần, materialize có chủ đích hoặc cung cấp factory tạo iterator mới. Không gọi `iterator_to_array()` rồi kỳ vọng vẫn tiết kiệm RAM: thao tác đó materialize toàn bộ.

## Lazy không đồng nghĩa database streaming

```php
foreach (User::query()->orderBy('id')->cursor() as $user) {
    exportUser($user);
}
```

Eloquent/DBAL có thể yield model từng lượt nhưng PDO driver/config có thể buffer result set trong native memory; một query khổng lồ cũng giữ cursor/connection và snapshot transaction lâu. Kiểm driver, buffering mode và đo RSS/peak memory. `chunkById`/`lazyById` tạo nhiều bounded queries và phù hợp khi bảng thay đổi đồng thời, nhưng cần khóa sort key ổn định và điều kiện id không bị cập nhật làm record nhảy/chạy lặp. OFFSET chunk có thể chậm dần hoặc bỏ/lặp dữ liệu khi tập thay đổi.

## Backpressure và lỗi một phần

Generator pull-based: consumer điều khiển tốc độ request phần tử tiếp theo; nếu consumer gọi API từ xa chậm, producer tự chậm theo. Nhưng side effect trước lỗi vẫn đã xảy ra. Export stream ra HTTP/file cần quyết định response partial có được chấp nhận không, flush/timeout ra sao và có thể retry từ checkpoint nào.

Test empty source, exception giữa iteration, early break, resource close và digest đầu ra. So với array, memory thường thấp hơn khi consumer xử lý từng phần tử và không giữ reference; đo cả allocation PHP lẫn memory native của extension/driver.
