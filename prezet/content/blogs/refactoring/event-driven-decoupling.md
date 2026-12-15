---
title: "Refactor sang event: tách side effect mà không làm mất invariant"
excerpt: "Chuyển tác vụ phụ ra khỏi use case đồng bộ theo từng bước; phân biệt domain event, queued listener, outbox và eventual consistency."
date: 2026-04-18
category: Refactoring
image: /prezet/img/ogimages/blogs-refactoring-event-driven-decoupling.webp
tags: [refactoring, event-driven, decoupling, reliability]
---

Event giúp producer không gọi trực tiếp từng consumer, nhưng không xóa coupling: event schema, thời điểm phát, ordering, retry và ownership vẫn là contract. Trước refactor, phân loại hành động trong `OrderController`: hành động nào bảo vệ invariant tạo đơn phải hoàn tất đồng bộ; hành động nào có thể trễ như email/analytics mới phù hợp chuyển sang async listener.

## Chuyển một side effect an toàn

1. Ghi characterization test cho order status, inventory, response và external calls.
2. Tạo event với dữ liệu ổn định cần consumer, thường gồm ID và version/occurredAt; tránh serialize toàn bộ ORM model mutable.
3. Chuyển một tác vụ phụ sang listener sync trước, xác nhận response/error semantics không đổi.
4. Nếu listener cần async, enqueue sau khi transaction commit; kiểm worker, queue name, retry/backoff, idempotency và observability.
5. Sau deploy, theo dõi event count, queue age, duplicate, failure và reconciliation; chỉ bỏ code cũ khi event path đã nhận trách nhiệm.

Nếu email gửi thất bại sau khi order commit, đó thường không nên rollback order; cần retry và trạng thái delivery riêng. Nếu trừ tồn kho là invariant, đẩy nó sang listener async có thể cho phép oversell; giữ trong transaction/reservation workflow hoặc dùng saga có trạng thái và compensation được thiết kế rõ.

## Transaction và khoảng hở publish

Dispatch trước commit có thể khiến consumer không thấy row; dispatch sau commit tránh đọc dữ liệu chưa commit nhưng process crash giữa commit và enqueue vẫn làm mất event. Với event quan trọng, transactional outbox ghi business state và outbox row trong cùng DB transaction; relay publish idempotently và consumer deduplicate theo event ID. Queue/framework `afterCommit` giải quyết một lớp timing nhưng không tự tạo atomicity giữa DB và broker.

Event listener có thể chạy nhiều lần; handler cần idempotency ở boundary side effect, không chỉ check in-memory flag. Thêm event version/backward-compatible schema khi producer/consumer deploy lệch nhịp. Test transaction rollback, duplicate delivery, listener failure/retry, consumer lag và invariant đồng bộ. Nếu chỉ có một caller, một bước sync nhỏ và không cần extension, service call tường minh thường dễ trace hơn event.
