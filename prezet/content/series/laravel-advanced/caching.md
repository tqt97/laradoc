---
title: "Caching Strategy Advanced – Cache Aside, Stampede, Distributed Cache"
excerpt: "Phân tích sâu các chiến lược cache trong Laravel: cache aside, write-through, stampede, consistency và distributed cache với Redis."
date: 2026-05-30
category: Advanced Laravel
image: /prezet/img/ogimages/series-laravel-advanced-caching.webp
tags: [laravel, cache, redis, performance, distributed]
order: 7
---

> Nếu database là trái tim,thì cache là “turbo” của hệ thống.

Nhưng cache cũng là thứ:

* Dễ làm sai nhất
* Gây bug khó debug nhất

## 1. Problem (Production thật)

API:

```php
GET /api/products
```

Traffic tăng:

* 1k → 50k request/min

DB bắt đầu:

* CPU 100%
* Query chậm

## 2. Naive Solution

```php
Cache::remember('products', 60, function () {
    return Product::all();
});
```

Nghe ổn… nhưng chưa đủ.

## 3. Các chiến lược cache (Deep)

### 3.1 Cache Aside (Lazy Loading)

```php
$data = Cache::get($key);

if (!$data) {
    $data = DB::query(...);
    Cache::put($key, $data, 60);
}
```

Ưu điểm:

* Đơn giản
* Phổ biến nhất

Nhược điểm:

* Cache miss → DB hit

### 3.2 Write-through và cache invalidation

Không ghi cache trước database như ví dụ naïve dưới đây: nếu DB thất bại, cache trở thành nguồn dữ liệu sai. Với dữ liệu quan trọng, ghi DB trước; sau commit mới xóa hoặc cập nhật cache. DB vẫn là source of truth.

```php
DB::transaction(fn () => $product->update($attributes));
Cache::forget("product:{$product->id}");
```

Nếu tiến trình chết giữa commit và invalidate, dùng transactional outbox hoặc versioned key; callback `afterCommit` giảm cửa sổ lỗi nhưng không thay outbox khi cần bảo đảm giao phát. “Write-through” chỉ có nghĩa đường ghi đồng bộ cập nhật cả store và cache theo một giao thức xác định, không làm hai hệ thống tự động thành một transaction.

### 3.3 Write-behind

Write-behind xác nhận ghi vào cache trước rồi đồng bộ xuống DB bất đồng bộ. Nếu cache là nơi duy nhất giữ write và Redis mất dữ liệu trước khi worker persist, dữ liệu nghiệp vụ mất. Chỉ dùng khi có durable log/queue, replay, ordering, backpressure và reconciliation; không dùng cho order/payment/inventory như một tối ưu đơn giản.

## 4. Cache Stampede (cực nguy hiểm)

### Scenario

* Cache hết hạn
* 1000 request cùng lúc

Tất cả query DB

### Fix

#### 1. Cache Lock

```php
Cache::lock('refresh:products', 10)->block(5, function () use ($key) {
    // Kiểm tra lại sau khi lấy lock: request khác có thể vừa refresh cache.
    if (Cache::has($key)) {
        return Cache::get($key);
    }

    $data = Product::query()->where('active', true)->get();
    Cache::put($key, $data, now()->addMinute());

    return $data;
});
```

Lock chỉ hiệu quả nếu cache store hỗ trợ atomic locks và các app server dùng cùng backend; timeout lock phải lớn hơn thời gian refresh dự kiến, đồng thời phải xử lý lock timeout. Không dùng lock làm invariant nghiệp vụ thay DB constraint.

#### 2. Stale-While-Revalidate

Trả data cũ, update async

#### 3. Random TTL

```php
$ttl = now()->addSeconds(60 + random_int(0, 20));
Cache::put($key, $data, $ttl);
```

Jitter phân tán thời điểm hết hạn của nhiều key; nó không ngăn nhiều request cùng miss một key.

## 5. Cache Consistency (khó nhất)

### Problem

```php
Cache::remember('user:1', ...);
User::update(...);
```

Cache stale ❌

### Fix

#### Cache Invalidation

```php
Cache::forget('user:1');
```

### Hard Problem

