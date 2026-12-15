---
title: "KMP: failure function và tìm pattern tuyến tính"
excerpt: "Xây prefix/failure table để không quét lại text; xác định byte semantics, overlap và contract với pattern rỗng."
date: 2026-04-18
category: Algorithms
image: /prezet/img/ogimages/blogs-algorithms-kmp-string-search.webp
tags: [algorithms, strings, search, kmp]
---

Knuth–Morris–Pratt tìm pattern P trong text T bằng cách giữ lại thông tin prefix đã khớp sau mismatch. `lps[i]` là độ dài prefix dài nhất của `P[0..i]` cũng là suffix kết thúc tại i, nhưng không bằng toàn bộ `P[0..i]`. Sau mismatch, dịch pattern dựa trên `lps[j-1]` thay vì đưa text index lùi lại.

## Failure table và search

Với pattern `ababaca`, LPS là `[0, 0, 1, 2, 3, 0, 1]`. Tại prefix `ababa`, prefix dài nhất cũng là suffix là `aba`, độ dài 3. Nếu ký tự kế tiếp mismatch, giữ lại độ dài 3 thay vì quay về đầu pattern. Text index giữ nguyên để so ký tự hiện tại với vị trí mới trong pattern; điều này không bỏ candidate overlap.

```php
function buildLps(string $pattern): array
{
    $m = strlen($pattern);
    $lps = array_fill(0, $m, 0);
    $length = 0;

    for ($i = 1; $i < $m;) {
        if ($pattern[$i] === $pattern[$length]) {
            $lps[$i++] = ++$length;
        } elseif ($length > 0) {
            $length = $lps[$length - 1];
        } else {
            $lps[$i++] = 0;
        }
    }
    return $lps;
}

function kmpIndexOf(string $text, string $pattern): int
{
    $n = strlen($text); $m = strlen($pattern);
    if ($m === 0) return 0;

    $lps = buildLps($pattern);
    $i = 0; $j = 0;
    while ($i < $n) {
        if ($text[$i] === $pattern[$j]) { $i++; $j++; }
        if ($j === $m) return $i - $j;
        if ($i < $n && $text[$i] !== $pattern[$j]) {
            if ($j > 0) $j = $lps[$j - 1];
            else $i++;
        }
    }
    return -1;
}
```

Trong search, `i` không giảm; khi mismatch, `j` fallback đến prefix ngắn hơn đã biết có thể khớp suffix hiện tại. Mỗi fallback giảm `j` và mỗi match tăng `i`, nên search tuyến tính O(n), không phải O(nm). Preprocessing O(m), tổng O(n+m), space O(m). Hàm trả offset byte vì PHP `strlen` và string offset thao tác byte; với UTF-8 cần định nghĩa Unicode code point/grapheme semantics và dùng cách xử lý phù hợp. Nếu chỉ cần tìm một lần trong chuỗi thường, `strpos` thường dễ đọc và runtime đã tối ưu.

## Overlap và kiểm thử

Nếu cần tất cả match, sau khi thấy `j === m`, ghi nhận offset `i - m`, đặt `j = lps[$j - 1]` rồi tiếp tục thay vì return. Không reset `j = 0`: với pattern `aba` trong text `ababa`, hai match bắt đầu ở byte 0 và 2, chồng lấp tại `a` cuối/đầu. Pattern rỗng cần contract riêng vì nó khớp tại mọi boundary và có thể tạo `n+1` offsets.

Xác định contract với pattern rỗng (ví dụ offset 0 như code), text rỗng, pattern dài hơn text và case sensitivity. Test lặp ký tự (`aaaaab`), overlap (`aba` trong `ababa`), mismatch ở đầu/giữa/cuối và byte UTF-8 để người dùng không nhầm byte index với ký tự.
