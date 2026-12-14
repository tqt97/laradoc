---
title: "Race condition trong thanh toán: invariant, idempotency và khóa"
excerpt: "Thiết kế chống double charge dựa trên invariant ở database và idempotency của provider; distributed lock chỉ là công cụ phối hợp."
date: 2026-01-18
category: Kinh nghiệm
image: /prezet/img/ogimages/blogs-experience-race-condition-thanh-toan.webp
tags: [race-condition, database, locking, payment-system, idempotency]
---

Hai request cùng đọc balance 100 rồi cùng ghi 50 có thể làm mất một lần trừ tiền. Trong thanh toán, điều cần bảo vệ không chỉ là thao tác bấm nút mà là invariant: một payment intent không được ghi nhận/charge hai lần; ledger phải cân bằng; số dư không âm nếu nghiệp vụ cấm overdraft. Mọi retry, timeout và redelivery đều phải giữ invariant.

## Bảo vệ invariant trong database

Với wallet nội bộ, dùng conditional update để phép kiểm và thay đổi là một statement nguyên tử, rồi kiểm số row bị ảnh hưởng:

```sql
UPDATE wallets
SET balance = balance - :amount
WHERE id = :wallet_id AND balance >= :amount;
```

Nếu cần ghi ledger/debit/credit nhiều bản ghi, thực hiện trong transaction và đặt unique constraint cho business key như `payment_intent_id`. Với pessimistic locking, lock row cần thiết theo thứ tự ổn định trong transaction ngắn; kiểm balance sau khi đã lấy lock. Với optimistic locking, update theo version và coi 0 affected rows là conflict cần xử lý. Cần xác nhận engine/isolation/affected-row semantics; không dựa vào số dư đã đọc ngoài transaction.

## External payment provider

Không giữ transaction DB mở trong lúc gọi network. Ghi payment intent/idempotency key bền vững, gửi request tới provider bằng cùng key qua mọi retry, rồi reconcile trạng thái provider với ledger/outbox. Timeout không cho biết provider đã charge hay chưa; tra cứu theo provider reference/idempotency key trước khi gửi lại bằng key mới. Dùng state machine rõ (`pending`, `succeeded`, `failed`, `unknown/reconciliation`) và xử lý webhook lặp theo event ID unique.

Unique constraint là hàng rào cuối cho duplicate command; idempotency key phải có scope/TTL phù hợp và không được tái sử dụng cho payload khác. HTTP retry policy cần phân biệt lỗi chắc chắn chưa gửi, lỗi chắc chắn bị từ chối và kết quả không xác định.

## Vai trò và giới hạn của lock

Database row lock thích hợp khi invariant nằm trong cùng database và transaction. Redis lock có thể giảm concurrent work hoặc serialize theo key, nhưng không thay transaction/unique constraint. Ví dụ `SET key value NX EX ttl` cần owner token ngẫu nhiên; khi release phải compare-and-delete nguyên tử để không xóa lock của owner mới sau khi TTL cũ hết. Lease hết hạn trong khi process cũ còn chạy có thể tạo hai owner đồng thời; fencing token hoặc database-side condition cần bảo vệ tài nguyên nếu stale owner vẫn ghi được.

Tránh khẳng định một TTL cố định “an toàn”. Chọn TTL theo thời gian xử lý, renewal/fencing, recovery và failure model; quan sát lock contention/expiry. Trả `202/409` hay trạng thái pending tùy API contract, không dùng `429` chỉ vì lock đang bận trừ khi đó đúng nghĩa quota. Kiểm tra duplicate request, concurrent request, worker crash sau provider success, webhook lặp, timeout không rõ kết quả và replay sau deploy.
