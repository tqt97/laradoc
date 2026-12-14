---
title: "Database trong Laravel: Migrations, Transactions và Ghi đồng thời"
excerpt: "Phân biệt quản lý schema với giao dịch dữ liệu; ôn rollback, deadlock, row lock và triển khai migration an toàn."
date: 2026-11-18
order: 14
category: Laravel
tags: [laravel, database, migrations, transactions, concurrency]
---

Migration mô tả thay đổi schema theo thời gian; transaction gom nhiều thao tác dữ liệu thành một đơn vị commit/rollback. Hai khái niệm liên quan nhưng không thể thay thế nhau. Bài này tập trung correctness và vận hành; tối ưu index/query plan nằm ở bài performance và series database nâng cao.

## Migration là lịch sử schema

Migration cần có thứ tự ổn định, có thể chạy trên môi trường mới và tương thích với cách deploy của ứng dụng. `up()` tiến schema; `down()` cố gắng đảo thay đổi, nhưng không thể khôi phục dữ liệu đã mất chỉ bằng cách bỏ cột. `migrate:rollback` không phải chiến lược khôi phục production mặc định.

DDL và mức độ khóa phụ thuộc database engine/version, kích cỡ bảng và câu lệnh cụ thể. Trước migration lớn, kiểm tra hành vi trên cùng loại engine, ước lượng thời gian/lock, backup và kế hoạch rollback/forward-fix. Với deploy rolling, dùng expand-migrate-contract: thêm cấu trúc tương thích, deploy code đọc/ghi theo giai đoạn, backfill theo batch rồi mới xóa cột cũ ở release sau.

## Transaction và rollback

`DB::transaction` commit khi closure kết thúc bình thường; nếu exception thoát ra, framework rollback rồi ném lại exception. Có thể chỉ định số lần thử lại khi gặp deadlock.

```php
use Illuminate\Support\Facades\DB;

$order = DB::transaction(function () use ($user, $items) {
    $order = Order::create(['user_id' => $user->id, 'status' => 'pending']);

    foreach ($items as $item) {
        $order->items()->create($item);
    }

    return $order;
}, attempts: 5);
```

Không bắt exception bên trong closure rồi trả về bình thường nếu muốn rollback: framework sẽ xem closure thành công và commit. Nếu cần chuyển đổi exception, rollback trước hoặc ném exception mới với nguyên nhân được giữ lại.

Transaction chỉ bao phủ kết nối/database được dùng. Gửi email, gọi API hoặc ghi file bên trong closure không được rollback cùng DB. Deadlock retry có thể chạy lại closure, do đó external side effect trong closure có thể bị lặp. Ghi outbox trong transaction hoặc dispatch job sau commit để phối hợp với hệ thống ngoài.

## Đồng thời và invariant

Hai request có thể cùng đọc một trạng thái rồi ghi đè lẫn nhau. Chọn cơ chế theo invariant:

* Unique constraint bảo vệ uniqueness kể cả khi hai request đua nhau; bắt lỗi duplicate và phản hồi phù hợp.
* `lockForUpdate()` khóa hàng đã chọn trong transaction để tuần tự hóa cập nhật; khóa phụ thuộc engine và phạm vi query.
* Optimistic locking dùng version/updated timestamp để phát hiện ghi cũ và yêu cầu retry/conflict.

```php
DB::transaction(function () use ($accountId, $amount) {
    $account = Account::query()->lockForUpdate()->findOrFail($accountId);

    if ($account->balance < $amount) {
        throw new InsufficientFunds();
    }

    $account->decrement('balance', $amount);
});
```

Đặt thứ tự lock nhất quán khi cập nhật nhiều hàng để giảm deadlock. Đừng giữ transaction mở qua tác vụ chậm. Một lần đọc/ghi đơn giản thường được bảo vệ tốt hơn bằng constraint ở database thay vì chỉ kiểm tra trước bằng PHP.

Laravel 13 validate `uniqueBy` của `upsert()` không được rỗng, kể cả MySQL/MariaDB nơi driver dùng primary/unique indexes để phát hiện conflict và không dùng danh sách đó như PostgreSQL. Truyền conflict columns có ý nghĩa và giữ unique index thật trong schema; `upsert` không thay constraint/index. Khi nâng version, cấu hình rỗng trước đây có thể chỉ sinh SQL lỗi thì nay ném `InvalidArgumentException` sớm hơn.

## Nested transaction và after-commit

Transaction lồng nhau có thể được mô phỏng bằng savepoint tùy driver; không nên giả định mọi database có semantics giống nhau. Các job/event cần thấy dữ liệu đã commit nên dùng cấu hình dispatch after-commit hoặc API tương ứng. Nếu transaction rollback, job không nên chạy với trạng thái chưa tồn tại.

