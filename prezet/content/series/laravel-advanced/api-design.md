---
title: "Thiết kế API Laravel: Idempotency, bảo mật và versioning"
excerpt: "Phân tích sâu thiết kế API trong Laravel: idempotency, rate limiting, bảo mật (JWT vs OAuth), versioning và các bug production thực tế."
date: 2026-12-06
category: Advanced Laravel
image: /prezet/img/ogimages/series-laravel-advanced-api-design.webp
tags: [laravel, api, security, rate-limit, idempotency]
order: 13
---

API không chỉ là:

> "trả JSON cho frontend"

Nó là contract giữa systems.

Sai design →

* Bug production
* Security issue
* Khó scale

## 1. Problem (Production thật)

API:

```http
POST /api/payments
```

Client retry do timeout → gửi 2 request

### ❌ Issue

* User bị charge 2 lần 💀

## 2. Idempotency (cực kỳ quan trọng)

### Khái niệm

> Gọi API nhiều lần nhưng kết quả như 1 lần

### ❌ Sai

```php
Payment::create([...]);
```

### ✅ Đúng

#### Dùng Idempotency Key

```http
POST /payments
Idempotency-Key: abc123
```

Không triển khai bằng cặp `Cache::has()`/`Cache::put()`: hai request đồng thời có thể cùng charge trước khi ghi cache, và cache eviction xóa dấu idempotency. Thiết kế nguyên tử và xử lý trạng thái `processing` được trình bày ở mục 12.

### Insight

* Critical API → bắt buộc idempotent

## 3. Rate Limiting Strategy

### Vấn đề

* Spam API
* DDoS

### Laravel

```php
Route::middleware('throttle:60,1');
```

### Advanced Strategy

#### 1. User-based

```php
user_id + IP
```

#### 2. Dynamic limit

* Free: 60 req/min
* Premium: 1000 req/min

#### 3. Sliding window (advanced)

Chính xác hơn fixed window

### ⚠️ Sai lầm

* Rate limit global
* Không phân user

## 4. API Security (JWT vs OAuth)

OAuth 2.0 là authorization framework; JWT là một định dạng token. JWT có thể là access token trong OAuth, nhưng OAuth không bắt buộc JWT. Chọn Sanctum, Passport, session cookie hay bearer credential theo client, delegation, revocation và threat model; không chọn theo phân loại internal/public.

## 5. API Versioning

### Vấn đề

* Thay đổi API → break client

### Cách làm

#### 1. URL version

```http
/api/v1/users
```

#### 2. Header version

```http
Accept: application/vnd.api.v1+json
```

### Best practice

* Không break version cũ

## 6. Real Bug (Production 💀)

### Scenario

* Client retry
* Không idempotent

### Result

* Double payment

### Fix

* Idempotency key
* Logging

## 7. API Design Best Practices

* RESTful naming
* Use HTTP status đúng
* Validate input
* Consistent response

## 8. Anti-pattern

#### ❌ Không idempotent

#### ❌ Không rate limit

#### ❌ Expose sensitive data

## 9. Tips & Tricks

* Log request/response
* Use API gateway
* Monitor traffic

## 10. Mindset Senior

Junior:

> "API trả data là xong"

Senior:

> "API là contract, phải đảm bảo consistency + security"

## 11. Interview Questions

<details open>
<summary>1. Idempotency là gì?</summary>

Gọi nhiều lần không đổi kết quả

</details>

<details open>
<summary>2. Rate limit để làm gì?</summary>

Bảo vệ hệ thống

</details>

<details open>
<summary>3. JWT vs OAuth?</summary>

JWT là format token; OAuth2 là framework cấp quyền.

</details>

<details open>
<summary>4. Version API như thế nào?</summary>

URL hoặc header

</details>

<details open>
<summary>5. Bug double payment xảy ra khi nào?</summary>

Retry + không idempotent

</details>

## Kết luận

API design là nền tảng của hệ thống.

> Sai từ đầu → sửa rất tốn kém

Hiểu API = hiểu system integration

## 12. Idempotency có tính nguyên tử

