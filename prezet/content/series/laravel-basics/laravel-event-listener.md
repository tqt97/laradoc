---
title: "Events và Listeners trong Laravel: Sync, Queue và After-Commit"
excerpt: "Phân biệt domain event với integration event; hiểu synchronous listener, queue, transaction timing, duplicate delivery và khi nào cần outbox."
date: 2026-04-17
category: Laravel
image: /prezet/img/ogimages/series-laravel-basics-laravel-event-listener.webp
tags: [laravel, event, listener, architecture, event-driven]
order: 15
---

Trong một hệ thống thực tế, bạn sẽ gặp tình huống như:

* User đăng ký → gửi email
* Order tạo → trừ tồn kho → gửi notification → log

Nếu viết trực tiếp trong controller:

Code sẽ:

* Dài
* Khó maintain
* Khó mở rộng

## Laravel event không tự làm hệ thống bất đồng bộ

### Event

Thông điệp mô tả việc đã xảy ra, thường mang identifier/value cần cho consumer.

Ví dụ:

* UserRegistered
* OrderCreated

### Listener

Consumer được đăng ký để phản ứng với event; không mặc định là async.

Ví dụ:

* SendWelcomeEmail
* UpdateInventory

Mặc định, event dispatcher gọi listener đồng bộ trong process hiện tại. Listener chỉ chạy nền khi nó được queue (ví dụ implements `ShouldQueue`) và có worker hoạt động. Queue làm thay đổi thời điểm, retry và cách quan sát lỗi, không chỉ đổi cú pháp.

## Flow hoạt động

```txt
Event xảy ra → Dispatch → Listener xử lý
```

## Tạo Event & Listener

```bash
php artisan make:event UserRegistered
php artisan make:listener SendWelcomeEmail
```

## Ví dụ thực tế

### Dispatch event

```php
UserRegistered::dispatch($user);
```

### Listener

```php
class SendWelcomeEmail
{
    public function handle(UserRegistered $event): void
    {
        // gửi email
    }
}
```

## Tại sao nên dùng Event?

### Không dùng event

```php
// Controller
User::create($data);
Mail::send(...);
Log::info(...);
```

Tight coupling

### Dùng event

```php
UserRegistered::dispatch($user);
```

Decoupled

## Event + Queue = Powerful

Bạn có thể queue listener:

```php
class SendWelcomeEmail implements ShouldQueue
```

Async + decoupled

## Real Case Production

### Case: Order System

Event:

* OrderCreated

Listeners:

* SendEmail
* UpdateInventory
* PushNotification
* LogActivity

Dễ mở rộng

## Khi nào nên dùng Event?

### Nên dùng khi

* Có nhiều hành động sau một sự kiện
* Muốn tách logic
* Cần mở rộng dễ dàng

### Không nên dùng khi

* Logic đơn giản
* Không cần decouple

## Transaction, delivery và tính lặp an toàn

Nếu event được dispatch trước khi transaction commit, listener/worker có thể đọc chưa thấy record hoặc vẫn xử lý dù transaction sau đó rollback. Dùng `ShouldDispatchAfterCommit` cho event cần chờ commit, `ShouldQueueAfterCommit`/`after_commit` cho queued listener, hoặc dispatch job `->afterCommit()`.

Sau commit vẫn còn khe hở: process có thể chết sau DB commit nhưng trước khi publish event. Khi sự kiện bắt buộc phải được giao, ghi outbox row trong cùng transaction rồi có publisher retry; listener deduplicate theo event ID. Không dựa vào queue/event để bảo đảm exactly-once side effect.

Queued listener có thể được retry; handler cần idempotent. Phân biệt lỗi retry được (timeout/provider unavailable) với lỗi dữ liệu/permanent, cấu hình attempts/backoff và failed job monitoring. Payload nên nhỏ, có version; truyền identifier rồi tải trạng thái hiện tại thay vì serialize cả object có thể stale.

## Event là fact, command là yêu cầu

`OrderPlaced` diễn tả điều đã xảy ra; `PlaceOrder` yêu cầu thực hiện điều gì đó. Listener phản ứng với fact, không nên âm thầm trở thành nơi quyết định workflow quan trọng mà producer cần biết kết quả ngay. Nếu bước trừ tồn kho là invariant bắt buộc để đơn hàng hợp lệ, gọi use case/orchestrator và xử lý kết quả rõ; phát event cho side effect phụ như analytics/email.

