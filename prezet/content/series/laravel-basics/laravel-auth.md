---
title: "Authentication và Authorization trong Laravel: Session, Token, Gate và Policy"
excerpt: "Phân biệt xác thực với phân quyền; chọn session, Sanctum hoặc Passport theo client, rồi áp dụng policy, scope dữ liệu và kiểm thử quyền."
date: 2026-08-19
order: 10
category: Laravel
image: /prezet/img/ogimages/series-laravel-basics-laravel-auth.webp
tags: [laravel, authentication, authorization, security, sanctum, policy]
---

Khi hệ thống có actor hoặc tài nguyên cần bảo vệ, xác định rõ:

* Xác thực người dùng (login)
* Phân quyền (ai làm được gì)

Nếu làm sai:

* Lộ dữ liệu
* Bypass quyền
* Rủi ro bảo mật nghiêm trọng

## Authentication vs Authorization

### Authentication (Auth)

> Xác định bạn là ai

* Login / Logout
* Token / Session

### Authorization (AuthZ)

> Xác định bạn được làm gì

* Role
* Permission

Nhớ nhanh:

* Auth = Who are you?
* AuthZ = What can you do?

## Authentication trong Laravel

Laravel cung cấp nhiều cách:

* Session-based (web)
* Token-based (API)

### Guards

```php
config/auth.php
```

Ví dụ:

```php
auth('web')->user();
auth('api')->user();
```

`api` chỉ dùng được nếu guard đó đã được cấu hình; ứng dụng Laravel mới không nhất thiết có API guard/token driver mặc định.

Guard xác định cách xác thực request hiện tại; provider xác định cách lấy user (model/database). Có thể có nhiều guard và provider, nhưng chọn guard đúng không tự cấp quyền truy cập tài nguyên.

## Sanctum vs Passport

### Sanctum

* Nhẹ
* Dễ dùng
* Phù hợp first-party SPA dùng cookie/session và API token đơn giản cho client không phải first-party.
* SPA stateful vẫn cần cấu hình domain, CORS/credentials và CSRF đúng; cookie session không phải bearer token.

### Passport

* OAuth2
* Phức tạp hơn
* Dành cho use case OAuth 2.0, như client bên thứ ba cần authorization grant/scopes; thêm issuer, key, expiry và lifecycle phức tạp.

Không chọn theo phần trăm hay kích thước hệ thống. Xác định ai là client, credential cần gì, token được cấp/thu hồi thế nào và có cần OAuth flow hay không.

## Authorization trong Laravel

### Gate (simple)

```php
Gate::define('is-admin', function ($user) {
    return $user->is_admin;
});
```

### Policy (best practice)

```bash
php artisan make:policy PostPolicy
```

```php
public function update(User $user, Post $post)
{
    return $user->id === $post->user_id;
}
```

### Sử dụng

```php
$this->authorize('update', $post);
```

## RBAC (Role-Based Access Control)

### Ví dụ

* Admin → full quyền
* Editor → edit content
* User → chỉ xem

### Cách triển khai

* roles table
* permissions table
* pivot tables

Hoặc dùng package (vd: spatie/laravel-permission)

RBAC gán quyền qua role; hệ thống lớn có thể cần thêm scope theo tenant, ownership, trạng thái tài nguyên hoặc thuộc tính (ABAC). Không để role `admin` trở thành bypass toàn cục nếu có yêu cầu phân tách tenant. Token abilities là giới hạn bổ sung của token; vẫn phải kiểm tra policy của user trên đối tượng đích.

## Real Case Production

**Admin Panel**

* Authentication xác định user; policy/gate xác định họ có quyền quản trị tác vụ cụ thể.

```php
Route::middleware(['auth', 'role:admin'])
```

**Edit Post**

```php
$this->authorize('update', $post);
```

**API**

* Dùng Sanctum
* Token-based auth

## Anti-pattern

**Check quyền trong controller**

```php
if ($user->role === 'admin')
```

Hardcode, khó maintain

**Không dùng policy**: Logic phân tán

### Token không expire

Security risk

## Security Best Practices

* Hash password (bcrypt/argon2)
* Rate limit login
* CSRF protection
* Validate input

## Ranh giới bảo mật cần kiểm tra

* Session login: regenerate session ID sau khi đăng nhập/đổi quyền; logout invalidates session và regenerate CSRF token.
* Cookie-authenticated SPA: bảo vệ CSRF; Bearer token trong `Authorization` header có threat model khác.
* Token: giới hạn ability, expiry/revocation, lưu an toàn phía client và không ghi token vào log. Ability không thay policy.
* Object-level authorization: với mọi `show/update/delete`, thử actor khác tenant, user chưa đăng nhập và resource không tồn tại. Chỉ ẩn nút ở UI không bảo vệ endpoint.
* Registration/password reset: rate limit, phản hồi không tiết lộ email có tài khoản hay không, và kiểm tra quy trình revoke session/token sau sự cố.