Một cache `has()` rồi `put()` không bảo vệ hai request chạy đồng thời: cả hai có thể cùng thấy key chưa tồn tại và cùng charge. Tạo bảng `idempotency_records` với unique constraint trên `(account_id, key)`, lưu fingerprint của method/path/body đã chuẩn hóa, trạng thái `processing|completed|failed`, mã HTTP và response đã commit. Claim key bằng insert nguyên tử; request cùng key nhưng payload khác nhận `409`, request đang chạy nhận trạng thái có thể retry, request hoàn tất nhận lại cùng kết quả. Không lưu PAN/CVV hay secret trong record. Đặt retention theo thời hạn retry của client/provider.

```php
Schema::create('idempotency_records', function (Blueprint $table) {
    $table->id();
    $table->foreignId('account_id');
    $table->string('key', 128);
    $table->char('request_hash', 64);
    $table->string('state', 20);
    $table->json('response')->nullable();
    $table->timestamps();
    $table->unique(['account_id', 'key']);
});
```

Ranh giới giao dịch cần được thiết kế cẩn thận: không giữ transaction DB mở trong lúc gọi payment gateway. Persist intent trước, gọi provider với idempotency key ổn định, rồi ghi kết quả; webhook/provider reconciliation xử lý trường hợp timeout khiến kết quả không rõ. Tính idempotent phải bao phủ tác động bên ngoài chứ không chỉ response HTTP.

## 13. Contract HTTP và phân trang

Thiết kế resource, status code và lỗi như contract có version. `201 Created` kèm `Location` phù hợp khi tạo resource; `202 Accepted` nghĩa là đã nhận xử lý bất đồng bộ, không có nghĩa tác vụ đã thành công. Validation nên trả lỗi theo field ổn định, không trả exception, SQL hay stack trace. Phân trang offset dễ nhảy/đếm đắt khi dữ liệu đổi; cursor phù hợp feed lớn có thứ tự ổn định, cần tie-breaker duy nhất như `(created_at, id)`. Không đổi semantics của filter/sort âm thầm.

```php
Route::get('/orders', fn (Request $request) =>
    Order::query()
        ->where('account_id', $request->user()->account_id)
        ->orderByDesc('created_at')->orderByDesc('id')
        ->cursorPaginate(50)
);
```

Mỗi filter cần allowlist cột/sort, giới hạn kích thước trang, và ràng buộc quyền truy cập ở query. Cursor là opaque token, không phải cơ chế phân quyền.

## 14. Authentication không đồng nghĩa định dạng token

OAuth 2.0 là framework cấp quyền; JWT là định dạng token có thể dùng trong OAuth hoặc hệ thống khác. Laravel Sanctum phù hợp SPA first-party/các personal access token đơn giản; Passport triển khai OAuth2 khi cần delegated authorization. Session cookie, bearer token và client credentials có mô hình CSRF, lưu trữ, revoke và threat model khác nhau. Chọn theo client và trust boundary, không theo nhãn “internal/public”. Với browser cookie auth, giữ CSRF protection; bearer token không tự động an toàn nếu lưu trong nơi JavaScript đọc được.

## 15. Bài tập ôn tập

Thiết kế `POST /orders/{id}/capture`: viết state machine, unique key, xử lý timeout không rõ kết quả, webhook trùng, và response khi cùng key gửi payload khác. Chứng minh bằng ràng buộc DB nào ngăn double capture; ghi rõ phần nào phụ thuộc provider. Sau đó thiết kế pagination cursor và error contract cho endpoint danh sách đơn hàng.

## 16. JSON:API resources trong Laravel 13

Laravel 13 có first-party JSON:API resources nếu contract cần format JSON:API: resource objects, relationship inclusion, sparse fieldsets, links và headers. Đây không phải lý do tự động chuyển mọi API: đánh giá consumer compatibility, tooling, error format, filtering/pagination và migration plan. Relationship inclusion phải tiếp tục đi qua authorization/tenant scope; serializer không phải policy layer. Khi API đã dùng format riêng, Laravel API Resources có thể phù hợp và ít breaking hơn.
