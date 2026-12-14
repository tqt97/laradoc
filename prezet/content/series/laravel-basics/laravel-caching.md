---
title: "Caching trong Laravel: Consistency, Invalidation và Chống Stampede"
excerpt: "Thiết kế cache key, TTL và invalidation; hiểu stampede, distributed lock, stale data và trade-off của từng cache store."
date: 2026-09-02
category: Laravel
image: /prezet/img/ogimages/series-laravel-basics-laravel-caching.webp
tags: [laravel, cache, performance, redis, architecture]
order: 19
---

Rất nhiều developer biết dùng cache như sau:

```php
Cache::put('users', $users, 60);
```

Nhưng trong production, cache không chỉ là "lưu dữ liệu".

Nếu dùng sai, bạn sẽ gặp:

* Data sai lệch
* Cache không update
* Bug khó debug

Cache là con dao 2 lưỡi.

## Cache là gì?

Cache là cơ chế:

> Lưu dữ liệu tạm thời để giảm truy vấn database

Mục tiêu:

* Tăng tốc độ
* Giảm load DB

## Laravel hỗ trợ những loại cache nào?

* File
* Database
* Redis
* Memcached

Chọn store theo latency, độ bền, chia sẻ giữa process, vận hành và failure mode. Redis phổ biến nhưng không phải mặc định đúng cho mọi workload; cache có thể mất dữ liệu và ứng dụng cần fallback phù hợp.

## Cache hoạt động như thế nào?

Flow cơ bản:

```txt
Request → Check Cache
    ↓
Có → trả về
Không → query DB → lưu cache → trả về
```

## Cache Aside (phổ biến nhất)

```php
$data = Cache::remember('users.active.v1', 60, function () {
    return User::all();
});
```

Laravel tự:

* Check cache
* Nếu không có → chạy callback

## Cache Invalidation – Phần khó nhất

> "There are only two hard things in Computer Science: cache invalidation and naming things"

### Ví dụ sai

* Update DB nhưng không clear cache

Dẫn đến:

* Data cũ
* Bug production

## Cách xử lý cache đúng

### Clear cache khi update

```php
Cache::forget('users');
```

### Dùng Cache Tag

```php
Cache::tags(['users'])->put('users.list', $data);
```

```php
Cache::tags(['users'])->flush();
```

Clear theo group; cache tags chỉ khả dụng với một số store, nên xác minh driver trước khi chọn cách invalidation này. `Cache::flush()` xóa cả các key ngoài dự kiến trong shared store và có thể không tôn trọng prefix.

### TTL hợp lý

* Không quá dài
* Không quá ngắn

## Chiến lược cache (Senior Level)

### Cache Aside

* Phổ biến
* Dễ implement

### Write Through

* Ghi DB và cập nhật cache trong cùng use case; đây không phải transaction nguyên tử giữa hai hệ thống. Phải xử lý lỗi một bên, thứ tự ghi và retry.

### 3. Write Behind

* Ghi cache trước, DB sau

Write-behind xác nhận ghi trước khi dữ liệu bền vững ở DB, nên cần hàng đợi bền vững, retry, deduplication và reconciliation; không phải chiến lược mặc định của Laravel. Cache-aside đơn giản nhưng cũng không đảm bảo consistency nếu invalidate sai thời điểm.

## Real Case Production

### Case: Dashboard

❌ Sai:

* Query nhiều bảng
* Load real-time

✅ Đúng:

```php
Cache::remember('dashboard.stats', 300, function () {
    return [
        'users' => User::count(),
        'orders' => Order::count(),
    ];
});
```

### Case: API

* Cache response
* Reduce DB load

## Anti-pattern

**Cache mọi thứ**: Tốn memory + khó quản lý

**Không clear cache**: Data sai

**TTL không hợp lý**: Cache vô dụng hoặc sai

## Performance Tips

* Cache query nặng
* Cache data ít thay đổi
* Chọn shared store phù hợp workload; Redis là một lựa chọn phổ biến, cần vận hành và theo dõi riêng.

## Thiết kế cache key và vòng đời dữ liệu

Key phải chứa mọi chiều làm thay đổi kết quả: tenant, user/permission scope, locale, filter đã validate/allowlist, phiên bản schema hoặc feature flag cần thiết. Chuẩn hóa params trước khi hash để tránh hai query khác nhau dùng chung key. Không đưa PII/token vào key nếu không cần.

```php
$canonicalize = function (array $value) use (&$canonicalize): array {
    if (! array_is_list($value)) {
        ksort($value);
    }

    foreach ($value as $key => $item) {
        if (is_array($item)) {
            $value[$key] = $canonicalize($item);
        }
    }

    return $value;
};

$normalizedFilters = $canonicalize($filters);
$key = 'tenant:'.$tenantId.':catalog:v2:'
    .hash('sha256', json_encode($normalizedFilters, JSON_THROW_ON_ERROR));

$products = Cache::remember($key, now()->addMinutes(5), function () use ($tenantId, $filters) {
    return Product::query()
        ->where('tenant_id', $tenantId)
        ->where('active', true)
        ->when($filters['category_id'] ?? null, fn ($query, $id) => $query->where('category_id', $id))
        ->get();
});
```

