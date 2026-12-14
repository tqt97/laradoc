---
title: "Repository, Use Case và Service trong Laravel: Chọn đúng abstraction"
excerpt: "Phân biệt data access với application orchestration; chọn Eloquent, query object, repository hoặc action theo nhu cầu và chi phí thực."
date: 2026-03-09
category: Laravel
image: /prezet/img/ogimages/series-laravel-basics-laravel-repository-pattern-service-layer.webp
tags: [laravel, repository pattern, service layer, architecture]
order: 12
---

Sau khi hiểu Service Container, nhiều developer bắt đầu:

* Tạo interface cho mọi thứ
* Tạo repository cho mọi model
* Tạo service cho mọi logic

Và rồi project trở nên **phức tạp không cần thiết**.

Đây là lúc bạn cần hiểu rõ:

> Repository Pattern và Service Layer khác nhau như thế nào?

## Repository Pattern là gì?

Repository Pattern là một layer:

> Đứng giữa Business Logic và Data Layer

Nó giúp:

* Tách logic truy vấn database
* Dễ thay đổi data source

Ví dụ:

```php
interface UserRepositoryInterface
{
    public function findById($id);
}
```

```php
class UserRepository implements UserRepositoryInterface
{
    public function findById($id)
    {
        return User::find($id);
    }
}
```

## Application service / use case là gì?

Application service/use case điều phối một hành động; domain object giữ invariant. Không gom mọi nghiệp vụ vào một class `Service` chung.

Ví dụ:

```php
class UserService
{
    public function register($data)
    {
        // validate
        // create user
        // send email
        // log
    }
}
```

Đây là nơi orchestration logic.

## Repository không đồng nghĩa một lớp bọc mỗi Eloquent model

| Tiêu chí     | Repository  | Service        |
| ------------ | ----------- | -------------- |
| Mục đích     | Data access | Business logic |
| Làm việc với | Query/data source | Application flow/domain |
| Nên chứa gì  | Query       | Logic          |

Rule đơn giản:

* Repository → "Lấy dữ liệu như thế nào"
* Service → "Làm gì với dữ liệu"

## Sai lầm phổ biến (Over-engineering)

### Repository cho mọi model

```php
UserRepository
PostRepository
ProductRepository
```

Trong khi chỉ cần:

```php
User::query()
```

### Service chỉ gọi repository

```php
public function getUser($id)
{
    return $this->repo->find($id);
}
```

Đây không phải service, chỉ là proxy.

### Abstraction không cần thiết

* Interface nhưng chỉ có 1 implementation
* Không có khả năng thay đổi

Làm code khó đọc hơn.

## Khi nào nên dùng Repository?

### Nên dùng khi

* Query phức tạp
* Nhiều data source (DB, API, cache)
* Cần mock trong test

### Không cần khi

* CRUD đơn giản
* Chỉ dùng Eloquent

## Khi nào nên dùng Service Layer?

### Nên dùng khi

* Có business logic
* Có nhiều bước xử lý
* Có side effects (email, log, queue)

## Real Case Production

**Case: Đặt hàng**

```php
class PlaceOrder
{
    public function handle(PlaceOrderData $data): Order
    {
        $order = DB::transaction(function () use ($data) {
            $order = Order::createFrom($data);
            // Lưu order lines và kiểm tra invariant trong cùng transaction.
            return $order;
        });

        // Email/network không rollback cùng DB; dispatch sau commit.
        SendOrderConfirmation::dispatch($order->id)->afterCommit();

        return $order;
    }
}
```

Đây là một use case có orchestration và transaction boundary. Với nhu cầu publish event bền vững qua crash, dùng outbox thay vì giả định `afterCommit()` tạo distributed transaction.

## Khi Repository có giá trị

* Có query/aggregate data access phức tạp cần tên theo ngôn ngữ domain.
* Một port cần tách chính sách domain khỏi persistence adapter.
* Nhiều adapter thực sự cần thay thế hoặc được dùng tại boundary riêng.

Không tạo interface chỉ để mock Eloquent trong mọi unit test. Integration test trên DB thường phát hiện tốt hơn vấn đề query, cast, transaction và constraint.

## Action, service hay model method?

Chọn tên theo use case và cohesion, không theo số method mỗi class. Một action class có thể làm entry point gọn cho một command/use case; application service có thể nhóm các thao tác liên quan. Invariant gắn chặt với entity/value object có thể nằm ở domain model; orchestration nhiều dependency không nên bị nhét vào Eloquent model chỉ vì convenience.

## Transaction không thuộc Repository một cách máy móc

Transaction thường do use case điều khiển vì nó xác định thao tác nào phải cùng thành công/thất bại. Nếu repository tự commit từng lời gọi, nhiều repository không thể phối hợp atomic. Tách external side effect khỏi transaction; dùng after-commit hoặc outbox tùy độ tin cậy cần thiết.

## Bài tập ôn tập

Với use case chuyển tiền giữa hai ví, chỉ ra invariant, transaction boundary, nơi khóa row và nơi phát thông báo. Vẽ dependency graph cho phương án Eloquent trực tiếp và phương án repository; tính chi phí mỗi lớp và giải thích lựa chọn.

## Tài liệu tham khảo

* [Service Container – Laravel 13](https://laravel.com/docs/13.x/container)
* [Database Transactions – Laravel 13](https://laravel.com/docs/13.x/database#database-transactions)

## Best Practice (Senior Level)

* Không dùng Repository nếu không cần
* Dùng Service để tách business logic
* Kết hợp với Service Container để inject

Kiến trúc tốt = đơn giản + rõ ràng

## Mindset

Junior:

> Pattern nào cũng phải dùng

Senior:

> Dùng pattern khi nó giải quyết vấn đề thật

## Câu hỏi thường gặp (Interview)

### 1. Repository Pattern dùng để làm gì?

Repository hữu ích khi domain cần collection/persistence contract độc lập hoặc che query phức tạp có consumer thực; nó không tự tách transaction/domain logic. Với Eloquent CRUD, query object/action thường ít ceremony hơn một repository CRUD một-một.

### 2. Service Layer khác gì Repository?

Use case/application service điều phối actor, transaction, domain rule và port; repository là một adapter/port persistence khi abstraction có giá trị. Đừng để service chỉ forward 1 dòng hoặc repository bắt đầu sở hữu workflow.

### 3. Có nên dùng Repository cho mọi model không?

Không theo mặc định. Cần bằng chứng như nhiều storage adapter, query có semantics domain, hoặc test seam không thể đạt gọn qua Eloquent; tính cả mapping và bảo trì interface.

### 4. Khi nào nên dùng Service Layer?

Khi workflow có invariant, phối hợp nhiều dependency/transaction hoặc cần entrypoint dùng chung từ HTTP, queue và CLI. Nếu chỉ định dạng response, giữ trong adapter.

### 5. Laravel có cần Repository không?

Không bắt buộc. Eloquent query/model trực tiếp hoàn toàn hợp lý cho CRUD; thêm abstraction chỉ khi nó biểu đạt boundary, không vì Laravel được cho là phải có repository.

## Kết luận

Repository và Service không phải là “bắt buộc”.

> Chúng là công cụ – dùng đúng thì mạnh, dùng sai thì rối.

Senior không dùng nhiều pattern hơn,
Senior dùng **đúng pattern**.
