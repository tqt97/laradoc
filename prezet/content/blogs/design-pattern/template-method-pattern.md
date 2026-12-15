---
title: "Template Method: khóa trình tự, mở rộng các bước có chủ đích"
excerpt: "Đặt invariant của workflow trong base class và giới hạn hook của subclass; so sánh với pipeline/composition khi bước cần thay đổi độc lập."
date: 2026-04-18
category: Design pattern
image: /prezet/img/ogimages/blogs-design-pattern-template-method-pattern.webp
tags: [design-patterns, php, behavioral, inheritance]
---

Template Method đặt thứ tự của thuật toán trong base class, còn một số bước được subclass implement hoặc override. Nó hữu ích khi trình tự là invariant nhưng chi tiết từng bước có biến thể. Không phải cứ hai workflow có vài dòng giống nhau là nên tạo abstract base class.

```php
abstract class ImportWorkflow
{
    final public function run(string $path): ImportResult
    {
        $rows = $this->read($path);
        $validated = $this->validate($rows);
        $this->persist($validated);
        return new ImportResult(count($validated));
    }

    abstract protected function read(string $path): array;
    abstract protected function validate(array $rows): array;
    abstract protected function persist(array $rows): void;
}
```

`final` trên template method bảo vệ thứ tự khỏi bị subclass vô tình thay đổi; trong hệ thống cần extension mạnh hơn, có thể để override nhưng phải test invariant. Ví dụ trên giữ toàn bộ dữ liệu trong memory; file lớn cần streaming/chunk, transaction/batch semantics và error report riêng. Pattern không quyết định các chính sách đó.

## Khi nào nên dùng

Base class hợp khi subclass thật sự là biến thể của cùng abstraction, có lifecycle chung và extension points nhỏ ổn định. Hook method nên có pre/postcondition rõ; state mutable trong base và gọi virtual method từ constructor dễ tạo trạng thái nửa khởi tạo hoặc hành vi khó trace.

So với Strategy, Template Method dùng inheritance để thay một số bước trong một thuật toán; Strategy inject collaborator có thể hoán đổi ở runtime và composition rõ hơn. So với Pipeline, Template Method thường có thứ tự cố định trong class, còn pipeline biểu diễn danh sách bước có thể cấu hình/short-circuit. Nếu bước cần plugin động, retry riêng hoặc orchestration theo dữ liệu, composition/pipeline thường phù hợp hơn.

Laravel Console Command có lifecycle framework, nhưng không nên gọi toàn bộ command là Template Method chỉ vì framework gọi `handle()`; cần chỉ ra base method nào khóa thuật toán và extension point cụ thể. Đánh giá bằng câu hỏi: invariant nào cần base class bảo vệ, số biến thể dự kiến, và có thể biểu diễn chúng bằng dependency/interface mà không dựng hierarchy mới không?
