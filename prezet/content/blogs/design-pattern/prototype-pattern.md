---
title: "Prototype Pattern: clone với ownership và copy semantics rõ"
excerpt: "Dùng prototype khi object graph cần được nhân bản; phân biệt shallow/deep copy, shared collaborators và reset identity trước khi lưu."
date: 2026-04-18
category: Design pattern
image: /prezet/img/ogimages/blogs-design-pattern-prototype-pattern.webp
tags: [design-patterns, php, creational, object-model]
---

Prototype tạo object mới bằng cách copy một instance mẫu thay vì xây từ đầu. Nó hữu ích khi object được cấu hình phức tạp, có nhiều biến thể gần nhau hoặc cần tránh lặp quy trình dựng cấu hình. Clone không mặc định rẻ hơn constructor/factory; cần đo nếu lý do là hiệu năng.

## PHP clone là shallow copy

Toán tử `clone` tạo object mới và copy property; property chứa object thường vẫn trỏ tới cùng object con. `__clone()` chạy trên object mới và là nơi chủ động clone collaborator có ownership riêng hoặc reset state. Không nên deep-clone mọi dependency: logger, HTTP client hoặc immutable value có thể được chia sẻ đúng chủ đích.

```php
final class ReportTemplate
{
    public function __construct(
        public string $name,
        public MutableLayout $layout,
        public readonly Clock $clock,
    ) {}

    public function __clone(): void
    {
        $this->layout = clone $this->layout; // layout thuộc riêng từng report
        // Clock là collaborator stateless, chủ đích dùng chung.
    }
}
```

PHP property `readonly`/typed constraints và clone behavior phụ thuộc version; ví dụ cần tương thích với PHP version của project. Nếu object có identity/ID, persistence state, event listeners hoặc resource handle, định nghĩa rõ field nào reset/clone/share trước khi dùng bản sao.

## Prototype khác snapshot và persistence

Clone object không phải database copy. Với ORM, object clone có thể vẫn mang primary key, relation references, dirty/original state hoặc metadata; không giả định `clone $model` tương đương tạo record mới an toàn. Tạo explicit factory/copy method nhận field được phép copy thường tốt hơn để tránh sao chép tenant, permission, secrets hay lifecycle state.

Prototype phù hợp khi cấu trúc mẫu ổn định nhưng customization cục bộ. Nếu có nhiều variant có invariant khác nhau, [Factory Method và Abstract Factory](/blogs/design-pattern/factory-patterns-decision-guide) hoặc Builder có thể diễn đạt contract rõ hơn. Test object mới không thay đổi source, các child shared/copied theo policy, identity được reset và serialization/resource behavior đúng.
