---
title: "Testing chiến lược cho Laravel: contract, concurrency và độ tin cậy"
excerpt: "Thiết kế test suite Laravel 13 theo rủi ro: unit, feature, database, HTTP boundaries, queue, parallel test, contract test và kiểm thử concurrency."
date: 2026-05-04
category: Advanced Laravel
image: /prezet/img/ogimages/series-laravel-advanced-testing.webp
tags: [laravel, testing, reliability, architecture, quality]
order: 19
---

Test suite tốt không đo bằng số lượng assertion, mà bằng khả năng phát hiện regression quan trọng với thời gian phản hồi hợp lý. Trong Laravel, dùng unit test cho quy tắc thuần, feature test cho hành vi qua HTTP/container/database, và contract/integration test tại ranh giới với dịch vụ ngoài. Không mock mọi thứ: test cần thực thi đúng rủi ro cần bảo vệ.

## 1. Chọn test theo rủi ro và boundary

* **Unit**: value object, policy/domain transition, calculator thuần; nhanh, không boot DB.
* **Feature**: route, middleware, authorization, validation, response và DB thật/test DB; kiểm chứng wiring Laravel.
* **Integration**: adapter database/cache/queue/provider; có thể chạy container/local service tương thích production.
* **Contract**: schema/API/message mà consumer và provider cùng phụ thuộc; tránh breaking change âm thầm.
* **End-to-end**: luồng ít nhưng critical từ client tới hệ thống thật/staging.

Test từ bên ngoài boundary mà caller quan tâm. Nếu refactor tên private method làm test hỏng trong khi hành vi giống, test đang khóa implementation quá chặt.

## 2. Database tests và engine fidelity

`RefreshDatabase` dùng transaction khi schema đã sẵn sàng; test transaction có thể che một số hành vi commit/after-commit. Deadlock, isolation, locking, generated columns, JSON và upsert khác nhau theo engine. Giữ test unit nhanh với SQLite nếu phù hợp, nhưng chạy integration critical trên cùng engine/major version production. Dùng constraint thật để test unique race/idempotency; factory tạo dữ liệu tối thiểu cần thiết.

```php
public function test_an_order_cannot_be_paid_twice(): void
{
    $order = Order::factory()->pendingPayment()->create();

    $this->postJson("/api/orders/{$order->id}/capture", [], [
        'Idempotency-Key' => 'capture-'.$order->id,
    ])->assertSuccessful();

    $this->postJson("/api/orders/{$order->id}/capture", [], [
        'Idempotency-Key' => 'capture-'.$order->id,
    ])->assertSuccessful();

    $this->assertDatabaseCount('payments', 1);
}
```

Test như trên cần fake gateway và assertion rõ về số lần gọi provider/DB effect. Kiểm tra cùng key với body khác trả conflict; hai key khác nhau nhưng cùng order vẫn không tạo hai capture.

## 3. Fake boundary, không fake logic đang kiểm tra

`Http::fake`, `Queue::fake`, `Notification::fake`, `Event::fake` giúp cô lập side effects và assert dispatch. Nhưng `Queue::fake` chỉ chứng minh job được dispatch, không chạy `handle()` hoặc chứng minh worker xử lý được. Viết test job riêng với fake dependency, rồi integration test worker/driver khi độ tin cậy yêu cầu. HTTP fake nên mô phỏng timeout, 429, 5xx, malformed response và retry-after; happy path đơn lẻ không bao phủ failure mode.

## 4. Queue, event và transaction tests

Kiểm tra dispatch sau commit, transaction rollback không để job gửi ra ngoài, job retry không nhân đôi tác động, listener xử lý duplicate event, outbox relay resume và notification locale/queue. Test `afterCommit` bằng cấu hình/cách chạy phù hợp; transaction tự bọc test có thể khiến callback không bao giờ commit thật. Tạo một integration test không bọc transaction khi cần chứng minh commit semantics.

## 5. Concurrency và property-based thinking

Race condition khó tái hiện với hai request tuần tự. Có thể dùng nhiều process/connection tới DB, barrier đồng bộ và test invariant cuối cùng: tồn kho không âm, một idempotency claim, một capture. Không dựa trên sleep để đồng bộ vì test flaky. Nếu concurrency test quá đắt, đặt unique/check constraint ở DB và unit-test state machine, sau đó có integration suite định kỳ.

Với property-based/fuzz test, sinh nhiều input cho parser, money arithmetic, pagination/filter và authorization scope. Bảo vệ invariant chung thay vì liệt kê vài ví dụ. Seed random phải được ghi khi fail để tái lập.

## 6. Parallel testing và test isolation

Laravel có thể tạo test database cho từng parallel process; tài nguyên ngoài DB như Redis keyspace, filesystem directory, test account hoặc webhook endpoint cũng cần namespace theo process token. Tránh test phụ thuộc thứ tự hoặc giờ hệ thống; inject clock và freeze thời gian. Không chạy song song suite đụng chung external sandbox nếu provider không bảo đảm isolation.

## 7. Tốc độ, coverage và CI

Ưu tiên pipeline nhiều lớp: static analysis/format → unit/feature nhanh → integration critical → browser/contract theo lịch hoặc release. Dùng coverage để tìm phần rủi ro chưa được thực thi, không đặt coverage threshold như mục tiêu chất lượng duy nhất. Profile test chậm, giảm boot/factory dư, giữ test độc lập và dễ chạy cục bộ. Failure cần có log/trace nhưng không làm lộ secrets.

## 8. Bài tập ôn tập

Thiết kế test matrix cho webhook thanh toán: signature hợp lệ/sai, duplicate event, event sai thứ tự, timeout DB, transaction rollback, replay và trạng thái payment `unknown`. Với mỗi case, chọn test layer, fake cần dùng, invariant và giới hạn môi trường. Tài liệu: [Testing](https://laravel.com/docs/13.x/testing), [Database Testing](https://laravel.com/docs/13.x/database-testing).
