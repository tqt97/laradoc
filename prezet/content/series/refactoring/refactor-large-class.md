---
title: "Refactor Large Class - Extract Class, Subclass, Interface và Tách GUI - Domain"
excerpt: "Cách refactor Large Class hiệu quả với Extract Class, Extract Subclass, Extract Interface và tách GUI - Domain, bám sát chuẩn refactoring, có ví dụ before/after dễ hiểu."
category: Refactoring
date: 2026-03-08
order: 7
image: /prezet/img/ogimages/series-refactoring-refactor-large-class.webp
---

> Large Class là tín hiệu để xem xét cohesion, change history và state ownership; không phải yêu cầu refactor tức thì chỉ vì số dòng.

Bài này tập trung vào các kỹ thuật chuẩn:

* Extract Class
* Extract Subclass
* Extract Interface
* Separate GUI và Domain Data

🎯 Mục tiêu: giảm độ phức tạp, dễ đọc, dễ maintain và tránh technical debt.

## 1. Extract Class

**Khi nào dùng**

Extract Class giúp bạn tách một phần behavior của class lớn sang component riêng.

**Vấn đề (Problem)**

Khi một class làm việc của 2 class → code trở nên awkward (khó hiểu, khó maintain)

```php
class User {
    public $name;
    public $email;

    public function save() {
        // save user
    }

    public function sendEmail() {
        // send email
    }
}
```

👉 Vấn đề: User đang làm cả data + email logic

**Giải pháp (Solution)**

Tạo class mới và chuyển các field + method liên quan sang đó.

```php
class User {
    public $name;
    public $email;

    public function save() {
        // save user
    }
}

class UserMailer {
    public function send(User $user) {
        // send email
    }
}
```

✔️ Tách rõ responsibility, dễ mở rộng hơn

## 2. Extract Subclass hay Strategy?

**Khi nào dùng**

Extract Subclass phù hợp khi một subtype có contract “is-a” ổn định, được dùng bởi caller polymorphic và một nhóm behavior/state chỉ thuộc subtype. Nếu các cách xử lý là thuật toán hoán đổi được, thường dùng composition/Strategy thay vì kế thừa.

**Vấn đề (Problem)**

Một class có feature chỉ dùng trong vài case → làm code bị nhiễu

```php
class Payment {
    public function pay($type) {
        if ($type === 'credit') {
            // xử lý credit
        }

        if ($type === 'paypal') {
            // xử lý paypal
        }
    }
}
```

👉 Hai phương thức thanh toán không mặc nhiên là subtype của nhau. Tạo subclass chỉ để xóa `if` có thể làm yếu LSP và giữ một base class không có contract chung.

**Giải pháp phù hợp hơn ở ví dụ này: Strategy/composition**

```php
interface PaymentMethod
{
    public function authorize(Money $amount, OrderId $orderId): AuthorizationResult;
}

final class Checkout
{
    public function __construct(private PaymentMethod $paymentMethod) {}

    public function pay(Money $amount, OrderId $orderId): AuthorizationResult
    {
        return $this->paymentMethod->authorize($amount, $orderId);
    }
}
```

✔️ Chọn implementation ở composition root; contract phải giữ semantics về decline, timeout, retry và idempotency.

## 3. Extract Interface

**Khi nào dùng**

Extract Interface giúp định nghĩa danh sách các operation mà client có thể sử dụng.

**Vấn đề (Problem)**

Client cần một capability ổn định và nhiều implementation phải đáp ứng cùng semantics. Trùng tên method/shape không đủ chứng minh hai class chia sẻ contract; interface không phải công cụ DRY đơn thuần.

```php
class FileLogger {
    public function logInfo() {}
    public function logError() {}
}

class DbLogger {
    public function logInfo() {}
    public function logError() {}
}
```

👉 Vấn đề: duplicated contract

**Giải pháp (Solution)**

Tách phần chung đó thành interface riêng

```php
interface LoggerInterface
{
    public function log(string $level, string $message): void;
}

final class FileLogger implements LoggerInterface
{
    public function log(string $level, string $message): void
    {
        // Ghi theo format file; cả implementation phải tuân cùng semantics.
    }
}

final class DbLogger implements LoggerInterface
{
    public function log(string $level, string $message): void
    {
        // Ghi theo format DB; xử lý lỗi/độ bền phải được định nghĩa trong contract.
    }
}
```

✔️ Làm dependency rõ nếu caller thực sự cần abstraction và implementation thay thế được; test contract, không chỉ signature.

## 4. Separate GUI và Domain Data

**Khi nào dùng**

