---
title: "Eloquent trong production: Quan hệ, truy vấn và bộ nhớ"
excerpt: "Đọc SQL phía sau Eloquent, chọn eager loading phù hợp, xử lý tập dữ liệu lớn an toàn và đo chi phí query lẫn hydration."
date: 2026-07-05
category: Laravel
image: /prezet/img/ogimages/series-laravel-basics-laravel-eloquent-orm-deep-dive.webp
tags: [laravel, eloquent, orm, performance, n+1]
order: 13
---

Rất nhiều developer dùng Eloquent như sau:

```php
$users = User::all();
```

Và nghĩ rằng như vậy là “đúng”.

Nhưng trong production, Eloquent có thể:

* Gây N+1 query
* Làm chậm hệ thống
* Tốn memory

Nếu bạn không hiểu sâu.

## Eloquent ORM là gì?

Eloquent là ORM (Object Relational Mapping) của Laravel.

> Nó giúp bạn làm việc với database bằng object thay vì SQL.

Ví dụ:

```php
$user = User::find(1);
```

Thay vì:

```sql
SELECT * FROM users WHERE id = 1;
```

## Cách Eloquent hoạt động (bản chất)

Eloquent không “magic”, nó chỉ:

1. Build query
2. Execute SQL
3. Map result → object

Hiểu điều này cực kỳ quan trọng để optimize.

## N+1 Problem – Lỗi phổ biến nhất

### Ví dụ sai

```php
$users = User::all();

foreach ($users as $user) {
    echo $user->posts;
}
```

Query thực tế:

* 1 query lấy users
* N query lấy posts

Tổng: N+1 queries

## Cách giải: Eager Loading

```php
$users = User::with('posts')->get();
```

Query:

* 1 query users
* 1 query posts

Tổng: 2 queries

## Eager vs Lazy vs Lazy Eager

### 1. Lazy Loading

```php
$user->posts;
```

Query khi truy cập

### 2. Eager Loading

```php
User::with('posts')->get();
```

Load trước

### 3. Lazy Eager Loading

```php
$users->load('posts');
```

Load sau khi query

## Select Fields – Tránh load thừa

Sai:

```php
User::all();
```

Đúng:

```php
User::select('id', 'name')->get();
```

Giảm memory + tăng tốc

## Chunking – Xử lý dữ liệu lớn

```php
User::chunk(100, function ($users) {
    foreach ($users as $user) {
        // xử lý
    }
});
```

Tránh load toàn bộ vào RAM

## Đo SQL thay vì đếm query bằng cảm giác

Nếu query chậm:

* Check index
* Dùng EXPLAIN

Ví dụ:

```sql
EXPLAIN SELECT * FROM users WHERE email = 'test@example.com';
```

`with()` thường giảm số query, nhưng không tự làm query nhanh. Quan sát SQL, bindings, số dòng trả về và query plan trên database mục tiêu. Cẩn thận khi chọn cột: phải giữ khóa chính và khóa ngoại Eloquent cần để ghép relation.

Ở môi trường phát triển/test, có thể bật phát hiện lazy loading ngoài ý muốn:

```php
use Illuminate\Database\Eloquent\Model;

Model::preventLazyLoading(! app()->isProduction());
```

Điều này giúp bắt lỗi N+1 nhưng vẫn cần kiểm tra query sinh ra, đặc biệt với accessor, resource và quan hệ lồng nhau.

## Relationship Optimization

### Chỉ load field cần thiết

```php
User::with(['posts:id,user_id,title'])->get();
```

### Count thay vì load full

```php
User::withCount('posts')->get();
```

Tối ưu hơn nhiều

### Filter relation nhưng vẫn cần relation data

`whereHas()` lọc parent theo relation; `with()` nạp relation. Khi cần cùng điều kiện cho cả hai, `withWhereHas()` tránh viết lệch predicate:

```php
$users = User::withWhereHas('posts', function ($query) {
    $query->where('published', true);
})->get();
```

N+1 còn có thể xuất hiện khi đọc inverse relation từ child, accessor/resource truy cập relation ẩn, hoặc nested loop; inspect query log và bật `preventLazyLoading` trong test/dev.

## Model lifecycle và persistence semantics

Eloquent model là active record, không phải bản ghi đồng bộ tự động:

Laravel 13 không cho khởi tạo instance cùng class ngay trong lúc class đó đang boot (`boot`/trait `boot*`); code nested instantiation sẽ ném `LogicException`. Chuyển introspection/configuration ra khỏi boot cycle. Khi collection model được serialize rồi restore (ví dụ queue), eager-loaded relations nay được restore; điều này không bảo đảm snapshot dữ liệu cũ và có thể làm payload lớn, nên cân nhắc identifier/DTO khi cần semantics rõ.

* `get()` hydrate model objects; `toArray()`/Resource có thể tiếp tục truy cập relation và phát sinh query nếu lazy loading được bật.
* Dirty tracking (`isDirty`, `getDirty`, `wasChanged`) so sánh attribute hiện tại với original state; cast/mutator có thể làm biểu diễn PHP khác giá trị DB.
* `save()` có thể phát model events; bulk `update()`/`delete()` query builder thường không hydrate từng model nên không phát từng model event. Không dựa vào event để bảo đảm mọi bulk side effect.
* Mass assignment protection (`fillable`/`guarded`) là defense cho gán hàng loạt, không thay validation/authorization.
* Global scopes tiện nhưng có thể làm query ẩn điều kiện; khi dùng `withoutGlobalScopes`, kiểm tra lại tenant/soft-delete boundaries.

