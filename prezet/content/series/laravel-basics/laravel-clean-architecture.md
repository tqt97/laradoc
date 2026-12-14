---
title: "Clean Architecture trong Laravel: Ranh giới phụ thuộc và trade-off"
excerpt: "Tổ chức use case, domain và adapter trong Laravel mà không biến mọi CRUD thành nhiều lớp; xem dependency rule, transaction boundary và chi phí abstraction."
date: 2026-05-12
category: Laravel
image: /prezet/img/ogimages/series-laravel-basics-laravel-clean-architecture.webp
tags: [laravel, clean architecture, system design, architecture]
order: 24
---

Khi business rule thay đổi thường xuyên hoặc nhiều adapter cần phối hợp, ranh giới kiến trúc có thể giúp kiểm soát coupling. Dự án lớn không tự động cần Clean Architecture:

* Controller quá to
* Model chứa quá nhiều logic
* Code khó test
* Khó scale team

Hãy bắt đầu từ thay đổi gây đau hiện tại; đừng thêm layer chỉ để trông “enterprise”.

## Clean Architecture là gì?

> Là cách tổ chức code theo layer, tách biệt trách nhiệm rõ ràng.

Mục tiêu:

* Dễ maintain
* Dễ test
* Dễ mở rộng

## Các layer cơ bản

### Controller / HTTP adapter (Interface Layer)

* Chuyển HTTP input sang input của use case và map kết quả thành response

Không nên sở hữu domain invariant; phần điều phối nhỏ theo request có thể ở controller nếu chưa cần tách use case.

### Use case (Application Layer)

* Điều phối một hành động của hệ thống
* Quản lý transaction và gọi các port cần thiết

### Domain (Core)

* Business rules
* Entity logic

Quan trọng nhất

### Infrastructure

* Database
* External API

## Dependency rule và flow

```txt
HTTP adapter → Use case → Domain rule
                         ↓ port
                 Infrastructure adapter → DB / API
```

Mũi tên compile-time hướng vào chính sách ổn định hơn. Port có thể là interface mà application/domain sở hữu; adapter Eloquent phụ thuộc vào port. Đây là một cách tổ chức, không phải sơ đồ bắt buộc cho mọi Laravel app.

## Dependency Rule (cốt lõi)

> Layer ngoài phụ thuộc layer trong, không ngược lại

❌ Sai:

* Domain gọi Controller

✅ Đúng:

* Controller gọi Service
* Service gọi Domain

## MVC và Clean Architecture giải quyết việc khác nhau

| MVC | Clean Architecture |
| --- | --- |
| Tổ chức presentation thành Model/View/Controller | Quản lý dependency direction và policy boundary |
| Có thể dùng Eloquent Model | Có thể dùng Eloquent làm adapter ngoài |
| Không quy định toàn bộ domain layering | Thêm lớp/port để cô lập domain khi có lý do |

Hai cách tổ chức có thể cùng tồn tại. Model giàu domain behavior không tự động là “fat model” xấu; câu hỏi là invariant thuộc về đâu và dependency có hướng phù hợp không.

## Ví dụ thực tế

### MVC truyền thống

```php
class UserController
{
    public function register()
    {
        $user = User::create(...);
        Mail::send(...);
    }
}
```

### Clean Architecture

```php
class UserController
{
    public function register(StoreUserRequest $request, RegisterUser $useCase)
    {
        $user = $useCase->handle($request->validated());

        return response()->json(['id' => $user->id], 201);
    }
}
```

```php
class RegisterUser
{
    public function handle(array $input): User
    {
        // Orchestrate domain rule and persistence port.
    }
}
```

## Real Case Production

### Case: Order System

* Controller: nhận request
* Controller/Form Request: parse input, authenticate và authorize request.
* Use case `PlaceOrder`: xác minh quy tắc đặt hàng, phối hợp tồn kho/giá và điều khiển transaction.
* Domain object: giữ invariant như số lượng dương và chuyển trạng thái hợp lệ.
* Adapter Eloquent/payment: thực thi port lưu trữ hoặc gọi dịch vụ ngoài.

Tách rõ ràng → dễ scale

## Ranh giới transaction và side effect