Kiểm tra cấu hình queue `after_commit` và behavior event cụ thể trong ứng dụng. “Dispatch sau commit” tránh đọc dữ liệu chưa commit nhưng không tạo giao dịch nguyên tử giữa database và broker; outbox là lựa chọn khi cần bảo đảm phối hợp mạnh hơn.

## Isolation, lost update và cách đặt invariant

Transaction không mặc định ngăn mọi race condition. Isolation level của engine quyết định snapshot/phantom behavior; `lockForUpdate()` chỉ khóa các hàng mà engine chọn cho query. Hai transaction cập nhật balance có thể cùng đọc một số dư cũ nếu chỉ kiểm tra trong PHP rồi `save()`. Chọn cơ chế dựa trên invariant: conditional update, row lock, optimistic version hoặc constraint.

Ví dụ giảm tồn kho an toàn có thể dùng một câu lệnh có điều kiện để DB kiểm tra invariant ngay tại điểm ghi:

```php
$changed = Inventory::query()
    ->whereKey($inventoryId)
    ->where('available', '>=', $quantity)
    ->decrement('available', $quantity);

if ($changed !== 1) {
    throw new InsufficientInventory();
}
```

Trường hợp cần nhiều bước phụ thuộc trạng thái sau khi khóa, đặt thao tác trong transaction và khóa theo thứ tự thống nhất. Giữ transaction ngắn; không gọi payment provider, gửi mail hoặc chờ người dùng trong transaction vì lock giữ lâu làm tăng contention và deadlock.

## Idempotency, outbox và sự phối hợp với hệ ngoài

Một transaction DB không thể atomically commit cùng broker/email/object storage. Nếu cần chắc chắn event được phát sau khi order commit, ghi outbox row trong cùng transaction. Worker đọc outbox, gửi event với event ID ổn định, sau đó đánh dấu đã xử lý; consumer deduplicate theo ID. Gửi thành công nhưng crash trước khi đánh dấu vẫn có thể giao trùng, nên consumer phải idempotent.

Với request HTTP có `Idempotency-Key`, lưu key, trạng thái và kết quả trong DB với unique constraint. Hai request đồng thời cùng key phải cùng được serialize hoặc một nhận kết quả đã ghi; chỉ kiểm tra trước bằng `SELECT` vẫn có race. Không giữ transaction mở trong lúc gọi provider; ghi intent trước, gọi ngoài transaction qua job, rồi lưu outcome/reconcile.

## Migration an toàn qua nhiều phiên bản ứng dụng

Ở deploy rolling, code cũ và mới cùng chạy trong một khoảng thời gian. Thêm cột nullable hoặc cấu trúc mới trước; deploy code có thể đọc cả hai; backfill batch idempotent; chuyển read/write; chờ web/queue worker cũ được drain; cuối cùng mới bỏ cột cũ. Constraint NOT NULL/default/rename có thể khóa bảng hoặc phá code cũ tùy engine/version, nên thử trên bản sao dữ liệu gần production.

Thao tác DDL có thể implicit commit hoặc không rollback giống DML tùy database. `Schema::transaction()` không làm mọi migration transactional trên mọi engine. Tách migration dài khỏi release app khi cần, theo dõi lock duration, và chuẩn bị forward-fix/restore rõ ràng. Backup chỉ hữu ích khi đã biết thời gian restore và đã diễn tập.

## Kiểm thử

Test transaction và lock trên cùng họ database với production khi correctness phụ thuộc semantics engine. SQLite memory tiện cho test nhanh nhưng không tái hiện đầy đủ lock, DDL hay isolation của MySQL/PostgreSQL. Viết test cho rollback khi bước giữa thất bại, constraint uniqueness khi có race, và invariant dưới cập nhật đồng thời nếu hệ thống yêu cầu.

`RefreshDatabase`/transaction test trait giúp cô lập dữ liệu test nhưng có thể che hành vi commit/after-commit nếu test luôn nằm trong transaction ngoài. Với job/event cần kiểm chứng sau commit, dùng test cấu hình tương ứng hoặc integration test chạy lifecycle thật. Một test tuần tự “kiểm tra số dư rồi trừ tiền” không chứng minh concurrent correctness; kiểm tra constraint và thiết kế câu lệnh vẫn là lớp bảo vệ chính.

## Checklist ôn tập

1. Vì sao external side effect không nên chạy trong closure có retry?
2. Chọn constraint, pessimistic lock hay optimistic lock cho một invariant cụ thể.
3. Thiết kế migration thêm cột bắt buộc qua nhiều release mà không downtime.
4. Giải thích vì sao `migrate:rollback` không hoàn tác dữ liệu production đã mất.

Tham khảo: [Database Transactions](https://laravel.com/docs/13.x/database#database-transactions), [Migrations](https://laravel.com/docs/13.x/migrations), [Queues: Jobs and Database Transactions](https://laravel.com/docs/13.x/queues#jobs-and-database-transactions).