Event public giữa bounded context cần schema/version ổn định, event ID, occurred-at và subject ID; tránh serialize nguyên Eloquent model khiến payload phình và gắn chặt class nội bộ. Consumer phải chấp nhận duplicate/out-of-order nếu transport cho phép; dùng inbox/deduplication key và kiểm tra version. Không đổi semantics event khi consumer cũ còn chạy.

Listener đồng bộ chạy trong request và exception có thể làm request thất bại sau khi domain action đã ghi một phần nếu không có transaction chung. Queued listener tách latency nhưng không thể trả lỗi consumer cho request ban đầu. Chọn semantics này theo yêu cầu caller và ghi rõ trong contract.

## Discovery, registration và vận hành

Laravel có thể auto-discover event/listener theo convention hoặc dùng event cache khi deploy; kiểm tra `event:list` và cache khi listener vừa thêm nhưng không chạy. Queued listener cần worker, retry/backoff/timeout và failed-job handling. Sau deploy phải restart worker; backlog chứa serialized event/model cũ cần tương thích.

Đo event phát ra, listener thành công/thất bại, queue age và độ trễ từ `occurred_at` đến handled. Log event ID/correlation ID, không log payload nhạy cảm. Replay cần quyền vận hành, idempotency và quy trình tránh phát side effect trùng.

## Chọn event hay gọi trực tiếp?

Gọi use case/service trực tiếp khi caller cần kết quả hoặc lỗi ngay. Dùng event khi biểu đạt một sự kiện đã xảy ra và nhiều consumer độc lập có lý do đăng ký. Nếu producer cần biết mọi consumer đã thành công thì event có thể không phải abstraction phù hợp.

## Bài tập ôn tập

Order được commit nhưng tiến trình chết trước khi gửi `OrderPlaced`: mô tả cách phát hiện và khôi phục. Sau đó cho listener email timeout sau khi provider đã nhận thư; thiết kế idempotency, quan sát trạng thái và cách xử lý replay.

## Tài liệu tham khảo

* [Events – Laravel 13](https://laravel.com/docs/13.x/events)
* [Queues – Laravel 13](https://laravel.com/docs/13.x/queues)

## Anti-pattern

* **Overuse event**: Mọi thứ đều event → khó debug

* **Business logic trong listener quá nhiều**: Khó maintain

* **Không dùng queue cho listener nặng**: Block system

## Performance Tips

* Queue listener nặng
* Log event
* Monitor hệ thống

## Mindset Senior

Junior:

> Event để tách code

Senior:

> Event để xây dựng hệ thống loosely coupled và scalable

## Câu hỏi thường gặp (Interview)

<details open>
<summary>1. Event là gì?</summary>

Là fact bất biến trong ngôn ngữ domain (ví dụ `OrderPlaced` sau khi đơn được xác nhận), mang định danh để consumer phản ứng; không phải tên khác cho mọi lời gọi method.

</details>

<details open>
<summary>2. Listener là gì?</summary>

Là consumer được dispatcher gọi đồng bộ hoặc queue tùy cấu hình; cần failure policy, idempotency và quan sát riêng nếu xử lý async.

</details>

<details open>
<summary>3. Khi nào nên dùng Event?</summary>

Khi producer phát một fact và consumer phản ứng độc lập; nếu producer cần kết quả bắt buộc ngay, orchestration/service call thường rõ hơn.

</details>

<details open>
<summary>4. Event có thể kết hợp với Queue không?</summary>

Có, listener cần queue contract và worker. Async tạo eventual delivery/duplicate/retry, không phải guarantee exactly-once.

</details>

<details open>
<summary>5. Event-driven architecture là gì?</summary>

Là kiến trúc giao tiếp qua event contract; nó giảm temporal coupling nhưng tăng yêu cầu schema evolution, ordering, observability, deduplication và replay.

</details>

## Kết luận

Event giúp bạn:

* Tách logic
* Dễ mở rộng
* Xây dựng hệ thống scalable

Đây là nền tảng cho microservices.
