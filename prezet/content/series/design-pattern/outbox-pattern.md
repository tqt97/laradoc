---
title: "Transactional Outbox – Publish event nhất quán với database"
excerpt: "Giải quyết dual-write giữa database và message broker bằng transactional outbox; thiết kế relay, retry, idempotent consumer, ordering và vận hành trên PHP/Laravel."
category: Design pattern
date: 2026-12-14
order: 39
image: /prezet/img/ogimages/series-design-pattern-outbox-pattern.webp
---

> Transactional Outbox là enterprise integration pattern, không thuộc 23 GoF patterns. Nó giải quyết bài toán nhất quán khi một use case vừa ghi database vừa cần phát event ra broker.

## 1. Dual-write: hai hệ thống, một quyết định nghiệp vụ

Giả sử checkout ghi `orders` vào database rồi publish `OrderPlaced` lên broker. Nếu commit DB thành công nhưng broker lỗi, order tồn tại nhưng downstream không biết. Nếu publish trước rồi DB rollback, consumer xử lý một order chưa từng commit. Không có transaction phân tán, hai thao tác không thể được xem là nguyên tử chỉ bằng cách đổi thứ tự.

Outbox ghi thay đổi nghiệp vụ và event record vào **cùng một local database transaction**. Một relay riêng publish những record chưa gửi. Kết quả là không mất event sau commit DB, với điều kiện DB và relay được vận hành đúng; publish thường là at-least-once, nên consumer phải idempotent.

## 2. Schema tối thiểu

```sql
CREATE TABLE outbox_messages (
    id              VARCHAR(64) PRIMARY KEY,
    aggregate_type  VARCHAR(100) NOT NULL,
    aggregate_id    VARCHAR(100) NOT NULL,
    aggregate_seq   BIGINT NULL,
    event_type      VARCHAR(200) NOT NULL,
    schema_version  INTEGER NOT NULL,
    payload         TEXT NOT NULL,
    occurred_at     TIMESTAMP NOT NULL,
    published_at    TIMESTAMP NULL,
    attempts        INTEGER NOT NULL DEFAULT 0,
    lease_owner     VARCHAR(100) NULL,
    lease_until     TIMESTAMP NULL,
    next_attempt_at TIMESTAMP NULL,
    last_error      TEXT NULL
);

CREATE INDEX outbox_pending_idx
    ON outbox_messages (published_at, next_attempt_at, occurred_at);
```

Kiểu ID/time/payload và syntax index cần điều chỉnh theo database. `payload` là contract event đã version hóa; không serialize toàn bộ Eloquent model hay object PHP tùy tiện vì payload sẽ phụ thuộc code/runtime và có thể chứa dữ liệu nhạy cảm.

## 3. Ghi state và outbox atomically

```php
DB::transaction(function () use ($order, $eventId): void {
    $order->markPlaced();
    $order->save();

    DB::table('outbox_messages')->insert([
        'id' => $eventId,
        'aggregate_type' => 'order',
        'aggregate_id' => (string) $order->id,
        'aggregate_seq' => $order->version,
        'event_type' => 'OrderPlaced',
        'schema_version' => 1,
        'payload' => json_encode([
            'orderId' => (string) $order->id,
            'customerId' => (string) $order->customer_id,
        ], JSON_THROW_ON_ERROR),
        'occurred_at' => now(),
    ]);
});
```

Nếu insert outbox fail, transaction rollback order. Nếu transaction commit, relay có record cần publish. Không gọi broker bên trong transaction và giữ lock trong lúc chờ network. Tạo event ID ổn định/duy nhất để hỗ trợ deduplication và tracing.

## 4. Relay: lock, publish, mark

Relay poll batch nhỏ các record đến hạn, claim chúng tránh nhiều worker xử lý cùng lúc, publish rồi đánh dấu `published_at`. Có thể dùng `FOR UPDATE SKIP LOCKED` khi claim trong transaction ngắn; hỗ trợ và cú pháp phụ thuộc DB. Không giữ DB lock trong khi đợi broker nếu latency cao.

