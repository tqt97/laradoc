---
title: "Database deadlock: đọc chu trình khóa và thiết kế retry an toàn"
excerpt: "Phân biệt deadlock với lock timeout, giảm chu trình bằng thứ tự truy cập và chỉ retry đơn vị công việc idempotent."
date: 2026-04-18
category: Database
image: /prezet/img/ogimages/blogs-database-database-deadlock-handling.webp
tags: [database, transactions, deadlock, mysql, laravel]
---

Deadlock xảy ra khi các transaction tạo thành chu trình chờ khóa. Ví dụ T1 giữ row X và chờ Y, trong khi T2 giữ Y và chờ X. Database phát hiện chu trình, chọn một transaction làm victim và rollback để giải phóng hệ thống; request bị chọn thường nhận lỗi, không phải “database treo vĩnh viễn”. Lock wait timeout là tình huống khác: một transaction chờ quá thời hạn mà chưa nhất thiết có chu trình. Rollback scope và lỗi có thể retry khác nhau theo engine/config; không gom mọi lock error thành một retry policy.

## Chẩn đoán từ transaction thực tế

Trong InnoDB, kiểm tra deadlock report (`SHOW ENGINE INNODB STATUS`) và deadlock log nếu được bật; đọc transaction, index, record/gap lock và câu SQL liên quan. Không suy ra chỉ từ tên bảng: câu `UPDATE` có thể khóa index record, foreign key hoặc nhiều row theo execution plan. Chỉ mục và isolation level ảnh hưởng tập khóa; xem explain và schema của workload cụ thể.

Deadlock thường tăng khi transaction giữ khóa lâu, truy cập nhiều row/bảng theo thứ tự khác nhau, hoặc query thiếu index khiến phạm vi scan/lock rộng. API call, gửi mail và xử lý CPU bên trong transaction kéo dài thời gian giữ lock; chuyển side effect ra sau commit hoặc dùng outbox nếu cần bảo đảm phát sự kiện bền vững.

## Giảm xác suất tạo chu trình

1. Mọi code path cập nhật cùng nhóm tài nguyên theo cùng thứ tự ổn định, chẳng hạn sort account ID rồi khóa/cập nhật lần lượt. `ORDER BY` giúp xác định thứ tự kết quả nhưng không tự chứng minh thứ tự engine lấy mọi lock; đọc deadlock report và plan của statement thực tế.
2. Giữ transaction ngắn; đọc/validate ngoài transaction khi không làm sai invariant, nhưng kiểm tra lại điều kiện phụ thuộc concurrency bên trong transaction.
3. Dùng index phù hợp và khóa đúng tập row; `SELECT ... FOR UPDATE` chỉ có ý nghĩa trong transaction và phạm vi khóa phụ thuộc database/isolation/query plan.
4. Tránh để hai luồng thực hiện các thao tác nhiều bảng theo thứ tự đảo ngược.

Thứ tự khóa nhất quán giảm một lớp chu trình phổ biến nhưng không chứng minh không deadlock: trigger, foreign key, gap lock và các code path khác vẫn có thể thêm cạnh vào wait-for graph.

## Retry có điều kiện

Retry chỉ lỗi deadlock có thể retry, giới hạn số lần và dùng backoff/jitter khi contention cao. Retry toàn bộ transaction, không chạy tiếp từ giữa chừng. Callback phải an toàn khi thực thi lại: không gửi email, gọi API thanh toán hay tạo side effect ngoài DB trực tiếp trong đó. Các thao tác đó cần idempotency key hoặc transactional outbox. Laravel cho phép truyền số lần thử vào `DB::transaction`, nhưng `attempts` không tự định nghĩa backoff/jitter hay bảo đảm mọi lock timeout được phân loại như deadlock; kiểm framework/driver đang dùng. Retry toàn callback chỉ sau khi transaction cũ đã rollback, không tiếp tục từ giữa trạng thái dở dang.

```php
DB::transaction(function () use ($fromId, $toId, $amount) {
    $ids = [$fromId, $toId];
    sort($ids);

    $accounts = Account::query()
        ->whereIn('id', $ids)
        ->orderBy('id')
        ->lockForUpdate()
        ->get()
        ->keyBy('id');

    // Validate balance và cập nhật cả hai row trong cùng transaction.
}, attempts: 3);
```

Ví dụ minh họa thứ tự khóa; code chuyển tiền thật còn phải validate amount/currency, đảm bảo cả hai account tồn tại, kiểm tra số dư dưới lock và ghi ledger idempotent. Không coi “retry 3 lần” là giải pháp thay cho invariant hoặc telemetry. Theo dõi deadlock rate, transaction duration, query/index và fingerprint lỗi để biết liệu mitigation có hiệu quả.
