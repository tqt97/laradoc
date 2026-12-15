---
title: "Observer Pattern trong PHP: Subject, Observer và ranh giới với Laravel Events"
excerpt: "Phân tích hợp đồng SplSubject/SplObserver, thứ tự notify, lỗi observer và khác biệt giữa Observer đồng bộ, Laravel Event, Eloquent Observer cùng queued listener."
date: 2026-04-18
category: Design pattern
image: /prezet/img/ogimages/blogs-design-pattern-observer-pattern-laravel-events.webp
tags: [design-patterns, php, laravel, events, clean-code, architecture]
---

Observer là một cách biểu diễn quan hệ một-nhiều: một Subject giữ danh sách subscriber và thông báo cho họ khi một sự kiện trong vòng đời của Subject xảy ra. Đây là cơ chế phân phối lời gọi; bản thân pattern không tạo queue, retry, durability hay bảo đảm giao dịch.

## 1. Observer Pattern là gì?

Subject sở hữu danh sách Observer và quyết định thời điểm gọi `notify()`. Observer nhận tham chiếu đến Subject hoặc một event bất biến để phản ứng. Cần xác định rõ observer chạy đồng bộ hay bất đồng bộ, có được thêm/bỏ trong lúc notify không, và lỗi của một observer ảnh hưởng tới các observer sau như thế nào.

## 2. Observer "Thuần" trong PHP

PHP cung cấp sẵn interface `SplSubject` và `SplObserver` để bạn triển khai pattern này một cách chuẩn mực.

```php
<?php

final class OrderPlacedSubject implements SplSubject
{
    /** @var SplObserver[] */
    private array $observers = [];

    public function __construct(private readonly int $orderId) {}

    public function attach(SplObserver $observer): void
    {
        $this->observers[spl_object_id($observer)] = $observer;
    }

    public function detach(SplObserver $observer): void
    {
        unset($this->observers[spl_object_id($observer)]);
    }

    public function notify(): void
    {
        // Snapshot: attach/detach trong callback chỉ có hiệu lực ở lần notify kế tiếp.
        foreach (array_values($this->observers) as $observer) {
            $observer->update($this);
        }
    }

    public function orderId(): int
    {
        return $this->orderId;
    }
}

final class AuditOrderObserver implements SplObserver
{
    public function update(SplSubject $subject): void
    {
        if (!$subject instanceof OrderPlacedSubject) {
            throw new InvalidArgumentException('Unexpected subject');
        }

        // Ghi audit đồng bộ; exception sẽ dừng notify và truyền về caller.
        error_log('Order placed: '.$subject->orderId());
    }
}
```

PHP `SplSubject` yêu cầu triển khai `attach`, `detach`, `notify`; `SplObserver` yêu cầu `update(SplSubject $subject)`. Ví dụ dùng object ID để tránh đăng ký cùng instance lặp lại. Snapshot xác định hành vi nếu observer sửa danh sách trong callback. Cách xử lý exception là một policy: ví dụ trên fail-fast, nên observer lỗi sẽ ngăn các observer còn lại chạy. Nếu cần cô lập lỗi, phải bắt lỗi từng observer và có logging/metrics; không nên âm thầm nuốt exception.

## 3. Laravel có ba cơ chế liên quan, không đồng nghĩa

| Cơ chế | Quan hệ và thời điểm | Hợp với |
|---|---|---|
| `SplSubject`/`SplObserver` | Subject gọi subscriber trực tiếp, thường đồng bộ trong cùng process | PHP domain object cần subscription động, không phụ thuộc framework |
| Laravel Event/Listener | Event biểu diễn điều đã xảy ra; dispatcher tìm listener đã đăng ký | Tách publisher khỏi nhiều consumer trong ứng dụng |
| Eloquent Observer | Callback gắn với lifecycle của model như `created`/`updated` | Phản ứng với thao tác model; không thay thế domain event |

Laravel Event không phải “Observer trên đỉnh cao” theo nghĩa tự động asynchronous. Listener chỉ chạy nền khi được cấu hình queue (chẳng hạn implements `ShouldQueue`) và worker đang hoạt động. Khi event phát bên trong transaction, cần chọn rõ listener chạy sau commit nếu nó phụ thuộc dữ liệu đã commit. Queue có thể giao lại job; handler cần idempotent khi side effect không được phép lặp.

## 4.Câu hỏi nhanh

## 4. Chọn cơ chế theo contract

- Dùng Observer thuần khi subscription là một phần của object và vòng đời subscriber nằm trong cùng process.
- Dùng domain event khi muốn công bố một sự kiện nghiệp vụ mà publisher không cần biết consumer cụ thể. Đặt event ở application/domain boundary phù hợp, tránh biến mọi thay đổi model thành event nghiệp vụ.
- Dùng Eloquent Observer cho phản ứng kỹ thuật gắn với lifecycle model. Bulk query như `Model::where(...)->update(...)` không hydrate từng model nên không phát các model event tương ứng.
- Dùng queue khi chấp nhận eventual consistency và đã thiết kế retry, idempotency, timeout, dead-letter/monitoring cùng hành vi sau commit. Queue là lựa chọn vận hành riêng, không phải thuộc tính của Observer.

Observer làm giảm phụ thuộc trực tiếp giữa publisher và subscriber, nhưng tăng phụ thuộc ẩn vào đăng ký, thứ tự, lỗi và side effect. Vì vậy cần test cả trường hợp không có observer, nhiều observer, observer lỗi và đăng ký lặp; với Laravel, kiểm tra event dispatch và queue riêng.
