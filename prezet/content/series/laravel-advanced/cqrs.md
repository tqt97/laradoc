---
title: "CQRS & Event Sourcing – Khi nào nên dùng và khi nào KHÔNG"
excerpt: "Phân tích sâu CQRS và Event Sourcing trong bối cảnh Laravel: read/write separation, event store, trade-off, khi nào nên và không nên dùng."
date: 2026-06-29
category: Advanced Laravel
image: /prezet/img/ogimages/series-laravel-advanced-cqrs.webp
tags: [laravel, cqrs, event-sourcing, architecture, system-design]
order: 10
---

Đây là 2 khái niệm:

> Bị lạm dụng nhiều nhất trong system design

Nhưng nếu hiểu đúng:

* Scale cực mạnh
* Flexible

Nếu hiểu sai:

* Complexity tăng x10 💀

# 1. Problem (Production thật)

System:

* Read nhiều (dashboard)
* Write nhiều (orders)

## ❌ Issue

* Query chậm
* DB overload
* Conflict read/write

# 2. CQRS là gì?

> Command Query Responsibility Segregation

## Ý tưởng

* Command → write
* Query → read

## ❌ Truyền thống

```php
User::find(1);
User::update([...]);
```

Chung model

## ✅ CQRS

```php
// Write model
CreateUserCommand

// Read model
UserView
```

## Insight

* Tách read/write
* Optimize riêng

# 3. Lợi ích CQRS

* Scale read riêng
* Optimize query
* Clear responsibility

# 4. Trade-off CQRS

* Code phức tạp hơn
* Data duplication
* Eventual consistency

# 5. Event Sourcing là gì?

> Lưu toàn bộ event thay vì state

## ❌ Traditional

```php
balance = 1000;
```

## ✅ Event Sourcing

```text
+1000 (deposit)
-200 (withdraw)
```

## State = replay events

# 6. Lợi ích Event Sourcing

* Audit log đầy đủ
* Debug dễ
* Time travel

# 7. Trade-off Event Sourcing

* Khó implement
* Storage lớn
* Replay cost

# 8. CQRS + Event Sourcing (kết hợp)

## Flow

```
Command → Event → Update Read Model
```

## Example

```php
CreateOrderCommand
 → OrderCreatedEvent
 → UpdateOrderView
```

# 9. Real Case (Production)

## Banking system

* Transaction log
* Audit

## E-commerce

* Order history
* Analytics

# 10. Khi nào nên dùng?

## ✅ Nên

* System lớn
* Audit quan trọng
* Complex domain

## ❌ Không nên

* CRUD đơn giản
* Startup nhỏ

# 11. Real Bug 💀

## Scenario

* Event fail
* Read model không update

## Issue

* Data mismatch

## Fix

* Retry event
* Rebuild read model

# 12. Anti-pattern

### ❌ Dùng CQRS cho CRUD đơn giản

### ❌ Event quá nhiều

### ❌ Không handle consistency

# 13. Tips & Tricks

* Bắt đầu từ small module
* Log event
* Monitor system

# 14. Mindset Senior

Junior:

> "CQRS là best practice"

Senior:

> "CQRS chỉ dùng khi cần"

# 15. Interview Questions

<details open>
<summary>1. CQRS là gì?</summary>

Tách read/write

</details>

<details open>
<summary>2. Event sourcing là gì?</summary>

Lưu event thay vì state

</details>

<details open>
<summary>3. Khi nào nên dùng CQRS?</summary>

System lớn, read/write khác biệt

</details>

<details open>
<summary>4. Trade-off là gì?</summary>

Complexity + consistency

</details>

<details open>
<summary>5. Làm sao fix data mismatch?</summary>

Rebuild read model

</details>

# Kết luận

CQRS & Event Sourcing rất mạnh.

> Nhưng không dành cho mọi hệ thống

Đây là level của **architect thực thụ**.

## CTA

Bài tiếp theo:
**System Design Case Study – Thiết kế hệ thống thực tế (end-to-end)**

## Internal Link

* Microservices
* Event-Driven Architecture

## 16. CQRS từng mức

CQRS chỉ yêu cầu command thay đổi state và query đọc state có model/đường xử lý riêng; không bắt buộc event store, message broker hay database thứ hai. Có thể bắt đầu trong một Laravel app: use case command kiểm tra rule và ghi Eloquent; query service dùng SQL projection tối ưu cho màn hình. Tách database/read replica chỉ khi workload và consistency cho phép. Replica lag nghĩa là người dùng có thể vừa ghi nhưng chưa thấy dữ liệu khi đọc replica.

## 17. Event sourcing không phải audit log thông thường

Event store là nguồn sự thật append-only với optimistic concurrency/expected version, stream identity, schema evolution và quy tắc quyết định event hợp lệ. Snapshot chỉ tối ưu replay, không thay lịch sử. “Time travel” đòi hỏi semantics lịch sử và projection tương ứng; sửa/xóa PII có thể xung đột retention, quyền riêng tư và quy định. Audit log thường chỉ ghi ai làm gì/when và không nhất thiết đủ để tái tạo aggregate.

## 18. Projection, replay và cutover

Projector cần idempotency theo event ID hoặc checkpoint, xử lý event theo version, và hỗ trợ rebuild vào bảng mới rồi cutover. Replay phải cô lập side effect: không charge lại, gửi email lại hoặc gửi integration event như lần đầu. Khi projection lag, UI nên hiển thị trạng thái pending hoặc đọc model nhất quán cho luồng cần xác nhận. Theo dõi lag/checkpoint và cách xử lý poison event.

Laravel cung cấp event, queue, transaction và DB primitives, không phải event store framework hoàn chỉnh. Nếu domain cần event sourcing, đánh giá thư viện chuyên biệt và vận hành trước khi tự viết. Thử nghiệm quyết định: CQRS đơn giản hóa query nào, projection lag tối đa chấp nhận bao lâu, và cần tái dựng state từ event thật hay chỉ cần audit?

## 19. CQRS trong Laravel: wiring không tạo consistency

Tổ chức command/query handler theo feature mà không cần mediator framework bắt buộc. Command trả về ID/Result, query trả DTO/read projection; tránh trả Eloquent model giàu mutable state qua boundary. Nếu command ghi primary nhưng query đọc replica/projection, quyết định rõ read-your-writes: trả snapshot command, pin user sang primary một khoảng, hoặc UI hiển thị “đang đồng bộ”. Không quảng cáo query path strong-consistent nếu thực tế dùng replica.

## 20. Đo nhu cầu trước khi tách

CQRS đáng cân nhắc khi read model có hình dạng hoàn toàn khác write aggregate, query/reporting gây tải lên write path, hoặc domain command phức tạp cần kiểm soát. Bắt đầu bằng read query object/materialized view trong cùng DB; đo query latency và write contention. Nếu không có nhu cầu độc lập scale/consistency/audit, hai model gây duplication không cần thiết.

Thử thiết kế migration cũ → CQRS theo bước: giữ endpoint, thêm projection cạnh bên, dual-read compare, shadow traffic, chuyển reader, rồi bỏ code cũ. Event sourcing chỉ thêm nếu lịch sử state/event là yêu cầu cốt lõi và tổ chức có thể vận hành replay/schema evolution.
