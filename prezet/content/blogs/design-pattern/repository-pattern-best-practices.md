---
title: "Repository Pattern: Đặt abstraction ở ranh giới dữ liệu nào?"
excerpt: "Phân biệt query reuse, persistence port và repository domain; đánh giá trade-off với Eloquent mà không biến mọi truy vấn thành lớp chuyển tiếp."
date: 2026-04-18
category: Design pattern
image: /prezet/img/ogimages/blogs-design-pattern-repository-pattern-best-practices.webp
tags: [design-patterns, php, laravel, database, clean-code, architecture]
---

Repository là abstraction để domain/use case làm việc với tập aggregate hoặc persistence contract mà không phụ thuộc chi tiết lưu trữ. Trong Laravel, Eloquent đã cung cấp Active Record, query builder, relation loading và persistence. Vì vậy, thêm `UserRepository::find()` chỉ bọc `User::find()` thường tăng indirection mà không tạo ranh giới hữu ích.

## Ba vấn đề khác nhau hay bị gọi là Repository

1. **Query reuse:** một query/report phức tạp dùng ở nhiều nơi. Query object/read service hoặc scope có thể đủ; không nhất thiết cần generic repository.
2. **Persistence boundary:** use case cần phụ thuộc port ổn định, còn Eloquent là adapter. Interface trả domain model/value, không để `Builder`/Eloquent model rò qua boundary nếu mục tiêu là tách domain thật.
3. **Aggregate repository (DDD):** load/save aggregate theo invariant. Nó không nhất thiết cung cấp `all()`, `where()`, `orderBy()` tổng quát; collection query/report thường là read model riêng.

## Chọn theo yêu cầu thay đổi

Repository hợp lý khi persistence boundary là rủi ro/điểm thay đổi thực tế: nhiều adapter được sử dụng, domain cần độc lập khỏi ORM, transaction/load aggregate cần được kiểm soát, hoặc contract giúp test use case không phụ thuộc DB. Không tạo chỉ vì “5 controller có cùng `latest()->take(10)`”; có thể dùng query object/chunk chia sẻ, paginate, policy caching và data scope trực tiếp.

Đổi từ MySQL sang API/NoSQL không chỉ thay class implementation. Transaction, consistency, pagination, uniqueness, locking và failure model có thể đổi; interface quá giống `find/save/all` che mất khác biệt đó. Abstraction phải diễn đạt semantics mà use case cần, không hứa khả năng thay nguồn miễn phí.

## Ví dụ port hẹp

```php
interface PendingPaymentStore
{
    public function claim(string $attemptId, int $expectedVersion): ?PaymentAttempt;
    public function saveOutcome(PaymentAttempt $attempt, int $expectedVersion): bool;
}
```

Port này biểu đạt claim có version và conditional save — behavior cần cho use case — thay vì lộ `Builder`. Eloquent adapter cần transaction/index/affected-row semantics phù hợp. Nếu chỉ có một ứng dụng Laravel, có thể để interface trong use case/domain module và bind adapter trong composition root; không cần tạo interface cho từng model mặc định.

## Test strategy: mock không thay DB correctness

Mock port kiểm use case quyết định đúng khi claim fail/provider timeout. Nó không kiểm SQL, constraint, isolation, query plan, eager loading hay lock. Adapter cần integration test trên DB engine tương ứng cho concurrent claim, transaction rollback, unique key và query behavior. SQLite test có thể không mô phỏng lock/isolation của MySQL/PostgreSQL production.

## Ranh giới query và unit of work

Tránh `Repository<T>` generic có mọi filter/sort tùy ý: caller khi đó vẫn điều khiển persistence query qua abstraction. Tránh trả collection chưa rõ eager loading khiến N+1 xuất hiện bên ngoài. Đặt pagination, selected fields, tenant scope và consistency expectation vào method/use case rõ ràng.

Với bulk reporting, read model/query service trả projection có thể phù hợp hơn aggregate repository. Với cập nhật nghiệp vụ nhiều row, use case sở hữu transaction/invariant; repository không nên tự mở transaction ở mỗi method khiến caller không thể bảo vệ atomic workflow.

Quyết định tốt là lớp nhỏ nhất thể hiện ownership và failure semantics cần giữ ổn định. Nếu bỏ repository mà behavior/test không đổi, có thể nó chưa tạo giá trị; nếu use case đang phụ thuộc ORM ở mọi đường, abstraction có thể giảm coupling nhưng cần tính rõ chi phí mapping và query capability bị mất.
