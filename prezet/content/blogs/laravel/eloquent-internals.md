---
title: "Eloquent Internals: Từ lời gọi Builder đến SQL và Model Events"
excerpt: "Lần theo where, save và update để biết truy vấn nào chạy, event nào phát và khi nào observer sẽ bị bỏ qua."
date: 2026-04-18
category: Laravel
image: /prezet/img/ogimages/blogs-laravel-eloquent-internals.webp
tags: [laravel, eloquent, orm, php-internals, architecture]
---

Bạn thêm observer ghi lịch sử khi ticket chuyển sang `closed`. Màn hình chi tiết dùng `$ticket->update(['status' => 'closed'])`, còn nút đóng hàng loạt gọi `Ticket::whereIn('id', $ids)->update(['status' => 'closed'])`. Cả hai cập nhật được bảng `tickets`. Chỉ đường ghi qua từng model mới đi qua observer `updated`.

Các trace dưới đây đối chiếu với Laravel **12.56.0**. Ví dụ dùng model mặc định, bỏ qua override của dự án.

## Lần theo kiểu trả về trước khi đọc SQL

`Ticket::where('status', 'open')` là lời gọi tĩnh tới một method không được khai báo trên model mặc định. `Model::__callStatic()` tạo một instance và gọi method trên instance đó. `Model::__call()` chuyển `where` sang `newQuery()`. Eloquent Builder giữ model, global scopes và cấu hình eager loading. Call `where` thông thường được chuyển tiếp sang Query Builder để thêm điều kiện. Query Builder giữ các thành phần SQL và bindings. Tới đây SQL vẫn chưa chạy.

| Lời gọi tiếp theo | Kết quả và đường thực thi |
| --- | --- |
| `->get()` | Chạy SELECT và trả collection model. Eloquent áp dụng scopes, hydrate kết quả rồi xử lý eager loading đã khai báo. |
| `->count()` | Chạy phép đếm qua Query Builder và trả số. Đường này không hydrate model cho từng hàng. |
| `->update(['status' => 'closed'])` | Chạy UPDATE qua Query Builder và trả số hàng bị ảnh hưởng theo driver. Eloquent có thể bổ sung `updated_at` khi model dùng timestamps. |
| `->first()?->update(['status' => 'closed'])` | SELECT lấy một model nếu có. Lời gọi sau đó là `Model::update()`, qua `fill()` và `save()`. Quy tắc mass assignment áp dụng ở `fill()`. |

`->toSql()` và `->getBindings()` giúp xem dạng SELECT đang dựng. Để xác nhận **câu SQL thực sự chạy**, quan sát `QueryExecuted` lúc gọi thao tác cuối. Một query có `with()` có thể phát thêm SELECT sau khi query gốc kết thúc. Một lần ghi qua model cũng có thể phát thêm SQL từ observer hoặc touch. Đếm theo đúng connection và giới hạn cửa sổ đo quanh thao tác cần hiểu.

## Đọc property khác với gọi method quan hệ

`$ticket->status` đi qua `__get()` và `getAttribute()`. Eloquent nhận biết raw attribute, cast hoặc accessor và chuyển đổi giá trị khi đường đọc cần tới nó. `$ticket->status = 'closed'` đi qua `__set()` và `setAttribute()`, nơi mutator hoặc cast ghi có thể chạy. Việc gán vẫn ở trong bộ nhớ cho đến khi ghi.

Với một `hasMany` tên `comments`, `$ticket->comments` trả kết quả quan hệ. Nếu quan hệ đã được load, instance dùng lại giá trị đã giữ trong `relations`. Trong cấu hình lazy loading thông thường, lần đọc property đầu tiên có thể chạy SQL rồi giữ kết quả trên instance. `$ticket->comments()->count()` lấy đối tượng quan hệ rồi chạy COUNT theo các điều kiện hiện tại, kể cả khi property đã được load. Nếu cần giới hạn query hoặc bộ nhớ khi đọc hàng loạt, xem [fixture N+1 và phép đo hydration](/blogs/laravel/eloquent-hydration-process).

## Một lỗi có thể tái hiện bằng ba đường ghi

Sau khi hydrate, Eloquent giữ giá trị gốc để so với trạng thái hiện tại. `isDirty('status')` xét thay đổi chưa lưu. Trong Laravel 12.56.0, một `save()` bình thường trên model đã tồn tại và sạch vẫn có thể phát `saving` và `saved`, ví dụ khi listener chỉ quan sát. Nếu không phát sinh thay đổi qua listener hoặc cast, đường này bỏ qua UPDATE cũng như `updating` và `updated`. Với đường có UPDATE, `updated` chạy sau câu SQL và có thể chạy **trước khi transaction bên ngoài commit**.

