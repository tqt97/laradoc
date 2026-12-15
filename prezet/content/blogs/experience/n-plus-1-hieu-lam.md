---
title: "N+1 Query trong Eloquent: đo số truy vấn, hàng đọc và hydration"
excerpt: "Phân biệt N+1 với tải quá nhiều dữ liệu, chọn eager loading, aggregate hay keyset theo contract và xác minh SQL thực thi."
date: 2026-04-12
category: Kinh nghiệm
image: /prezet/img/ogimages/blogs-experience-n-plus-1-hieu-lam.webp
tags: [laravel, n+1-query, eloquent, database, performance]
---

N+1 là lỗi số lần truy cập database tăng theo số record cha: lấy N model, sau đó phát thêm một query cho relation mỗi model. Cách sửa không phải luôn luôn gọi `with()`. Cần phân biệt **round trip**, **số hàng/bytes đọc**, **số model hydrate** và **chi phí query plan**; giảm query count có thể đồng thời làm RAM hoặc latency xấu đi.

## Phân biệt N+1 với tải thừa

```php
$users = User::query()->limit(100)->get();

foreach ($users as $user) {
    echo $user->profile?->bio;
}
```

Nếu relation chưa được load và mỗi user có profile riêng, truy cập property có thể tạo 100 query bổ sung. Trước khi sửa, đo query thực thi trong đúng request, gồm eager-load query, global scope, accessor và observer. `toSql()` chỉ cho biết SQL builder đang dựng; listener như `DB::listen` cho biết query chạy, bindings và thời gian.

Eager load relation cần hiển thị thường biến N+1 thành một query cha và một query relation theo tập khóa:

```php
$users = User::query()
    ->select(['id', 'name'])
    ->with('profile:id,user_id,bio')
    ->limit(100)
    ->get();
```

Khi giới hạn cột, giữ khóa cha và foreign key cần cho Eloquent ghép relation. Eager loading không làm dữ liệu miễn phí: nạp toàn bộ collection rất lớn vẫn tốn bytes, hydration, RAM và có thể tạo `IN` list lớn. Nếu chỉ cần số lượng, chọn aggregate thay vì hydrate relation. Nếu cần tập lớn, phân trang theo contract hoặc xử lý theo batch với khóa ổn định.

## Chọn hình dạng truy vấn theo đầu ra

| Cần trả về | Hướng thường phù hợp | Chi phí cần kiểm |
|---|---|---|
| Một vài field của relation cho trang giới hạn | Eager load cột cần thiết | Số hàng con, bytes và memory peak |
| Chỉ số lượng relation | Aggregate/count | Query plan và index trên foreign key/filter |
| Một scalar như tiêu đề mới nhất | Correlated subquery hoặc projection tương đương | Query plan; một SQL không đồng nghĩa chi phí O(1) |
| Nhiều hàng để export | Batch/keyset hoặc stream theo engine/driver | Buffering, thứ tự ổn định, transaction và backpressure |

Ví dụ subquery scalar giữ kết quả gọn khi cần tiêu đề gần nhất:

```php
$users = User::query()->addSelect([
    'latest_post_title' => Post::query()
        ->select('title')
        ->whereColumn('user_id', 'users.id')
        ->orderByDesc('created_at')
        ->orderByDesc('id')
        ->limit(1),
])->get();
```

Đây là một statement SQL, nhưng database vẫn có thể thực hiện công việc tương ứng cho từng user. Index ứng viên có thể bắt đầu từ `(user_id, created_at, id)`; xác nhận bằng `EXPLAIN` trên engine, cardinality và workload thật. Nếu client cần cả object bài viết, scalar projection không đáp ứng contract đó.

## Ngăn tái phát và kiểm chứng

Lazy-loading prevention trong môi trường phát triển/test có thể phát hiện relation bị truy cập ngoài dự kiến. Đây là guardrail, không phải chứng minh performance: eager load quá rộng vẫn có thể chậm. Feature test có thể khóa query count cho fixture cố định, nhưng cần tránh kỳ vọng brittle khi framework thêm query nội bộ. Kết hợp với log truy vấn chậm, trace theo request và kiểm tra số hàng trả về.

Với từng endpoint, so trước/sau trên cùng fixture: số query, tổng hàng đọc, payload, thời gian DB, thời gian hydrate và peak memory. Thử danh sách rỗng, một record, kích thước trang tối đa, relation thiếu, dữ liệu skew và quyền/tenant khác nhau. Chấp nhận thay đổi khi giảm bottleneck mục tiêu mà không đổi kết quả, thứ tự, visibility hay giới hạn bộ nhớ.
