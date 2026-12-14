---
title: "PHP: chọn interface, trait, abstract class hay composition"
excerpt: "So sánh contract, code reuse và ownership state để chọn cơ chế mở rộng phù hợp thay vì mặc định dùng trait hoặc inheritance."
date: 2026-04-18
category: PHP
image: /prezet/img/ogimages/blogs-php-php-traits-vs-abstract.webp
tags: [php, oop, traits, composition, interfaces]
---

Các cơ chế này giải quyết câu hỏi khác nhau. Interface công bố khả năng mà caller có thể dựa vào; trait tái sử dụng implementation bằng cách compose member vào class; abstract class chia sẻ implementation/state trong một hierarchy; composition ủy quyền behavior cho object collaborator. Chọn theo ownership của invariant và dependency, không theo số dòng lặp.

| Cơ chế | Dùng khi | Giới hạn chính |
| --- | --- | --- |
| Interface | Nhiều implementation cần cùng contract | Không cung cấp state/implementation instance method dùng chung |
| Trait | Một mảnh behavior nhỏ, ít state, nhiều class không cùng hierarchy | Dependency ẩn trong class consumer; collision và hook làm coupling |
| Abstract class | Các subtype thật sự chia sẻ invariant/lifecycle | PHP chỉ có một parent class; base class có thể tích lũy trách nhiệm |
| Composition | Behavior có dependency, state hoặc policy cần thay thế/test riêng | Thêm collaborator và delegation tường minh |

## Contract và implementation

```php
interface Clock
{
    public function now(): DateTimeImmutable;
}

final class SystemClock implements Clock
{
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable();
    }
}
```

Interface hữu ích tại boundary: application phụ thuộc `Clock`, production dùng system time còn test dùng fake. Trait không thay contract này; class có trait không tự động trở thành một subtype có API được caller biết. Có thể kết hợp interface và trait nếu trait là implementation mặc định có semantics rõ, nhưng contract vẫn do interface/class định nghĩa.

Trait phù hợp cho behavior stateless có cohesion, chẳng hạn một nhóm helper nhỏ với contract method rõ. Nếu trait cần nhiều `protected` hook, mutable properties, service locator hoặc giả định cấu trúc class consumer, dependency đã bị ẩn. Chuyển thành collaborator thường giúp constructor biểu lộ yêu cầu và cho phép thay thế độc lập.

## Abstract class và composition

Abstract base class hợp lý khi các subtype có quan hệ domain thực, chia sẻ invariant cần giữ đồng nhất và lifecycle/template method có lý do. Không chọn nó chỉ vì muốn giảm duplication: mỗi subclass kế thừa API/state và bị ràng buộc vào thay đổi của base.

Khi behavior cần policy thay thế, state riêng hoặc I/O, composition làm ownership rõ hơn:

```php
final class InvoiceIssuer
{
    public function __construct(private Clock $clock) {}

    public function issuedAt(): DateTimeImmutable
    {
        return $this->clock->now();
    }
}
```

Quyết định cuối cùng nên dựa vào thay đổi dự kiến: nếu consumer cần cùng contract với nhiều implementation, dùng interface; nếu có behavior nhỏ và dependency-free, trait có thể đủ; nếu chia sẻ invariant trong một hierarchy, abstract class; nếu cần thay thế stateful policy hoặc dependency, composition. Xem [Trait conflict resolution](/blogs/php/php-traits-conflict-resolution) cho precedence và alias khi nhiều trait cùng khai báo method.
