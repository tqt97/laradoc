---
title: "Builder Pattern: Giải thoát khỏi 'Constructor Hell'"
excerpt: "Cách xây dựng các đối tượng phức tạp từng bước một mà không cần những constructor dài ngoằng với hàng chục tham số."
date: 2026-04-18
category: Design pattern
image: /prezet/img/ogimages/blogs-design-pattern-builder-pattern-deep-dive.webp
tags: [design-patterns, php, clean-code, creational]
---

Constructor dài chưa tự động chứng minh cần Builder. PHP named arguments, constructor phụ hoặc value object cho nhóm dữ liệu thường giải quyết được vấn đề với ít trạng thái hơn. Builder đáng dùng khi đối tượng có nhiều cấu hình tùy chọn, cần kiểm tra tổ hợp trước khi tạo, hoặc quy trình tạo có nhiều bước mà caller cần diễn đạt rõ.

## Hai kiểu thường bị gọi chung là Builder

GoF Builder tách một quy trình dựng sản phẩm phức tạp khỏi biểu diễn sản phẩm, đôi khi có Director điều phối các bước. Fluent builder phổ biến trong ứng dụng thường chỉ giữ cấu hình rồi tạo value object ở `build()`. Laravel Query Builder là API dựng query theo từng lời gọi, nhưng không có nghĩa mọi đoạn chain trong ứng dụng đều cần tự tạo Builder riêng.

## Builder bất biến và kiểm tra tại build

Không tạo sẵn một `Order` chưa hợp lệ rồi sửa public property dần. Builder dưới đây giữ cấu hình cục bộ; `build()` kiểm tra invariant và chỉ trả về một đối tượng hợp lệ. Ví dụ dùng PHP 8.1+.

```php
final readonly class Delivery
{
    public function __construct(
        public string $address,
        public bool $isGift,
    ) {
        if (trim($address) === '') {
            throw new InvalidArgumentException('Address is required.');
        }
    }
}

final class DeliveryBuilder
{
    private ?string $address = null;
    private bool $isGift = false;

    public function to(string $address): self
    {
        $this->address = $address;
        return $this;
    }

    public function asGift(bool $isGift = true): self
    {
        $this->isGift = $isGift;
        return $this;
    }

    public function build(): Delivery
    {
        if ($this->address === null) {
            throw new LogicException('Call to() before build().');
        }

        return new Delivery($this->address, $this->isGift);
    }
}

$delivery = (new DeliveryBuilder())->to('12 Main Street')->asGift()->build();
```

`Delivery` bảo vệ invariant cuối cùng, nên caller không thể bỏ qua validation chỉ vì gọi constructor trực tiếp. Nếu builder được dùng lại để tạo nhiều sản phẩm, cần quyết định rõ mỗi `build()` có snapshot cấu hình hay builder bị reset; tránh âm thầm chia sẻ mutable object giữa kết quả.

## Chọn cấu trúc ít trạng thái nhất

| Tình huống | Cấu trúc thường đủ |
| --- | --- |
| Vài tham số bắt buộc | Constructor có kiểu rõ ràng |
| Nhiều optional field độc lập | Named arguments hoặc static factory |
| Nhiều field luôn đi cùng nhau | Value object lồng trong constructor |
| Tổ hợp cấu hình cần validate trước khi tạo | Builder với invariant ở `build()` |
| Quy trình có nhiều bước/phụ thuộc thứ tự | Builder tách bước và Director khi có nhiều quy trình dựng |

Factory chọn implementation hoặc tạo sản phẩm trong một thao tác; Builder diễn đạt cấu hình/dựng theo nhiều thao tác. Hai pattern có thể cùng xuất hiện, nhưng không phải hai mức phức tạp bắt buộc. Đo chất lượng bằng số trạng thái không hợp lệ caller có thể tạo, khả năng đọc call site và chi phí bảo trì builder khi schema đổi.
