---
title: "PHP Closures: Capture, scope binding và lifecycle của callback"
excerpt: "Phân biệt value/reference capture, arrow function và bound scope; tránh callback giữ state hoặc resource lâu hơn dự kiến."
date: 2026-04-18
category: PHP
image: /prezet/img/ogimages/blogs-php-php-advanced-closure-callback.webp
tags: [php, closure, callback, internals, functional-programming]
---

Closure là object callable có thể mang lexical variables và scope context. Callback rộng hơn: bất kỳ callable hợp lệ như function name, `[$object, 'method']`, invokable object hoặc Closure. API nhận `callable` không hàm ý callback được gọi ngay; framework có thể lưu và thực thi sau.

## Capture by value và by reference

Anonymous function dùng `use`; capture by value lấy giá trị tại thời điểm định nghĩa, reference chia sẻ biến có thể thay đổi:

```php
$rate = 0.1;
$byValue = function (int $amount) use ($rate): int {
    return (int) round($amount * (1 + $rate));
};

$sequence = 0;
$next = function () use (&$sequence): int {
    return ++$sequence;
};
```

Arrow function tự capture outer variables theo value semantics, ngắn hơn nhưng không hỗ trợ `use (&$x)` như anonymous function. Nếu cần mutable state, object hoặc explicit closure reference cần được chọn có chủ đích.

## `$this`, static closure và scope

Closure khai báo trong object context có thể giữ `$this`; `static function` không bind `$this` ngầm. `Closure::bindTo()`/`Closure::call()` đổi bound object/scope access, vì vậy có thể truy cập private members trong scope được bind. Đây là metaprogramming mạnh, không nên dùng như cơ chế authorization hoặc encapsulation thay thế contract public.

Static closure hữu ích khi callback không cần instance và tránh giữ object `$this` ngoài ý muốn. Nhưng capture vẫn giữ những giá trị được capture; `static` không đồng nghĩa không có state.

## Callback và ownership

```php
$ids = array_map(
    static fn (User $user): int => $user->id,
    $users,
);
```

Closure được lưu trong event listener, timer hoặc worker có thể kéo dài lifetime của captured object graph. Khi đăng ký callback, xác định ai sở hữu nó và cách unregister; callback được dispatch bất đồng bộ cần xem serialization/job lifecycle riêng, vì Closure không phải payload bền vững tùy ý.

## Chọn callable có tên khi behavior cần quản lý

Inline Closure phù hợp mapping/filter ngắn tại call site. Chuyển thành method/invokable class khi logic có nhiều nhánh, cần dependency injection, được tái sử dụng, có retry/error policy hoặc cần trace trong profiler. Callable string/array có thể lỗi lúc runtime nếu method visibility/instance thay đổi; test contract ở nơi registration.

Không capture toàn bộ `$this` nếu chỉ cần một scalar; truyền dependency/value nhỏ giảm coupling và retained memory. Với callback xử lý batch, test empty input, exception và side effect từng phần để biết callback fail thì dữ liệu trước đó đã được xử lý tới đâu.
