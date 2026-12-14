---
title: "Large Class – Khi một class “ôm” quá nhiều trách nhiệm"
excerpt: "Nhận diện Large Class qua cohesion, nhóm state và change history; phân biệt class thực sự ôm nhiều policy với file dài nhưng vẫn cohesive."
category: Refactoring
date: 2026-03-08
order: 6
image: /prezet/img/ogimages/series-refactoring-large-class.webp
---

> **Large Class** là một code smell xảy ra khi một class chứa quá nhiều thuộc tính (fields), phương thức (methods) hoặc dòng code. Điều này khiến class trở nên khó hiểu, khó maintain và dễ phát sinh bug khi thay đổi.

## Vấn đề (Problem)

Một class trở nên quá lớn khi nó:

* Có quá nhiều methods (logic bị nhồi nhét)
* Có nhiều fields không liên quan chặt chẽ với nhau
* Xử lý nhiều trách nhiệm khác nhau (vi phạm Single Responsibility Principle)
* Khó đọc, khó test và khó reuse

Độ dài, số property và số method chỉ là tín hiệu để xem xét. Bằng chứng mạnh hơn là nhiều nhóm method dùng những state khác nhau, class thay đổi vì actor/policy không liên quan, hoặc test một behavior phải dựng nhiều collaborator ngoài phạm vi đó.

## Nguyên nhân (Root Causes)

* Ban đầu class nhỏ và đơn giản
* Theo thời gian, feature mới liên tục được thêm vào
* Dev có xu hướng:

  * “Tiện tay” thêm vào class cũ thay vì tạo class mới
  * Ngại refactor vì sợ ảnh hưởng hệ thống
* Thiếu design rõ ràng ngay từ đầu

📌 Giống như **Long Method**, vấn đề này thường bị bỏ qua cho đến khi quá muộn.

## Cách xử lý (Refactoring Strategies)

### 1. Extract Class

Tách một phần logic + dữ liệu sang class mới.

```php
class User {
    public $name;
    public $email;

    public function sendEmail() {}
    public function generateReport() {}
}
```

➡️ Refactor:

```php
class User {
    public $name;
    public $email;
}

class UserMailer {
    public function sendEmail(User $user) {}
}

class UserReport {
    public function generate(User $user) {}
}
```

### 2. Tách theo ownership và invariant

SRP không đòi hỏi Entity chỉ giữ data hoặc mọi business logic chuyển sang Service. Giữ behavior tại object sở hữu invariant; tách persistence, formatting hoặc integration khi chúng có contract/lifecycle/owner riêng. Tránh thay một God Class bằng chuỗi `Manager/Handler/Processor` không có boundary thực.

### 3. Tách theo Domain (Domain-driven thinking)

Tách theo policy và owner thực, không theo danh từ nghe có vẻ kiến trúc. Authentication có thể là use case phối hợp identity provider và session; authorization có thể là policy của resource; payment có thể sở hữu state machine/transaction; notification thường là side effect có retry. Không chuyển tất cả sang `*Service` mặc định: mỗi boundary mới cần contract, lifecycle hoặc lý do thay đổi riêng.

### 4. Reduce Field Scope

* Xóa các field không cần thiết
* Di chuyển field sang class phù hợp hơn

## Dấu hiệu nhận biết (Signs)

* Class dài hàng trăm dòng
* Tên class mơ hồ (Manager, Helper, Service)
* Có nhiều method không liên quan nhau
* Khi sửa 1 chỗ → sợ ảnh hưởng nhiều chỗ khác

## Best Practices

* Ưu tiên composition hơn là nhồi nhét
* Luôn tự hỏi: “Logic này có thuộc về class này không?”
* Review code định kỳ
* Kết hợp với:

  * Extract Method
  * Extract Interface
  * Dependency Injection

## Kết luận

**Large Class** là một trong những code smell phổ biến nhất khi hệ thống phát triển lâu dài.

👉 Đừng refactor chỉ vì file dài. Tách khi có change scenario cụ thể: nhóm state/hành vi có cohesion riêng, client cần capability khác nhau, hoặc rủi ro thay đổi hiện tại vượt chi phí migration. Bảo toàn contract trước khi phân chia ownership.

## Tìm nhóm responsibility bằng field-method affinity

Lập bảng method → field/dependency sử dụng. Những method thường dùng cùng một nhóm state là ứng viên cho component, nhưng cần xác nhận chúng cùng policy/owner; hai feature có thể dùng chung field `id` mà vẫn không thuộc cùng abstraction. Lịch sử PR cho thấy các nhóm thay đổi cùng hay độc lập là tín hiệu bổ sung.

Trước khi Extract Class, xác định ai sở hữu dữ liệu và invariant sau khi tách. Nếu class mới chỉ forwarding mọi method về class cũ, chưa giảm coupling. Nếu dữ liệu cần đồng bộ hai chiều, xác định source of truth và transaction/update order; tránh duplicate mutable state.

Với Eloquent model, relation, casts, observers, factories, serialization, mass assignment và query scopes là public behavior thực tế. Di chuyển method có thể thay event timing hoặc query count; kiểm tra integration tests và API/resource output. Không tách persistent entity chỉ để class count đẹp hơn.