Nếu output được localize hoặc filter query theo permission/user, đưa đúng dimension đó vào key và closure/query. Key không thay thế authorization scope trong query.

TTL là giới hạn stale dự kiến, không phải cơ chế invalidation chính xác. Sau write, invalidate các key liên quan sau commit; nếu nhiều writer hoặc cache được dùng làm nguồn quyết định nghiệp vụ, cần thiết kế concurrency nhất quán hơn.

## Stampede, lock và stale-while-revalidate

Khi key hot hết hạn, nhiều request cùng miss có thể đồng loạt truy vấn DB. Dùng TTL jitter, stale-while-revalidate hoặc lock có timeout để giảm dồn tải. Lock cache yêu cầu store hỗ trợ atomic locks và các process dùng chung store; đặt expiry lớn hơn thời gian critical section, xử lý không lấy được lock và không coi lock thay thế unique constraint/transaction.

Với Laravel 13, `Cache::flexible` hỗ trợ khoảng fresh/stale để trả stale value trong lúc refresh theo cấu hình. Chỉ dùng nếu dữ liệu stale trong khoảng đó chấp nhận được; kiểm tra behavior với driver đang triển khai.

Laravel 13 đổi default fallback cache/Redis key prefixes sang dấu gạch ngang; app có config `prefix` riêng thường không bị ảnh hưởng. Khi upgrade app dựa vào framework fallback, key namespace có thể đổi làm cache/session cũ không còn được thấy. Xác minh config và kế hoạch cache warm-up/session continuity, không giả định tên key giống giữa major versions.

Lock chỉ điều phối process cùng dùng một atomic-lock store; timeout lock ngắn hơn tác vụ có thể cho hai worker cùng chạy sau khi lock hết hạn. Bao critical section bằng timeout rõ ràng và idempotent update:

```php
Cache::lock('catalog-refresh:'.$tenantId, 30)->block(5, function () use ($tenantId) {
    // Kiểm tra lại độ mới khi đang giữ lock rồi refresh cache của tenant.
});
```

## Cache failure và đo lường

Quyết định rõ khi store lỗi: fail open bằng query DB có thể gây quá tải khi Redis outage; fail closed giữ an toàn nhưng làm request lỗi; stale fallback cần nguồn và tuổi dữ liệu được kiểm soát. Theo dõi hit/miss, lỗi store, latency, key cardinality, memory/eviction và tải DB. Cache hit ratio cao không chứng minh dữ liệu đúng hay request nhanh hơn.

## Tài liệu tham khảo

* [Cache – Laravel 13](https://laravel.com/docs/13.x/cache)

## Mindset

Junior:

> Cache để nhanh hơn

Senior:

> Cache để giảm load hệ thống và scale

## Câu hỏi thường gặp (Interview)

<details open>
<summary>1. Cache là gì và dùng để làm gì?</summary>

Giữ kết quả tái sử dụng trong thời hạn/policy cụ thể để giảm compute/latency; cần xác định source of truth, consistency window, key scope, eviction và behavior khi store lỗi.

</details>

<details open>
<summary>2. Cache Aside là gì?</summary>

Đọc key, nếu miss thì lấy source và populate. Race giữa nhiều miss tạo stampede; invalidation write path, TTL jitter, lock/stale refresh và key version là các quyết định riêng.

</details>

<details open>
<summary>3. Cache invalidation là gì?</summary>

Đảm bảo cache không phục vụ value cũ ngoài consistency window; có thể delete/update tag/key version hoặc TTL. Không có invalidation tổng quát miễn phí, và DB commit + cache delete không atomic.

</details>

<details open>
<summary>4. Redis dùng để làm gì trong Laravel?</summary>

Redis có thể làm các store đó nếu cấu hình/operations phù hợp; tách keyspace/cluster, eviction, persistence và capacity theo workload. Redis cache outage có thể làm DB quá tải khi mọi request miss.

</details>

<details open>
<summary>5. Khi nào không nên dùng cache?</summary>

Khi dữ liệu nhạy consistency, hit rate thấp, invalidation đắt hoặc cache outage làm correctness không rõ. Đo hit/miss và cost tổng trước khi đưa cache vào đường đi.

</details>

## Kết luận

Cache không chỉ là kỹ thuật tăng tốc.

> Nó là chiến lược quan trọng để scale hệ thống.

Dùng đúng:

* App nhanh hơn
* DB nhẹ hơn

Dùng sai:

* Bug khó debug
* Data sai