Transaction thường thuộc use case vì nó bao trùm nhiều thao tác lưu trữ cần commit/rollback cùng nhau. Không gửi email hay gọi payment provider bên trong transaction như thể chúng rollback cùng database. Commit trước rồi dispatch job/event; nếu cần đảm bảo DB write và event publish không bị mất khe hở, dùng transactional outbox.

## Cách chọn mức kiến trúc

1. Bắt đầu với route/controller, Form Request, Eloquent và một action/use case khi luồng có nhiều bước.
2. Tạo port khi cần cô lập domain khỏi adapter, thay adapter thực sự, hoặc kiểm thử một ranh giới có giá trị.
3. Giữ query đơn giản gần Eloquent; repository không nên chỉ đổi tên `Model::find()`.
4. Tách module theo business capability và quyền sở hữu dữ liệu trước khi tách service deploy độc lập.
5. Ghi chi phí mới: số abstraction, boilerplate, transaction xuyên module, debugging và onboarding.

## Kiểm thử theo layer

Test domain invariant bằng unit test nếu không cần framework. Test use case với adapter giả cho decision path quan trọng; thêm integration test với DB thật cho transaction, constraint và query behavior. Feature test xác minh HTTP boundary, validation và authorization. Không mock mọi lớp rồi chỉ kiểm tra các method đã được gọi.

## Bài tập ôn tập

Thiết kế use case hoàn tiền đơn hàng. Liệt kê invariant, transaction boundary, call ra provider, hành vi khi provider timeout nhưng thực tế đã nhận yêu cầu, và phương án retry/idempotency. Sau đó vẽ dependency graph và nêu lớp nào có thể bỏ nếu chỉ còn một CRUD đơn giản.

## Tài liệu tham khảo

* [Service Container – Laravel 13](https://laravel.com/docs/13.x/container)
* [Database Transactions – Laravel 13](https://laravel.com/docs/13.x/database#database-transactions)

## Anti-pattern

* **Fat Controller** Chứa toàn bộ logic

* **Fat Model** Model làm quá nhiều việc

* **Over-engineering** Quá nhiều layer không cần thiết

## Khi nào nên dùng Clean Architecture?

### Nên dùng khi

* Project lớn
* Team nhiều người
* Business logic phức tạp

### Không cần khi

* Project nhỏ
* CRUD đơn giản

## Performance Tips

* Không lạm dụng abstraction
* Giữ flow đơn giản

## Mindset Senior

Junior:

> Code chạy là được

Senior:

> Code phải dễ maintain và scale lâu dài

## Câu hỏi thường gặp (Interview)

<details open>
<summary>1. Clean Architecture là gì?</summary>

Là cách đặt business policy ở trong và adapter/framework/database ở ngoài, với dependency source hướng vào. Mục tiêu là bảo vệ rule khỏi thay đổi hạ tầng; chi phí interface/mapping/test doubles chỉ đáng trả khi có boundary thực sự cần bảo vệ.

</details>

<details open>
<summary>2. Dependency rule là gì?</summary>

Source code của inner policy không import concrete outer adapter. Runtime vẫn có thể inject adapter vào inner port qua composition root; dependency inversion không yêu cầu mọi class phải có interface.

</details>

<details open>
<summary>3. Tại sao không nên dùng fat controller?</summary>

Fat controller trộn HTTP parsing, authorization, transaction và domain rule khiến side effect khó thấy. Chuyển orchestration có invariant ra use case; giữ controller mỏng nhưng đừng tạo layer chỉ để đổi tên method.

</details>

<details open>
<summary>4. Clean Architecture khác MVC thế nào?</summary>

MVC tổ chức UI/request/model; Clean Architecture kiểm soát dependency và test boundary. Có thể dùng cả hai: controller/view ở outer layer, Eloquent adapter phía ngoài, use case/domain ở trong khi domain complexity biện minh.

</details>

<details open>
<summary>5. Khi nào không nên dùng Clean Architecture?</summary>

Khi CRUD ổn định, một persistence adapter và rule đơn giản; layer thêm làm navigation/mapping khó hơn giá trị đổi adapter/testability. Bắt đầu đơn giản và thêm boundary khi pain đo được.

</details>

## Kết luận

Clean Architecture giúp bạn:

* Tổ chức code rõ ràng
* Dễ test
* Dễ scale hệ thống

Đây là bước tiến từ developer → architect.
