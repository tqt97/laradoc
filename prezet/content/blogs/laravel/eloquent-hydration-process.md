---
title: "Eloquent Hydration: Đo bộ nhớ và số query khi đọc hàng loạt"
excerpt: "Dùng cùng tập ID để so Eloquent get, Query Builder, cursor và lazyById, rồi đo riêng số query, peak RSS và dữ liệu đã xử lý."
date: 2026-04-18
category: Laravel
image: /prezet/img/ogimages/blogs-laravel-eloquent-hydration-process.webp
tags: [laravel, eloquent, internals, database, performance, architecture]
---

Một lệnh export chỉ cần `id` và `email` có thể hết RAM dù câu SELECT chạy nhanh trong công cụ DB. Ngược lại, export cần thêm dữ liệu từ bài viết của mỗi user có thể bị chậm vì phát thêm một query cho từng user. Hãy đo bộ nhớ của tiến trình và số query riêng, rồi kiểm đầu ra trước khi đổi cách đọc.

## Laravel cấp phát gì khi biến một hàng thành model?

Với `get()` trong Laravel 12.56.0, connection lấy tập kết quả bằng `fetchAll()`. Eloquent Builder gọi `hydrate()` và `newFromBuilder()` tạo model tồn tại cho từng hàng. `setRawAttributes(..., true)` nạp dữ liệu và đồng bộ `original`. Hai mảng có thể chia sẻ vùng nhớ nhờ copy-on-write của PHP. Đừng lấy kích thước một hàng rồi nhân đôi để suy ra RAM.

Constructor kiểm tra model class đã boot hay chưa. Trong tiến trình bình thường, `boot()` chạy khi class được dùng lần đầu và được ghi nhớ theo class. Trait initializers vẫn chạy mỗi lần tạo instance. Sau khi gán thuộc tính, `newFromBuilder()` phát `retrieved` trước eager loading của truy vấn `get()`. Hydration gán giá trị thô. Accessor/cast đọc có thể được gọi ngay trong listener `retrieved`, khi đọc property hoặc khi serialize các thuộc tính liên quan. Nếu listener đọc quan hệ, chi phí SQL có thể xuất hiện ngay trong vòng hydrate. Xem [đường đi của Builder và Model Events](/blogs/laravel/eloquent-internals) để lần tiếp các hook trên model.

## Fixture N+1 với ba user

Tạo ba user có ID `1, 2, 3` trong DB fixture. User `1` có hai post, user `2` có một, user `3` không có post. `ExportUser::posts()` là `hasMany(ExportPost::class, 'user_id')`. Dùng model với eager loading mặc định rỗng, không có observer truy vấn DB, không bật tự động nạp quan hệ hoặc cấm lazy loading. Bắt đầu đếm sau khi seed và dùng model mới cho mỗi lượt.

| Cách xuất tổng số post theo user | SELECT kỳ vọng | Đầu ra kỳ vọng |
| --- | ---: | --- |
| `get()` rồi `$user->posts->count()` | 4 | `[1 => 2, 2 => 1, 3 => 0]` |
| `with('posts:id,user_id')->get()` rồi `$user->posts->count()` | 2 | `[1 => 2, 2 => 1, 3 => 0]` |
| `withCount('posts')->get()` rồi đọc `$user->posts_count` | 1 | `[1 => 2, 2 => 1, 3 => 0]` |
| `with('posts:id,user_id')->cursor()` rồi `$user->posts->count()` | 4 | `[1 => 2, 2 => 1, 3 => 0]` |

Chạy từng dòng với `orderBy('id')` trên SQLite và ghi SELECT bằng `DB::listen()` trên connection của fixture. Đếm sau khi duyệt hết kết quả, nhất là với `cursor()`. Thử bỏ `user_id` khỏi `with('posts:id,user_id')`. Với cấu hình mặc định của fixture, 2 SELECT vẫn chạy nhưng cả ba user đều hiện 0 post vì Eloquent thiếu khóa để ghép post vào user. Bật `Model::preventAccessingMissingAttributes()` để phát hiện lỗi sớm. Trong Laravel 12.56.0, nếu ứng dụng chưa đăng ký handler riêng, lúc ghép các post đã hydrate Eloquent sẽ ném `MissingAttributeException` khi đọc `user_id`. Giữ khóa ngoại trong projection và kiểm lại đầu ra `[1 => 2, 2 => 1, 3 => 0]`.

`withCount()` phù hợp khi chỉ cần tổng. Một SELECT có subquery vẫn có thể tốn thời gian. Đo query plan và thời gian thực thi trên dữ liệu đại diện nếu đây là điểm nghẽn. Số 2 ở dòng eager loading áp dụng cho đúng một quan hệ `hasMany` trong fixture. Nested relations hoặc `morphTo` có thể cần nhiều query hơn.

