---
title: "Bridge Pattern - Cây cầu kết nối"
excerpt: "Tìm hiểu Bridge Pattern - cách tách biệt cấu trúc trừu tượng và triển khai, giải quyết bài toán \"bùng nổ class\"."
category: Design pattern
date: 2026-04-12
order: 36
image: /prezet/img/ogimages/series-design-pattern-bridge-pattern.webp
---

> Pattern thuộc nhóm **Structural Pattern (Cấu trúc)**

## 1. Problem & Motivation

Có 2 chiều thay đổi độc lập: **Loại bài viết** (Blog, Snippet) và **Định dạng** (Web, JSON). Nếu kế thừa (inheritance), bạn cần 2x2 = 4 class. Nếu thêm 1 loại và 1 định dạng → bùng nổ class.

## 2. Định nghĩa

**Bridge Pattern** tách biệt cấu trúc trừu tượng (Abstraction) và triển khai (Implementation) thành 2 phân cấp riêng biệt, kết nối chúng qua một "cây cầu" (Composition).

## 3. Implementation

```php
interface Renderer
{
    public function render(string $title, string $body): string;
}

final class HtmlRenderer implements Renderer
{
    public function render(string $title, string $body): string
    {
        return '<article><h1>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8')
            . '</h1><p>' . htmlspecialchars($body, ENT_QUOTES, 'UTF-8') . '</p></article>';
    }
}

final class JsonRenderer implements Renderer
{
    public function render(string $title, string $body): string
    {
        return json_encode(['title' => $title, 'body' => $body], JSON_THROW_ON_ERROR);
    }
}

abstract class Post
{
    public function __construct(protected Renderer $renderer) {}

    abstract public function render(): string;
}

final class BlogPost extends Post
{
    public function __construct(Renderer $renderer, private string $title, private string $body)
    {
        parent::__construct($renderer);
    }

    public function render(): string
    {
        return $this->renderer->render($this->title, $this->body);
    }
}

$post = new BlogPost(new JsonRenderer(), 'Patterns', 'Bridge separates two axes.');
echo $post->render();
```

## 4. Liên hệ Laravel

Hệ thống Driver của Laravel (Storage, Mail) chính là Bridge: Interface (`Storage`) là trừu tượng, Driver (`S3`, `Local`) là triển khai.

## 5. Kết luận

Bridge giúp tránh "bùng nổ class" bằng cách ưu tiên Composition thay vì Inheritance.

## Thực hành và giới hạn

Bridge tách abstraction khỏi implementation để hai chiều có thể thay đổi độc lập. Nó phù hợp khi có ma trận biến thể, nhưng nếu chỉ có một implementation thì abstraction kép sẽ làm code dài hơn cần thiết.

Hãy đặt interface ở phía caller cần ổn định, không tạo interface cho mọi class. Ví dụ thực tế nên cho thấy thêm một implementation mới mà không sửa abstraction cũ.

## Hai trục biến đổi và hợp đồng giữa chúng

Bridge chỉ đáng giá khi abstraction và implementation có thể tiến hóa độc lập. Trong ví dụ renderer, `Post` định nghĩa thao tác nghiệp vụ, `Renderer` định nghĩa cách xuất; thêm loại post không cần nhân đôi mọi renderer, thêm renderer không cần sửa mọi loại post. Ví dụ trên cho thấy hai abstraction cụ thể có thể phối hợp. Một điểm cần chọn rõ là abstraction nào sở hữu escaping, encoding và layout. Nếu cả Post lẫn Renderer cùng escape, có double-escaping; nếu không bên nào chịu trách nhiệm, có injection. Test ma trận các abstraction/implementation, bao gồm encoding và lỗi renderer. Laravel driver chỉ là ví dụ tương tự khi consumer và backend thực sự có hai chiều thay đổi; không phải mọi manager hay facade đều là Bridge.