Authentication lifecycle còn gồm verify email, reset password, remember-me, session expiry, logout all devices và xử lý tài khoản bị khóa. Với hành động nhạy cảm (đổi email, payout, thay MFA), yêu cầu re-authentication/MFA và audit event. Password phải hash bằng algorithm phù hợp; không tự mã hóa reversible. Recovery code nên hash và chỉ dùng một lần.

Skeleton Laravel 13 mới đặt session `serialization` mặc định là `json` để giảm rủi ro PHP deserialization gadget chain. Khi nâng ứng dụng đang dùng `php` serialization sang skeleton/config mới, active sessions sẽ bị invalidated; giữ `php` có thể duy trì session cũ nhưng cần hiểu trade-off và tránh lưu object trong session. Đưa re-login vào kế hoạch release, nhất là khi người dùng đang thực hiện flow nhiều bước.

Session cookie cần `Secure`, `HttpOnly`, `SameSite` phù hợp domain/SPA; TLS bắt buộc ở production. CORS chỉ quyết định browser cho phép đọc response cross-origin, không phải authorization và không thay CSRF. Login cần rate limit theo account/IP, chống enumeration và credential stuffing, nhưng lockout không nên biến thành denial-of-service dễ dàng.

Authorization gồm quyết định và query scope. Policy bảo vệ thao tác trên một model; list/search/export cần scope ở DB để không tải hoặc đếm record khác tenant. Gọi policy tại mọi boundary, kể cả job/service action không có HTTP middleware. Permission cache phải invalidation khi role bị đổi/thu hồi.

## Kiểm thử 401, 403 và rò rỉ dữ liệu

Viết feature test cho unauthenticated (401 hoặc redirect theo web guard), authenticated nhưng bị từ chối (403), actor sở hữu resource, actor khác owner, token thiếu ability và dữ liệu cross-tenant. Kiểm tra cả truy vấn danh sách đã scope, không chỉ policy của một record.

Thêm test session fixation (ID đổi sau login), logout/revoke, expired token, policy với soft-deleted record và response forgot-password không tiết lộ account. Với multi-tenant, seed hai tenant và assert endpoint list/search/export không trả count, aggregate hay relation của tenant kia. Job phải nhận actor/context rõ; đừng giả định HTTP middleware tự bảo vệ worker.

## Bài tập ôn tập

Thiết kế đăng nhập cho first-party SPA và app di động của đối tác. Vẽ credential flow riêng, CSRF/CORS, cấp/thu hồi token, scope và authorization trên từng order. Giải thích tại sao Sanctum, Passport hay session được chọn; thêm test cho stolen/expired/revoked token và truy cập chéo tenant.

## Tài liệu tham khảo

* [Authentication – Laravel 13](https://laravel.com/docs/13.x/authentication)
* [Authorization – Laravel 13](https://laravel.com/docs/13.x/authorization)
* [Sanctum – Laravel 13](https://laravel.com/docs/13.x/sanctum)
* [Passport – Laravel 13](https://laravel.com/docs/13.x/passport)

## Performance Tips

* Cache permission
* Tránh query quyền nhiều lần

## Mindset

Junior:

> Check login là đủ

Senior:

> Phải thiết kế hệ thống auth & permission rõ ràng, scalable

## Câu hỏi thường gặp (Interview)

<details open>
<summary>1. Authentication và Authorization khác nhau như thế nào?</summary>

Authentication resolve principal/credential của request; authorization quyết định principal có thể làm gì trên resource trong context hiện tại. User đã login vẫn có thể bị từ chối theo ownership, tenant hoặc trạng thái record.

</details>

<details open>
<summary>2. Guard trong Laravel là gì?</summary>

Guard xác định cách authenticate request; provider xác định cách lấy user. Nhiều guard không tự tạo ranh giới quyền; chọn middleware/guard rõ trên từng route.

</details>

<details open>
<summary>3. Sanctum vs Passport khác nhau thế nào?</summary>

Sanctum phù hợp first-party SPA cookie auth và personal access token đơn giản; Passport dùng khi cần OAuth2 grants/scopes cho clients độc lập. Chọn theo credential flow và trust boundary, không theo quy mô app.

</details>

<details open>
<summary>4. Gate và Policy khác nhau thế nào?</summary>

Gate phù hợp ability không gắn model cụ thể; Policy gom quyết định quanh resource. Cả hai phải được gọi ở boundary; list query vẫn cần scope riêng.

</details>

<details open>
<summary>5. RBAC là gì?</summary>

RBAC gán quyền qua role để quản trị tập quyền; nó không mô hình hóa mọi điều kiện tenant/owner/trạng thái. Kết hợp policy/attribute rules khi quyết định phụ thuộc context và kiểm soát role escalation.

</details>

## Kết luận

Authentication & Authorization là nền tảng bảo mật hệ thống.

> Làm đúng → hệ thống an toàn
> Làm sai → rủi ro rất lớn
