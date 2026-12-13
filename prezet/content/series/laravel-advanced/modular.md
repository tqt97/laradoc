---
title: "Modular Monolith – Kiến trúc trung gian trước Microservices"
excerpt: "Tìm hiểu Modular Monolith trong Laravel: cách tổ chức module, giảm coupling, scale hệ thống mà không cần microservices."
date: 2026-01-17
category: Advanced Laravel
image: /prezet/img/ogimages/series-laravel-advanced-modular.webp
tags: [laravel, architecture, modular, monolith, system-design]
order: 4
---

Rất nhiều team mắc sai lầm:

> System lớn → phải dùng microservices

Sai.

## 1. Problem (Production thật)

Monolith truyền thống:

```txt
app/
 ├── Models
 ├── Controllers
 ├── Services
```

### Vấn đề

* Code bị trộn lẫn
* Coupling cao
* Khó maintain
* Team conflict

## 2. Naive Solution (Sai lầm phổ biến)

"Chia microservices"

### Vấn đề

* Over-engineering
* DevOps phức tạp
* Debug khó

## 3. Giải pháp: Modular Monolith

> Vẫn là monolith, nhưng chia theo module

### Structure

```
app/Modules/
 ├── User/
 │   ├── Models
 │   ├── Services
 │   ├── Controllers
 │
 ├── Order/
 │   ├── Models
 │   ├── Services
 │   ├── Controllers
```

### Insight

* Mỗi module = 1 domain
* Tách biệt rõ ràng

## 4. Decoupling giữa Module

### Sai

```php
$user = User::find(1);
$order = Order::create([...]);
```

### ✅ Đúng

```php
OrderService::createOrder($userId);
```

### Rule

* Tránh phụ thuộc vào persistence model nội bộ của module khác.
* Dùng public application API khi cần kết quả đồng bộ; dùng event khi semantics bất đồng bộ phù hợp.

## 5. Communication giữa Module

### 1. Service call

```php
$userService->getUser($id);
```

### 2. Event (khi phù hợp với semantics)

```php
OrderCreated::dispatch($order);
```

### Insight

* Event giảm coupling thời điểm biên dịch, nhưng tăng chi phí trace, ordering và consistency.

## 6. Boundaries (rất quan trọng)

### Mỗi module có:

* Domain logic riêng
* Database access riêng
* API riêng

### Sai

* Share logic lung tung

## 7. Real Case (Production)

System lớn:

* User module
* Order module
* Payment module

Flow:

```
Order → Payment → Notification
```

Tất cả vẫn trong 1 codebase

## 8. Khi nào cần Microservices?

### Không cần khi

* Team nhỏ
* System chưa lớn

### ✅ Cần khi

* Scale lớn
* Team độc lập

## 9. Migration Strategy

### Monolith → Modular

* Refactor từng phần

### Modular → Microservices

* Extract từng module

## 10. Anti-pattern

#### Fake modular

Chỉ chia folder

#### Cross module dependency

Coupling cao

## 11. Tips & Tricks

* Naming rõ ràng
* Tách domain sớm
* Dùng event

## 12. Mindset Senior

Junior:

> "Project lớn → microservices"

Senior:

> "Phải kiểm soát complexity trước"

## 13. Interview Questions

<details open>
<summary>1. Modular monolith là gì?</summary>

Monolith chia theo module

</details>

<details open>
<summary>2. Khi nào nên dùng?</summary>

System vừa và lớn

</details>

<details open>
<summary>3. Khác gì microservices?</summary>

Không tách service

</details>

<details open>
<summary>4. Làm sao tránh coupling?</summary>

Service + event

</details>

<details open>
<summary>5. Khi nào migrate sang microservices?</summary>

Khi cần scale và team lớn

</details>

## Kết luận

Modular Monolith là bước trung gian quan trọng.

> Giúp bạn scale system mà không tăng complexity quá sớm

Đây là mindset của **senior/architect thực thụ**.

## 14. Định nghĩa boundary có thể enforce

Module sở hữu use case, model ghi, migration và contract công khai. Không nhất thiết phải có database riêng: trong modular monolith có thể cùng DB/schema, nhưng module khác không ghi trực tiếp bảng thuộc sở hữu module. Public API có thể là application service/interface hoặc command/query DTO. Tránh import Eloquent model nội bộ xuyên module; event chỉ phù hợp khi consumer không cần kết quả đồng bộ ngay và semantics event rõ. Service call không kém kiến trúc nếu use case cần response và dependency có hướng.

```text
Modules/Orders/PublicApi/PlaceOrder.php
Modules/Orders/Application/...
Modules/Orders/Domain/...
Modules/Orders/Infrastructure/Eloquent/...
Modules/Catalog/PublicApi/...
```

## 15. Laravel integration

Có thể đăng ký bindings/routes/policies per module bằng service provider; migration path và config cần discovery rõ. Giữ module route names/namespaces ổn định. Chia sẻ kernel primitives (clock, money primitives, auth identity) nhưng tránh tạo `Shared` thành kho mọi thứ. Transaction xuyên hai module trong cùng DB là khả thi, nhưng cần xác định use case owner và invariant; event nội bộ sau commit cho side effects.

## 16. Kiểm tra boundary và extraction

Dùng dependency rules hoặc architecture tests để chặn `Orders\Domain` import `Catalog\Infrastructure`. Test public contract thay vì test private class giữa module. Ghi dependency graph, query/table ownership, event schema và migration owner. Khi cần tách service, thay public adapter bằng HTTP/broker adapter, thiết kế outbox, data ownership và eventual consistency trước; không chỉ deploy folder riêng.

Bài tập: module Orders cần giá và tồn kho từ Catalog. So sánh query trực tiếp, synchronous public query và snapshot giá; chọn dựa vào consistency và transaction boundary.
