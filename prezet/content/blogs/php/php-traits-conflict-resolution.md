---
title: "PHP Traits: Precedence, alias và giới hạn của horizontal reuse"
excerpt: "Giải quyết method collision đúng semantics, hiểu thứ tự class/trait/parent và nhận diện khi composition hoặc delegation rõ hơn."
date: 2026-04-18
category: PHP
image: /prezet/img/ogimages/blogs-php-php-traits-conflict-resolution.webp
tags: [php, oop, traits, composition, clean-code]
---

Trait chèn method/property vào class khi class khai báo `use TraitName`. Nó không tạo object riêng, không tạo subtype và không thay thế interface contract. Một class có thể dùng nhiều trait; member collision cần quy tắc precedence/alias rõ.

## Resolve method collision

```php
trait JsonLogger
{
    public function log(string $message): void { /* JSON output */ }
}

trait FileLogger
{
    public function log(string $message): void { /* file output */ }
}

final class ImportJob
{
    use JsonLogger, FileLogger {
        JsonLogger::log insteadof FileLogger;
        FileLogger::log as logToFile;
        JsonLogger::log as protected logStructured;
    }
}
```

`insteadof` chọn implementation cung cấp tên method gốc và loại method cạnh tranh khỏi composition đó. `as` tạo alias hoặc đổi visibility; alias không xóa method gốc của trait đã chọn. Hai trait có cùng method name mà không có adaptation sẽ gây fatal error khi class được khai báo.

## Precedence và compatibility

Class method override method trait cùng tên; method trait thường override inherited method từ parent. Khi parent/trait/class cùng khai báo một method, test call site và đọc precedence thực tế thay vì suy luận “parent luôn thắng”. Trait có thể dùng trait khác, nên conflict có thể hình thành theo nhiều tầng.

Trait có thể khai báo abstract method requirement để yêu cầu class consumer cung cấp collaborator; static/property cũng làm coupling rộng hơn. Traits cùng khai báo property name cần tương thích theo quy tắc PHP version (visibility/type/default); thiết kế dựa vào property nội bộ của consumer dễ vỡ hơn contract method.

## Dùng trait khi nào

Trait hợp cho behavior stateless/nhỏ được reuse bởi các class không có quan hệ subtype nhưng có cùng semantic contract. Nếu behavior cần dependency, thường truyền dependency qua constructor/property contract của class consumer hoặc chuyển sang collaborator object. Trait có `protected` hooks/mutable state khiến API thật bị ẩn trong class composition.

Interface mô tả contract, trait có thể cung cấp implementation một phần; có thể dùng cả hai, nhưng trait không tự chứng minh mọi class consumer tuân đúng invariant. Nếu hai implementations khác nhau theo policy, Strategy/composition thường rõ hơn; nếu cần chia sẻ state và lifecycle có quan hệ “is-a”, abstract base class có thể phù hợp. Xem [Traits vs Abstract Classes](/blogs/php/php-traits-vs-abstract) để chọn cơ chế reuse.

## Khi cần rời trait

Nhiều alias, precedence rules, trait properties trùng, hoặc class override các hook để vô hiệu behavior là dấu hiệu composition khó hiểu. Tách `Logger`/`Clock`/`Policy` thành collaborator làm dependency hiện ra, có thể inject fake và thay behavior độc lập.

Khi refactor, test class consumer trước/sau cho method public, side effect và visibility. Một class có thể không compile vì trait conflict chỉ khi autoload xảy ra, nên CI cần load class/test consumer thay vì chỉ lint file trait.