> “There are only two hard things in Computer Science:
> cache invalidation and naming things”

## 6. Distributed Cache (Redis)

### Vấn đề

* Multiple servers
* Cache phải shared

### Giải pháp

* Redis cluster

### Use case

* Session
* Rate limiting
* Queue

## 7. Key Design (rất quan trọng)

### Bad

```txt
user1
```

### Good

```txt
user:{id}
```

### Rule

* Có namespace
* Có version

## 8. Đo hiệu quả thay vì hứa “x10”

Không có con số benchmark chung cho Redis/cache. Đo hit ratio, p95/p99, DB query count/latency, payload size, memory và chi phí invalidation trên workload đại diện. Cache một query vốn rẻ có thể làm tăng độ trễ và vận hành mà không đem lại lợi ích.

## 9. Anti-pattern

* **Cache everything**: Memory explode

* **Không invalidate**: Data sai

* **TTL quá dài**: Data stale

## 10. Tips & Tricks

* Cache theo key nhỏ
* TTL hợp lý
* Log cache hit/miss

## 11. Mindset Senior

Junior:

> “Thêm cache cho nhanh”

Senior:

> “Phải hiểu consistency và trade-off”

## 12. Interview Questions

<details open>
<summary>1. Cache aside là gì?</summary>

Load từ cache, miss thì query DB

</details>

<details open>
<summary>2. Cache stampede là gì?</summary>

Nhiều request hit DB cùng lúc khi cache miss

</details>

<details open>
<summary>3. Write-through vs write-behind?</summary>

Sync vs async write

</details>

<details open>
<summary>4. Làm sao tránh stale data?</summary>

Cache invalidation

</details>

<details open>
<summary>5. Khi nào không nên dùng cache?</summary>

Data cần real-time consistency

</details>

## Kết luận

Cache giúp system scale mạnh.

> Nhưng dùng sai → bug khó debug nhất hệ thống

Hiểu cache = hiểu distributed system

## 13. TTL, negative cache và stampede theo key

Cache key nên biểu diễn đầy đủ mọi yếu tố ảnh hưởng kết quả: tenant, locale, role/entitlement, filter, sort, page và schema version. Dùng canonicalization cho query parameters để hai request tương đương không tạo key khác nhau; không đưa dữ liệu nhạy cảm vào key nếu backend/metric có thể lộ. Negative caching (ghi nhận “không tồn tại”) giảm truy vấn lặp nhưng có thể trì hoãn việc nhìn thấy record vừa tạo, vì vậy TTL ngắn và invalidate lúc create.

Lock refresh nên khóa theo key hoặc nhóm dữ liệu có cùng nguồn; một lock toàn cục làm giảm concurrency. Với stale-while-revalidate, tách fresh TTL và stale TTL, chỉ một worker làm refresh, client đọc stale có giới hạn, và cung cấp fallback khi refresh lỗi. Cần cân nhắc stale data có hợp lệ cho từng domain; quyền truy cập/tồn kho/payment không thể stale tùy tiện.

## 14. Cache không phải consistency protocol

Invalidation sau write vẫn có cửa sổ giữa commit và forget. Versioned key có thể giảm race: DB lưu version, key là `product:{id}:v{version}`, update version trong transaction; reader nhận version mới rồi không thể lấy entry cũ. Nhưng version lookup vẫn cần nguồn đáng tin, và old keys cần TTL/cleanup. Transactional outbox hữu ích khi invalidation phải được giao lại sau crash. Cache tag hỗ trợ invalidation nhóm tùy driver, song không phải driver nào cũng hỗ trợ giống nhau.

## 15. Đo và quyết định

Cache hit ratio đơn lẻ có thể gây hiểu nhầm nếu key hiếm hoặc payload lớn. Theo dõi hit/miss theo namespace, bytes/eviction, Redis memory policy, connection saturation, lock wait, DB query avoided và p95 end-to-end. Đặt giới hạn payload/key count và tránh cache cả collection không phân trang. Load test cold-start và mass expiry, không chỉ warm benchmark. Bài tập: thiết kế cache cho catalog theo tenant/locale/category, cập nhật giá, invalidation lỗi và quy tắc stale tối đa.
