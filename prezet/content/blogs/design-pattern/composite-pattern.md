---
title: "Composite Pattern: xử lý leaf và group qua cùng contract"
excerpt: "Mô hình hóa cấu trúc đệ quy khi caller cần thao tác đồng nhất; làm rõ mutation, cycle, authorization và chi phí traversal."
date: 2026-04-18
category: Design pattern
image: /prezet/img/ogimages/blogs-design-pattern-composite-pattern.webp
tags: [design-patterns, php, structural, tree]
---

Composite mô hình hóa part-whole hierarchy: leaf và group cùng implement một contract nên caller có thể thực hiện operation mà không phải tự phân nhánh theo từng cấp. Pattern thích hợp cho filesystem, menu hoặc biểu thức; nó đổi lại việc API chung phải có semantics hợp lệ cho cả leaf lẫn composite.

```php
interface Node
{
    public function size(): int;
}

final class FileNode implements Node
{
    public function __construct(private int $bytes) {}
    public function size(): int { return $this->bytes; }
}

final class DirectoryNode implements Node
{
    /** @var list<Node> */
    private array $children = [];

    public function add(Node $child): void { $this->children[] = $child; }

    public function size(): int
    {
        return array_sum(array_map(static fn (Node $node) => $node->size(), $this->children));
    }
}
```

Với N node, traversal tính size O(N); recursion stack phụ thuộc chiều sâu D. Cây do input người dùng tạo có thể sâu bất thường, cycle hoặc vượt resource budget; validate depth/node count, tránh cycle bằng ownership/identity check hoặc dùng iterative traversal khi cần. Tree immutable hoặc parent ownership duy nhất đơn giản hóa invariant hơn graph tùy ý.

## Thiết kế API và policy

Có hai kiểu API: transparent composite để client gọi `add/remove` trên cùng interface, hoặc safe composite để chỉ group có mutation API. Kiểu đầu đơn giản hóa generic traversal nhưng leaf phải reject operation không hợp lệ; kiểu sau type-safe hơn nhưng caller biết node là leaf/group khi mutate.

Không đặt authorization chỉ ở UI traversal: kiểm quyền trên mỗi operation và từng resource theo domain. Tổng hợp permission/value có thể cần semantics riêng; không phải mọi operation trên group đều bằng phép áp dụng leaf rồi reduce. Với persistence, xác định transaction/partial failure khi thay đổi nhiều node.

Composite không phải lúc nào cũng cần: nếu chỉ có một cấp nhóm hoặc caller cần xử lý khác nhau đáng kể, collection/tree service tường minh sẽ dễ hiểu hơn. Test leaf đơn, group rỗng, nested group, duplicate child, cycle/depth limit và lỗi giữa traversal.