## So bốn cách đọc cùng một tập dữ liệu

Dùng một bảng fixture cố định `export_users` có khóa chính số `id` và cột `email`. Seed một lần, chẳng hạn ID `1..10001` với email theo mẫu `user-<id>@example.test`, rồi mở tiến trình PHP mới cho mỗi chế độ. Nếu dữ liệu thực có hàng rộng hoặc phân bố quan hệ lệch, tạo thêm một tập đại diện cho trường hợp đó. Dùng cùng DB, driver, projection và công việc trên mỗi hàng. Giữ `ExportUser` trỏ tới `export_users`, cùng connection với `DB`, không áp global scope hay cast làm đổi kết quả.

Snippet này đặt trong command của ứng dụng sau khi chọn `$mode` từ đối số. Nó đếm SELECT trên connection fixture bằng listener chỉ tăng bộ đếm. Query log lưu mọi SQL và bindings trong RAM nên có thể làm lệch phép đo.

```php
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;

$selects = 0;
DB::listen(static function (QueryExecuted $query) use (&$selects) {
    if ($query->connectionName === DB::getDefaultConnection()
        && str_starts_with(strtolower(ltrim($query->sql)), 'select ')) {
        ++$selects;
    }
});

$started = hrtime(true);
$rows = match ($mode) {
    'eloquent-get' => ExportUser::select('id', 'email')->orderBy('id')->get(),
    'query-get' => DB::table('export_users')->select('id', 'email')->orderBy('id')->get(),
    'eloquent-cursor' => ExportUser::select('id', 'email')->orderBy('id')->cursor(),
    'eloquent-lazy' => ExportUser::select('id', 'email')->lazyById(1000),
};

$count = 0;
$digest = hash_init('sha256');

foreach ($rows as $row) {
    ++$count;
    hash_update($digest, $row->id."\t".$row->email."\n");
}

printf(
    "rows=%d sha256=%s selects=%d php_peak=%d elapsed_ms=%.1f\n",
    $count,
    hash_final($digest),
    $selects,
    memory_get_peak_usage(true),
    (hrtime(true) - $started) / 1e6,
);
```

Với tập trên, cả bốn chế độ phải trả `10001` hàng và cùng SHA-256 theo thứ tự ID. Ba chế độ đầu có một SELECT, còn `lazyById(1000)` có 11 SELECT trong fixture. Nếu số hàng chia hết cho kích thước lô, có thể có thêm một SELECT rỗng. Nếu rút gọn projection để giảm RAM, kiểm lại các cột dùng cho đầu ra, eager loading và phân trang.

Chạy từng chế độ bằng `/usr/bin/time -l` trên macOS hoặc `/usr/bin/time -v` trên Linux để ghi **peak RSS** của tiến trình, cùng PHP peak và thời gian từ snippet. Ghi phiên bản PHP/Laravel, DB/driver, cấu hình buffering, số hàng, kích thước lô và số lần chạy. So thời gian qua nhiều lần chạy trong cùng điều kiện. RSS có thể gồm bộ nhớ của driver ngoài phần allocator PHP đo được, và có thể bao gồm khởi động framework. Nếu đưa kết quả vào mảng hoặc gọi `collect()` hay `all()` để giữ toàn bộ output, bạn đang đo thêm bộ nhớ của kết quả đầu ra.

## Chọn cách đọc theo thứ cần giữ

| Cách đọc | Dùng khi | Chi phí hoặc điều kiện |
| --- | --- | --- |
| Query Builder `get()` | Projection chỉ cần dữ liệu SQL và tập kết quả vừa với RAM | Vẫn tải cả tập. `DB::table()` không áp global scopes, casts hoặc model events của Eloquent. Kiểm lại bộ lọc tenant hoặc soft delete khi chuyển. |
| `chunkById()` / `lazyById()` | Cần xử lý theo lô, hoặc cần Eloquent eager load trên từng lô | `chunkById()` hợp với callback xử lý cả lô, `lazyById()` hợp với vòng `foreach`. Giữ khóa phân trang duy nhất, ổn định và có mặt trong SELECT, nhóm các điều kiện `orWhere` để điều kiện theo ID áp đúng. Nếu chỉ cần hàng SQL, dùng các API theo lô tương ứng trên Query Builder. |
| Eloquent `cursor()` | Cần duyệt tuần tự một query, không eager load quan hệ | Tạo model dần khi iterator tiến. Driver vẫn có thể buffer tập kết quả. Với PDO MySQL unbuffered, cần duyệt hết hoặc đóng kết quả trước khi query tiếp trên cùng connection. Tránh đọc quan hệ trong loop nếu muốn giữ một SELECT. |

