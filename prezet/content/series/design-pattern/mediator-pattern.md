---
title: "Mediator Pattern - Nhạc trưởng của hệ thống"
excerpt: "Tìm hiểu Mediator Pattern - cách giảm sự phụ thuộc giữa các đối tượng bằng một trung gian điều phối."
category: Design pattern
date: 2026-04-13
order: 37
image: /prezet/img/ogimages/series-design-pattern-mediator-pattern.webp
---

> Pattern thuộc nhóm **Behavioral Pattern (Hành vi)**

## 1. Problem & Motivation

Các đối tượng tương tác trực tiếp (nhiều-nhiều) gây rối rắm. Khi thay đổi một class, bạn phải sửa hàng loạt class khác.

## 2. Định nghĩa

**Mediator Pattern** thay thế các kết nối trực tiếp bằng một đối tượng trung gian (Mediator) chịu trách nhiệm điều phối.

## 3. Implementation

```php
interface ChatMediator
{
    public function join(User $user): void;
    public function send(string $message, User $sender): void;
}

final class ChatRoom implements ChatMediator
{
    /** @var list<User> */
    private array $users = [];

    public function join(User $user): void
    {
        $this->users[] = $user;
    }

    public function send(string $message, User $sender): void
    {
        foreach ($this->users as $user) {
            if ($user !== $sender) {
                $user->receive($sender->name() . ': ' . $message);
            }
        }
    }
}

final class User
{
    public function __construct(
        private string $displayName,
        private ChatMediator $mediator,
    ) {}

    public function name(): string { return $this->displayName; }
    public function send(string $message): void { $this->mediator->send($message, $this); }
    public function receive(string $message): void { echo $message . "\n"; }
}

$room = new ChatRoom();
$alice = new User('Alice', $room);
$bob = new User('Bob', $room);
$room->join($alice);
$room->join($bob);
$alice->send('Hello');
```

## 4. Liên hệ Laravel

`Event Dispatcher` có thể đóng vai trò trung gian giữa publisher và listeners, nhưng event dispatch thường gần pub/sub hơn Mediator đồng bộ cổ điển. Delivery và ordering phụ thuộc cách dispatch/queue được cấu hình.

## 5. Kết luận

Dùng Mediator khi bạn muốn giảm Coupling giữa các đối tượng trong một hệ thống phức tạp.

## Thực hành và giới hạn

Mediator giúp giảm quan hệ nhiều-nhiều giữa các component, nhưng mediator rất dễ trở thành nơi chứa toàn bộ business logic. Giữ mediator ở vai trò điều phối; nghiệp vụ quan trọng nên nằm trong use case/service có test riêng.

Trong hệ thống Laravel, event dispatcher có thể thay mediator khi giao tiếp không cần response ngay. Nếu caller cần kết quả đồng bộ và thứ tự rõ ràng, một application service thường minh bạch hơn.

## Mediator giảm liên kết trực tiếp nhưng có nguy cơ thành trung tâm biết tất cả

Mediator phù hợp khi nhiều colleague cần phối hợp theo protocol chung; nó gom policy giao tiếp vào một nơi. Nếu mọi thay đổi nhỏ đều yêu cầu sửa mediator, hoặc mediator chứa nhánh theo từng concrete colleague, đó là god object. Chia mediator theo use case/aggregate và giữ message contract nhỏ.

Event dispatcher thường là pub/sub bất đồng bộ hoặc đồng bộ tùy framework; Mediator cổ điển có thể điều phối request/response trực tiếp giữa các thành phần. Không dùng tên pattern để suy ra delivery guarantees. Cần xác định ordering, reentrancy, recursion, failure propagation và transaction boundary.

Test mediator với các tương tác hợp lệ/không hợp lệ, tránh test chỉ xác nhận method được gọi. Với event phát sau khi DB commit, lỗi gửi event cần outbox hoặc retry bền vững; callback in-process không bảo đảm process crash safety.