Khi một class chịu trách nhiệm cả GUI và domain logic

**Vấn đề (Problem)**

Page tự truy vấn và quyết định discount sẽ trộn presentation, persistence và policy:

```php
final class UserProfilePage
{
    public function render(int $userId): string
    {
        $user = User::query()->findOrFail($userId);
        $discount = $user->calculateDiscount();
        return '<h1>' . $user->name . '</h1><p>' . $discount . '</p>';
    }
}
```

👉 Vấn đề: trộn UI + business logic

**Giải pháp (Solution)**

Tách domain ra class riêng và đồng bộ dữ liệu nếu cần

```php
final readonly class UserProfileViewData
{
    public function __construct(
        public string $name,
        public int $discountPercent,
    ) {}
}

final class UserProfilePage
{
    public function render(UserProfileViewData $viewData): string
    {
        $name = htmlspecialchars($viewData->name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        return sprintf('<h1>%s</h1><p>%d%%</p>', $name, $viewData->discountPercent);
    }
}
```

Application layer tải user, áp dụng policy ở domain owner và tạo view data; page chỉ render. HTML escaping vẫn thuộc output boundary. Ví dụ lược bỏ controller/authorization để tập trung vào trách nhiệm.

## Tổng kết nhanh

| Technique             | Ý nghĩa                               |
| --------------------- | ------------------------------------- |
| Extract Class         | Tách một phần behavior sang class mới |
| Extract Subclass      | Tạo subtype khi contract thay thế được; không chỉ để bỏ nhánh |
| Extract Interface     | Định nghĩa contract dùng chung        |
| Separate GUI & Domain | Tách UI và business logic             |

## Best Practices

* Luôn kiểm tra dấu hiệu **class làm quá nhiều việc**
* Tách theo responsibility, không tách theo cảm tính
* Interface chỉ nên chứa thứ client thực sự cần
* Tránh subclass nếu composition là đủ
* Refactor nhỏ, test liên tục

## Mẹo thực tế

* Class có nhiều nhóm method khác nhau → nghĩ tới Extract Class
* Có logic chỉ chạy ở subtype với contract thay thế hợp lệ → cân nhắc Extract Subclass; các thuật toán thay thế thường dùng composition
* Nhiều client cần một contract semantics chung → cân nhắc Extract Interface
* UI dính business → tách ngay

## Đánh giá

Các kỹ thuật này giúp:

* Giảm độ phức tạp của class
* Tránh duplicate logic
* Dễ maintain và mở rộng

👉 Đây là nền tảng quan trọng để code tiến tới clean architecture.

## Kết luận

Large Class là một trong những code smell phổ biến nhất.

Giải pháp không phải viết lại toàn bộ, mà là:

* Tách đúng phần
* Giữ logic rõ ràng
* Refactor từng bước

Clean code là quá trình liên tục, không phải một lần duy nhất 🚀

## Tách class mà không tạo thêm một God Service

Extract Class bắt đầu từ một cụm field/method có cohesion, rồi định nghĩa API hẹp cho caller. Chuyển state ownership và các mutation liên quan cùng nhau; nếu caller vẫn đọc/ghi field cũ trực tiếp thì encapsulation chưa được cải thiện. Thay từng caller, dùng adapter tạm khi cần compatibility và xóa đường cũ sau khi migration xong.

Extract Subclass không phải kỹ thuật mặc định để xóa `if`. Dùng khi subtype thỏa base contract theo LSP và caller cần polymorphism trên cùng abstraction. Với payment methods, output/error/retry semantics khác provider nên thường định nghĩa port `PaymentMethod`/`Authorizer` và compose implementation, không tạo `CreditPayment extends Payment` chỉ để biến `if` thành class.

Extract Interface khi consumer cần contract thay thế được; cùng method names chưa chứng minh semantics tương thích. Ghi rõ timeout, idempotency, null/error outcomes và test implementations bằng contract suite.

Tách UI khỏi domain không có nghĩa mọi field phải public hoặc mọi business behavior dồn vào “Domain Service”. UI/HTTP adapter chuyển input thành command/view data; domain owner giữ invariant; output encoding/authorization/query loading vẫn cần boundary riêng.

## Rollout tách class trong Laravel

Nếu model/table/API contract không đổi, thường có thể migrate call site theo từng PR. Nếu đổi serialization, queue payload, event schema, database column hoặc public method được package khác gọi, thêm compatibility layer/version trước và gỡ sau. Worker cũ có thể chạy song song với code mới; không đổi class name/serialized object payload mà không xét queued jobs đang tồn tại.
