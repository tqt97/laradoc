---
title: "State Pattern và State Machine: Bảo vệ transition nghiệp vụ"
excerpt: "Phân biệt trạng thái lưu trữ với behavior polymorphism, kiểm soát transition hợp lệ và xử lý hai worker cùng đổi một entity."
date: 2026-04-18
category: Design pattern
image: /prezet/img/ogimages/blogs-design-pattern-state-pattern.webp
tags: [design-patterns, php, laravel, workflow, behavior]
---

State Pattern chuyển hành vi phụ thuộc trạng thái vào các state object; object context giữ state hiện tại và delegate operation. State machine mô tả state, event, transition, guard và effect. Chúng liên quan nhưng không đồng nghĩa: một workflow có thể cần state machine rõ ràng mà không cần class cho từng state.

## Bắt đầu bằng transition table

Đơn hàng có các trạng thái `pending`, `paid`, `shipped`, `cancelled`. Định nghĩa event được phép thay đổi state:

| Current | Event | Next | Guard/side effect |
| --- | --- | --- | --- |
| pending | payment_confirmed | paid | Provider reference đã đối soát |
| pending | cancel_requested | cancelled | Chưa có payment capture |
| paid | ship_requested | shipped | Tồn kho đã được reserve |
| shipped/cancelled | ship_requested | reject | Terminal/không hợp lệ |

Không nhận `next_status` trực tiếp từ client. Endpoint nhận command (“ship order”) rồi domain kiểm transition, quyền và invariant. Các side effect như email/warehouse dispatch cần thời điểm và retry semantics riêng.

## State object hay enum + transition service?

Enum + transition function đủ khi số state nhỏ và luật gọn:

```php
enum OrderStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Shipped = 'shipped';
    case Cancelled = 'cancelled';
}

function nextStatus(OrderStatus $current, string $event): OrderStatus
{
    return match ([$current, $event]) {
        [OrderStatus::Pending, 'payment_confirmed'] => OrderStatus::Paid,
        [OrderStatus::Pending, 'cancel_requested'] => OrderStatus::Cancelled,
        [OrderStatus::Paid, 'ship_requested'] => OrderStatus::Shipped,
        default => throw new DomainException('Transition is not allowed.'),
    };
}
```

State classes có giá trị khi mỗi state sở hữu nhiều behavior/guard riêng, transition behavior cần compose hoặc object context delegate các thao tác liên quan. Nếu class chỉ chứa một `if` cho một trạng thái, số type/DI/serialization tăng mà clarity không đổi. Với persisted workflow, lưu enum/status thường đủ; serialize State object vào DB/job làm deploy compatibility phức tạp hơn.

## Concurrency là phần của correctness

Hai request có thể cùng đọc `pending`; một request mark paid, request kia cancel. Kiểm transition trong PHP rồi `save()` không ngăn race. Dùng transaction/row lock hoặc compare-and-set:

```sql
UPDATE orders
SET status = 'cancelled', version = version + 1
WHERE id = ? AND status = 'pending' AND version = ?;
```

Chỉ một update đúng một dòng mới thắng; 0 dòng nghĩa là state/version đã đổi và caller phải đọc lại/xử lý conflict. Với nhiều bước qua service khác, dùng workflow/saga và lưu bước bền; DB transaction cục bộ không bảo vệ cổng thanh toán ngoài process.

## Test model

Test từng transition hợp lệ/bị cấm, guard fail, terminal state, duplicate event và event đến sai thứ tự. Test persistence riêng cho hai writer cạnh tranh trên DB engine production-like; test side effect chỉ publish khi transition commit. Nếu transition tạo event ngoài DB, dùng outbox hoặc cơ chế after-commit có retry/reconciliation phù hợp.

Dùng package state machine khi cần graph/nesting/history/transition hooks nhiều và contract được cả đội hiểu. Package không tự đảm bảo concurrent transition, idempotency hay atomicity với side effect; các invariant đó vẫn thuộc thiết kế hệ thống.