Fixture sau chạy bằng PHP CLI từ thư mục repo sau khi cài dependencies. Nó dùng SQLite in-memory và đăng ký callback riêng cho từng model event, chẳng hạn `LifecycleTicket::updated(...)`. Trong ứng dụng, có thể gom các handler như `updated()` vào một lớp Observer rồi đăng ký bằng `Ticket::observe(TicketObserver::class)`. Cả hai cách nghe cùng model events. Lưu block vào file PHP có `<?php` ở đầu.

```php
require getcwd().'/vendor/autoload.php';

use Illuminate\Database\Capsule\Manager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Events\Dispatcher;

class LifecycleTicket extends Model
{
    protected $table = 'tickets';
    protected $fillable = ['status'];
    public $timestamps = false;
}

$db = new Manager;
$db->addConnection(['driver' => 'sqlite', 'database' => ':memory:']);
$db->setEventDispatcher(new Dispatcher);
$db->bootEloquent();

$conn = $db->getConnection();
$conn->statement('create table tickets (id integer primary key, status text not null)');
$conn->table('tickets')->insert([
    ['id' => 1, 'status' => 'open'],
    ['id' => 2, 'status' => 'open'],
]);

$events = [];
LifecycleTicket::saving(function () use (&$events) { $events[] = 'saving'; });
LifecycleTicket::updating(function () use (&$events) { $events[] = 'updating'; });
LifecycleTicket::updated(function () use (&$events) { $events[] = 'updated'; });
LifecycleTicket::saved(function () use (&$events) { $events[] = 'saved'; });

$ticket = LifecycleTicket::findOrFail(2);
$conn->enableQueryLog();
$conn->flushQueryLog();

$affected = $conn->transaction(
    fn () => LifecycleTicket::whereKey(1)->update(['status' => 'closed'])
);
$bulk = [$affected, count($conn->getQueryLog()), $events];
$bulkStatus = $conn->table('tickets')->where('id', 1)->value('status');

$conn->flushQueryLog();
$events = [];
$ticket->status = 'closed';
$dirtyBefore = $ticket->isDirty('status');
$ticket->save();
$instance = [$dirtyBefore, $ticket->isDirty('status'), count($conn->getQueryLog()), $events];

$conn->flushQueryLog();
$events = [];
$ticket->save();
$unchanged = [count($conn->getQueryLog()), $events];

if ($bulkStatus !== 'closed'
    || $bulk !== [1, 1, []]
    || $instance !== [true, false, 1, ['saving', 'updating', 'updated', 'saved']]
    || $unchanged !== [0, ['saving', 'saved']]) {
    throw new RuntimeException(json_encode(compact('bulkStatus', 'bulk', 'instance', 'unchanged')));
}
```

Transaction ở ca bulk giữ tính nguyên tử của các thao tác DB bên trong. Observer vẫn bị bỏ qua. Dùng builder update khi thay đổi thực sự là một phép ghi theo tập, ví dụ gắn cờ kỹ thuật cho tất cả hàng khớp điều kiện. Nếu mỗi ticket phải đi qua quy tắc chuyển trạng thái hoặc ghi lịch sử, gọi chung luồng nghiệp vụ từ màn hình chi tiết và màn hình bulk. Chọn xử lý từng model theo lô nếu chính semantics của model là thứ cần giữ. Nếu chọn xử lý theo tập, hãy thiết kế phần ghi lịch sử rõ ràng cùng transaction và kiểm cả số ticket đổi trạng thái lẫn số bản ghi lịch sử. Tác vụ ngoài DB, chẳng hạn gửi email, cần quy định riêng về thời điểm sau commit và khả năng gửi lại.

## Đối chiếu source

- [Model ở Laravel 12.56.0](https://github.com/laravel/framework/blob/v12.56.0/src/Illuminate/Database/Eloquent/Model.php) có các điểm vào `__callStatic()`, `__call()`, `save()` và `performUpdate()`.
- [Eloquent Builder ở Laravel 12.56.0](https://github.com/laravel/framework/blob/v12.56.0/src/Illuminate/Database/Eloquent/Builder.php) có `__call()`, `get()`, `getModels()` và `update()`. [HasAttributes](https://github.com/laravel/framework/blob/v12.56.0/src/Illuminate/Database/Eloquent/Concerns/HasAttributes.php) có `getAttribute()` và `getRelationValue()`.