## Chọn cách đọc và cập nhật

* Eloquent khi quan hệ, casts và model behavior giúp code rõ.
* Query Builder/raw SQL khi aggregate/bulk query cần kiểm soát SQL; bind mọi value và whitelist identifier động.
* `paginate()` khi cần tổng trang; `simplePaginate()` khi không cần count; `cursorPaginate()` cho tập lớn với sort key ổn định và index phù hợp.
* Bao thao tác nhiều bảng trong `DB::transaction`; deadlock retry có thể chạy lại callback, nên không nhúng external side effect không idempotent.

## Bài tập ôn tập

Viết endpoint danh sách đơn hàng theo tenant với filter trạng thái, customer và tổng số item. Chỉ chọn field trả về; thêm test giới hạn query/N+1. Sau đó xử lý 200.000 bản ghi bằng `chunkById`, giả lập worker bị dừng giữa chừng và thiết kế resume/idempotency. Ghi query plan, memory peak và thời gian thay vì chỉ báo số query.

## Real Case Production

### Case: Dashboard

**Sai:**

* Load toàn bộ data
* Loop nhiều lần

**Đúng:**

* Dùng aggregate
* Dùng withCount
* Cache result

## Anti-pattern

### Dùng Eloquent cho mọi thứ

* Query phức tạp → nên dùng Query Builder

### Không dùng eager loading

* Gây N+1

### Load quá nhiều data

* Không select field

## Xử lý tập dữ liệu lớn và ghi đồng thời

`chunk()` phân trang theo offset; nếu callback thay đổi các dòng đang dùng làm điều kiện lọc, những dòng có thể bị bỏ qua hoặc xử lý lặp. Dùng `chunkById()` hoặc `lazyById()` khi quét theo khóa tăng dần và cập nhật các dòng trong lúc chạy. Nếu truy vấn có `OR`, gom điều kiện vào closure để điều kiện khóa được áp dụng đúng:

```php
User::where(function ($query) {
    $query->where('status', 'pending')
        ->orWhere('status', 'retry');
})->chunkById(500, function ($users) {
    foreach ($users as $user) {
        $user->update(['status' => 'processing']);
    }
});
```

Chọn khóa ổn định, thêm điều kiện idempotency cho side effect, và lưu tiến độ nếu job cần tiếp tục sau lỗi. Chunk giảm bộ nhớ; nó không thay thế transaction, khóa đồng thời hay cơ chế resume.

## Checklist điều tra query chậm

1. Tái hiện bằng dữ liệu và driver gần production.
2. Đo số query, thời gian, số dòng và bộ nhớ; phân biệt thời gian DB với hydration/serialization.
3. Xem query plan (`EXPLAIN`, hoặc công cụ tương ứng của hệ quản trị), kiểm tra index và phân bố dữ liệu.
4. Thử sửa một nguyên nhân mỗi lần; so sánh kết quả đúng và chi phí trước/sau.
5. Kiểm tra query cache, replica lag và tính nhất quán nếu thêm cache hoặc read/write split.

## Performance Tips

* Luôn nghĩ: query này chạy bao nhiêu lần?
* Log query trong dev
* Dùng debugbar hoặc telescope

## Mindset Senior

Junior:

> Code chạy là được

Senior:

> Query này có scale được không?

## Câu hỏi thường gặp (Interview)

### 1. N+1 problem là gì?

Một query lấy parent, rồi lazy load relation phát thêm query cho từng parent, khiến round-trip tăng gần tuyến tính theo row. Detect bằng query log/test lazy-loading guard; fix bằng eager load đúng quan hệ/cột hoặc aggregate nếu chỉ cần count.

### 2. Eager loading dùng khi nào?

Khi view/resource sẽ truy cập relation trên tập parent đã biết. Chọn đúng relation, constraint và cột khóa; eager-loading mọi relation có thể overfetch lớn hơn N+1 ban đầu.

### 3. Lazy vs Eager khác gì?

Lazy phát query lúc property/relation được truy cập và dễ gây N+1; eager thường chạy query relation theo tập parent. Lazy eager (`load`) phù hợp khi quyết định tải relation sau khi đã có collection.

### 4. Khi nào không nên dùng Eloquent?

Không mặc định bỏ Eloquent chỉ vì phức tạp. Dùng query builder/SQL khi cần projection/join/bulk operation cụ thể, đo được lợi ích; nhớ rằng raw query bỏ qua model casts/events/scopes và phải giữ parameter binding.

## Tài liệu tham khảo bổ sung

* [Eloquent: Mutators and Casting – Laravel 13](https://laravel.com/docs/13.x/eloquent-mutators)
* [Database Transactions – Laravel 13](https://laravel.com/docs/13.x/database#database-transactions)

### 5. Làm sao debug query trong Laravel?

Ghi SQL bindings đã redact, duration và request/job context; dùng `DB::listen`/APM/Telescope có kiểm soát. So execution plan và rows scanned trên DB production-like; không log secret hoặc bật query payload rộng trên production.

## Kết luận

Eloquent rất mạnh, nhưng:

> Dùng sai = performance tệ

Hiểu sâu giúp bạn:

* Tránh N+1
* Tối ưu query
* Scale hệ thống

## Tài liệu tham khảo

* [Eloquent: Getting Started – Laravel 13](https://laravel.com/docs/13.x/eloquent)
* [Eloquent Relationships – Laravel 13](https://laravel.com/docs/13.x/eloquent-relationships)