Thứ tự quan trọng: publish thành công rồi process chết trước khi mark published sẽ khiến event được publish lần nữa. Mark trước publish thì process chết sau mark sẽ làm mất event. Outbox chọn duplicate thay vì mất event; consumer dedupe theo event ID hoặc inbox table có unique constraint.

Pseudo-flow:

```text
transaction: select due rows (skip locked) -> set lease -> commit
publish(event_id, key=aggregate_id, payload) -> broker confirms
mark published and clear lease; on failure schedule retry and clear/expire lease
```

Broker acknowledgment semantics cần được hiểu: “send API returned” có thể không đồng nghĩa message đã durable. Configure publisher confirms/durable topic theo broker và threat model. Relay retry lỗi tạm thời với exponential backoff + jitter, giới hạn/alert cho poison message, và không retry lỗi schema/config vĩnh viễn vô hạn.

## 5. Idempotent consumer và ordering

Consumer có thể ghi `processed_messages(event_id)` với unique constraint trong cùng transaction với side effect DB. Nếu event ID đã được xử lý, bỏ qua duplicate. Nếu side effect là API ngoài DB, cần idempotency key của provider hoặc một workflow/compensation; inbox table một mình không tạo atomicity giữa database và API.

Ordering không được đảm bảo chỉ nhờ `ORDER BY occurred_at` khi có nhiều relay. Nếu cần order theo aggregate, cấp `aggregate_seq` trong transaction, partition broker theo aggregate ID và consumer kiểm tra sequence/gap. Tránh yêu cầu global order nếu nghiệp vụ chỉ cần order per aggregate vì nó làm giảm throughput.

## 6. Polling hay CDC

| Tiêu chí | Polling relay | Change Data Capture |
|---|---|---|
| Độ phức tạp ban đầu | Dễ triển khai, ít hạ tầng | Cần log connector/CDC pipeline |
| Độ trễ/tải DB | Poll tạo query định kỳ | Theo transaction log, gần realtime |
| Vận hành | Cần claim/retry/cleanup | Cần vận hành connector, offsets, schema evolution |
| Phù hợp | Lưu lượng vừa, muốn bắt đầu đơn giản | Lưu lượng lớn hoặc đã có CDC platform |

Đừng xóa row ngay sau publish nếu cần audit/replay; chọn retention, archive và partitioning. Bảng outbox tăng vô hạn sẽ làm index/query chậm. Theo dõi oldest pending age, pending count, publish latency, retry count, poison rows và consumer lag.

## 7. Failure matrix cần kiểm thử

| Failure point | Kết quả mong muốn |
|---|---|
| Business write hoặc outbox insert fail | Cả transaction rollback, không có event được relay |
| Commit thành công, relay đang down | Row còn pending và được publish khi relay hồi phục |
| Broker nhận message, relay chết trước mark | Có thể publish duplicate; consumer dedupe |
| Consumer xử lý xong nhưng ack thất bại | Redelivery an toàn nhờ idempotency |
| Payload version không hỗ trợ | Quarantine/DLQ và alert; không loop retry nóng |

Kiểm thử integration với database/broker thật hoặc container tương thích; fake unit test không chứng minh transaction visibility, locking hay publisher confirmation.

## 8. Khi nào dùng và giới hạn

Dùng khi mất event sau khi business transaction commit là không chấp nhận được và không có distributed transaction phù hợp. Không cần outbox cho mọi log/metric best-effort. Pattern tăng bảng, relay, retry, dedupe và schema governance; cần đội ngũ vận hành những thành phần này.

Outbox bảo đảm event record được lưu atomically cùng local state; nó không đảm bảo exactly-once end-to-end, ordering toàn cục hay thành công của mọi consumer. Thiết kế đúng là at-least-once + idempotency + observability.