Nếu job vừa lọc `status = 'pending'` vừa đổi các hàng đã xử lý sang `done`, phân trang offset có thể bỏ hàng. Với bốn ID pending và batch 2, sau khi ghi `1,2` thành done, offset 2 trên tập còn lại `3,4` trả rỗng. `chunkById(2)` vẫn đọc `3,4` vì dùng điều kiện `id > 2` cho lô kế tiếp.

### Thứ tự đọc phải khớp khóa phân trang

`lazyById()` lấy khóa của hàng cuối lô rồi lọc `id > last_id`. `lazyByIdDesc()` dùng `id < last_id`. Thứ tự thực thi phải lần lượt đi theo khóa đó theo chiều tăng hoặc giảm. Trong Laravel 12.56.0, builder thay phần sắp xếp trên cột phân trang và giữ các `ORDER BY` trên cột khác trước nó. Kiểm cả thứ tự do global scope thêm vào.

Thử bốn hàng `(id, rank)` là `(1,30), (2,40), (3,10), (4,20)`. Với `orderBy('rank')->lazyById(2)`, lô đầu theo `rank ASC, id ASC` trả ID `[3,4]`. Lô sau lọc `id > 4` nên bỏ mất `1,2`. Chiều ngược lại với `orderByDesc('rank')->lazyByIdDesc(2)` trả `[2,1]` rồi bỏ mất `3,4`.

- Nếu thứ tự ID phù hợp, bỏ các `ORDER BY` xung đột và để API phân trang theo `id`. Kỳ vọng duyệt đúng `[1,2,3,4]` khi tăng và `[4,3,2,1]` khi giảm.
- Nếu cần xuất tăng theo rank, dùng keyset theo cặp ổn định `(rank, id)` với `ORDER BY rank, id`. Lô sau lọc `rank > last_rank OR (rank = last_rank AND id > last_id)`. Nhóm cả điều kiện đó khi kết hợp với bộ lọc khác. `id` phân thứ tự khi trùng rank. Cả hai giá trị cần ổn định trong lúc duyệt.
- Nếu đọc theo ID rồi mới sắp xếp đầu ra, lưu các giá trị cần xuất vào bộ nhớ hoặc vùng lưu tạm phù hợp với kích thước tập dữ liệu. Sắp theo `rank, id` trên toàn bộ kết quả. Sắp riêng trong từng lô chỉ đổi thứ tự trong lô đó.

Với hai cách xuất theo rank, kiểm đầu ra đúng thứ tự `[3,4,1,2]`. So cả danh sách ID, mỗi ID xuất hiện đúng một lần. Bốn hàng đầu ra vẫn có thể che cả ID trùng và ID bị bỏ.

### Chốt danh sách ID hay chốt giá trị xuất?

Mỗi lô chạy một SELECT mới. Mốc `id <= max_id` chỉ chặn ID lớn hơn mốc. Chốt danh sách ID cố định giúp giữ tập ID dự định đọc. Khi đọc lại từng lô, giá trị của một hàng có thể đã đổi hoặc hàng đã bị xóa. Ví dụ chốt `[1,2,3,4]`, rồi một tiến trình khác đổi rank của ID `2` từ `40` thành `99` và xóa ID `3`. Lần đọc sau có thể trả rank `99` và thiếu ID `3`.

Nếu đầu ra phải phản ánh cùng một thời điểm, chọn transaction và isolation/snapshot phù hợp với DB, hoặc ghi lại các giá trị cần xuất từ một lượt đọc nhất quán để dùng ở các lô sau. Với MySQL và môi trường production, đối chiếu isolation, cách giữ cùng snapshot qua các lô và chi phí giữ snapshot. Đo trên workload đích với một reader và một writer riêng, rồi so cả ID lẫn giá trị đầu ra sau một lần update và delete giữa hai lô.

## Đối chiếu source

- [Eloquent Builder](https://github.com/laravel/framework/blob/v12.56.0/src/Illuminate/Database/Eloquent/Builder.php), [Model](https://github.com/laravel/framework/blob/v12.56.0/src/Illuminate/Database/Eloquent/Model.php), [Connection](https://github.com/laravel/framework/blob/v12.56.0/src/Illuminate/Database/Connection.php) và [BuildsQueries](https://github.com/laravel/framework/blob/v12.56.0/src/Illuminate/Database/Concerns/BuildsQueries.php) ở Laravel 12.56.0.
- [PHP manual về buffered và unbuffered query trong MySQL](https://www.php.net/manual/en/mysqlinfo.concepts.buffering.php).
