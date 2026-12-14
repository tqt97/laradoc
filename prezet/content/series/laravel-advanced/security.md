---
title: "Security Deep Dive"
excerpt: "Hướng dẫn bảo mật Laravel ở cấp độ Staff/Architect: phân tích attack vector thực tế (CSRF, XSS, SQLi, SSRF, RCE), authentication/authorization nâng cao, token security, encryption, secure upload, và chiến lược defense-in-depth trong production."
category: Laravel
date: 2026-11-04
order: 14
image: /prezet/img/ogimages/series-laravel-advanced-security.webp
---

Ở level Staff, bạn không chỉ “bảo vệ hệ thống” — bạn phải **nghĩ như attacker**:

* Họ có thể inject gì?
* Họ có thể bypass ở đâu?
* Họ có thể abuse logic business không?

Security = attacker mindset + system design

## I. Security Principles (Core)

### 1. Defense in Depth

Không tin vào 1 layer duy nhất:

* Validate input
* Escape output
* Auth + Policy
* Infra (WAF, CDN)

### 2. Least Privilege

User/service chỉ có quyền tối thiểu cần thiết.

### 3. Fail Securely

* Khi lỗi → deny, không allow

## II. Authentication Deep Dive

### 1. Session Fixation

**Attack**

* Attacker set session trước
* User login → reuse session

**Fix**

```php
Auth::login($user);
$request->session()->regenerate();
```

### 2. Token Hijacking

**Attack**

* Token bị leak (XSS, network)

**Fix**

* HTTPS only
* HttpOnly cookie
* Short TTL

### 3. Refresh Token Rotation

**Flow**

1. Access token hết hạn
2. Dùng refresh token
3. Generate token mới + revoke token cũ

Tránh reuse token bị đánh cắp

## III. Authorization (Real-world)

### RBAC vs ABAC

| Type | Mô tả           |
| ---- | --------------- |
| RBAC | Role-based      |
| ABAC | Attribute-based |

### Policy bypass bug

```php
if ($user->isAdmin()) {
    return true;
}
```

Nếu admin bị hack → toàn hệ thống bị bypass

### Multi-tenant security

```php
Post::where('tenant_id', auth()->user()->tenant_id)
```

Không filter → data leak 💥

## IV. XSS (Advanced)

**Stored vs Reflected**

* Stored: lưu DB
* Reflected: qua URL

**Bypass**

```html
<img src=x onerror=alert(1)>
```

**Laravel Fix**

```php
{{ $data }} // escape
```

**Advanced**

* Content Security Policy (CSP)

## V. SQL Injection (Advanced)

**ORM không phải luôn safe**

```php
User::whereRaw("email = '$email'")
```

vẫn dính injection

**Fix**

```php
User::where('email', $email)
```

## VI. SSRF (Server-Side Request Forgery)

**Attack**

```php
file_get_contents($url);
```

Attacker gửi:

```
http://localhost:3306
```

access internal service

**Fix**

* Validate URL
* Block internal IP

## VII. File Upload RCE

**Attack**

Upload file `.php`

```php
<?php system($_GET['cmd']); ?>
```

**Fix**

```php
$request->validate([
    'file' => 'mimes:jpg,png'
]);
```

* Rename file
* Store outside public

## VIII. Encryption - Key Management

**Problem**

* Key leak = toàn bộ data leak

**Strategy**

* Rotate key
* Use env + secret manager

## IX. Replay Attack (Deep)

**Attack**

* Gửi lại request cũ

**Fix**

* Nonce
* Timestamp
* Idempotency key

## X. Brute Force Defense

```php
Route::middleware('throttle:5,1');
```

Advanced:

* CAPTCHA
* IP ban

## XI. Secure Headers

```php
X-Frame-Options: DENY
Content-Security-Policy: default-src 'self'
```

## XII. Secrets Management

**Problem**

* Leak .env

**Fix**

* Không commit .env
* Dùng Vault / AWS Secrets Manager

## XIII. Logging & Monitoring

* Log auth
* Detect anomaly
* Alert

## XIV. Attack Surface Mapping

**Entry points**

* API
* Upload
* Auth

Phải audit toàn bộ

## XV. Interview Questions (Staff Level – Real Interview Simulation)

> Phần này được thiết kế theo format phỏng vấn thật: có câu hỏi tình huống, follow-up deep dive, và đánh giá tư duy hệ thống (không phải định nghĩa học thuộc).

**CSRF trong hệ thống thực tế**

<details open>
<summary>Q1: CSRF là gì và trong Laravel cơ chế chống CSRF hoạt động như thế nào?</summary>

**Trả lời chuẩn:**
CSRF (Cross-Site Request Forgery) là tấn công khi attacker khiến user đã đăng nhập thực hiện hành động không mong muốn.

**Cơ chế Laravel:**

* Laravel sinh CSRF token cho mỗi session
* Token được gửi qua form / header
* Middleware CSRF của framework kiểm tra token cho request browser có cookie session; tên class mặc định thay đổi ở Laravel 13.

**Follow-up deep:**

* CSRF có xảy ra với API stateless không?
  → Không, nếu dùng JWT đúng cách (không dùng cookie)

* Nếu disable CSRF thì nguy hiểm gì?
  → Bất kỳ form POST nào cũng có thể bị forge

</details>

**XSS và impact production**

<details>
<summary>Q2: Phân biệt Stored XSS và Reflected XSS? Trong hệ thống lớn impact là gì?</summary>

**Trả lời:**

* Stored XSS: payload lưu DB → ảnh hưởng toàn user
* Reflected XSS: qua URL → ảnh hưởng từng request

**Impact production:**

* Steal session cookie
* Inject script vào dashboard admin
* Chain attack → account takeover

**Follow-up:**

* Vì sao {!! !!} trong Blade nguy hiểm?
* CSP có thay thế được escape không?
  → Không, CSP chỉ là layer bổ sung

</details>

**SQL Injection (Real-world thinking)**

<details>
<summary>Q3: ORM của Laravel có hoàn toàn chống SQL Injection không?</summary>

**Trả lời:**
Không hoàn toàn.

**Nguy hiểm nằm ở:**

```php
DB::select("SELECT * FROM users WHERE email = '$email'");
```

**Follow-up:**

* Eloquent whereRaw có an toàn không?
→ Không nếu inject string trực tiếp

* Làm sao DB layer chống injection?
→ Prepared statements

</details>

**Authentication (production mindset)**

<details>
<summary>Q4: Session fixation attack là gì và Laravel chống nó thế nào?</summary>

**Trả lời:**
Attacker ép user dùng session ID có sẵn, sau login session bị chiếm.

**Laravel fix:**

```php
$request->session()->regenerate();
```

**Follow-up:**

* Vì sao regenerate session quan trọng sau login?
→ tránh reuse session cũ

</details>

**JWT vs OAuth2 (system design)**

<details>
<summary>Q5: Khi nào dùng JWT và khi nào dùng OAuth2?</summary>

**Trả lời:**

* OAuth2: delegated authorization/client access theo grant phù hợp
* JWT: một định dạng token có thể được dùng trong OAuth2 hoặc hệ thống khác

**Follow-up deep:**

* JWT có revoke được không?
→ Không dễ (vì stateless)

* Giải pháp revoke JWT?
→ blacklist hoặc short TTL + refresh token

</details>

**SSRF (Staff level question)**

<details>
<summary>Q6: SSRF là gì? Vì sao rất nguy hiểm trong hệ thống cloud?</summary>

**Trả lời:**
Server bị ép gửi request đến internal system.

**Ví dụ:**

* [http://localhost:3306](http://localhost:3306)
* [http://169.254.169.254](http://169.254.169.254) (AWS metadata)

**Impact:**

* Lộ AWS credentials
* Access internal service

**Follow-up:**

* Chặn SSRF như thế nào?
→ allowlist nếu có thể; nếu không, kiểm tra DNS/IP, redirect, protocol và egress policy.

</details>

**File Upload RCE**

<details>
<summary>Q7: File upload có thể dẫn đến RCE như thế nào?</summary>

**Trả lời:**
Upload file chứa PHP code → server execute

**Fix:**

* Validate mime type
* Store outside public
* Rename file random

**Follow-up:**

* mime validation có đủ không?
→ Không (có thể fake)

</details>

**Multi-tenant security**

<details>
<summary>Q8: Làm sao tránh data leak trong multi-tenant system?</summary>

**Trả lời:**
Luôn enforce tenant scope ở query layer

```php
Post::where('tenant_id', auth()->user()->tenant_id)
```

**Follow-up:**

* Nếu dev quên filter thì sao?
→ dùng global scope

</details>

**Replay attack**

<details>
<summary>Q9: Replay attack là gì và giải pháp production?</summary>

**Trả lời:**
Gửi lại request cũ để duplicate action

**Fix:**

* nonce
* timestamp
* idempotency key

**Follow-up:**

* khác gì idempotency?
→ replay = attack, idempotency = design

</details>

**System thinking question**

<details>
<summary>Q10: Nếu hệ thống API bị traffic 10x đột ngột + có attack bot, bạn xử lý thế nào?</summary>

**Trả lời kỳ vọng (Staff level):**

* Rate limiting (Redis)
* CDN / WAF
* Cache layer
* Queue offload
* Block IP anomaly

**Follow-up:**

* Bottleneck đầu tiên thường là gì?
→ DB + connection pool

</details>

## XVI. Tổng kết Tổng kết

Ở level Staff:

* Phải hiểu attacker nghĩ gì
* Phải audit toàn hệ thống
* Phải build nhiều layer defense

Security không phải feature → là nền tảng

## XVII. Laravel 13 và threat model

Laravel 13 yêu cầu PHP 8.3 trở lên. Middleware CSRF mặc định được đặt tên `PreventRequestForgery`; kiểm tra middleware thực tế trong skeleton/upgrade path thay vì copy lớp `VerifyCsrfToken` từ bài cũ. CSRF bảo vệ browser gửi credential tự động bằng cookie; API bearer-token không tự miễn rủi ro nếu token bị đánh cắp/XSS. Laravel 13 bổ sung kiểm tra `Sec-Fetch-Site` trong bảo vệ request; đây là defense-in-depth, không thay CSRF token/origin policy.

## XVIII. SSRF và URL fetcher

Nếu tính năng fetch URL do user nhập, ưu tiên allowlist hostname/scheme. Nếu phải cho phép rộng: resolve DNS rồi chặn IPv4/IPv6 private, loopback, link-local, multicast và metadata ranges; kiểm tra lại sau redirect và mỗi lần resolve để giảm DNS rebinding. Chuẩn hóa IP/hostname, chặn userinfo/port bất thường, giới hạn redirect, response bytes, thời gian, protocol; egress firewall là lớp mạnh. Chặn chuỗi `localhost` hay một IP không đủ.

## XIX. Upload và browser security

Validation `mimes` dựa trên nội dung/MIME detection nhưng không chứng minh file an toàn. Giới hạn kích thước, kiểm tra loại thực, giải mã/re-encode ảnh, randomize tên, lưu private/outside webroot, antivirus/sandbox theo threat model và phát file qua authorized download. Không render SVG/HTML upload cùng origin tin cậy. CSP giảm impact XSS nhưng không thay output encoding; cookie browser dùng `Secure`, `HttpOnly`, `SameSite` phù hợp auth flow.

## XX. Authorization là kiểm tra trên từng object

Policy/Gate phải chạy cho từng resource, kể cả nested route/bulk action. Scope tenant trong query giảm nguy cơ IDOR; global scope tiện nhưng raw query, background job hoặc `withoutGlobalScopes()` có thể vượt qua. Xác thực actor/job context, tenant ownership và quyền trên trạng thái hiện tại. Deny-by-default, test hai tenant chéo nhau và kiểm tra cache key có tenant dimension.

## XXI. Mật khẩu, secrets và crypto

Dùng Laravel Hash cho password, Encrypter cho dữ liệu cần khôi phục; mã hóa không thay quyền truy cập. APP_KEY compromise ảnh hưởng encrypted payload/cookie; quy trình rotation phải tính dữ liệu cũ và worker. Không log access token, session, password reset URL hay payment data. Secrets manager, least privilege, rotation và audit truy cập là vòng đời; `.env` chỉ là phương tiện cấu hình deploy.

## XXII. Security review checklist có thể tái lập

Với mỗi endpoint ghi actor, object, tenant, input, side effect, rate limit và data classification. Kiểm thử CSRF/authz, mass assignment, SQL raw bindings, replay/duplicate webhook signature (raw body + timestamp + constant-time compare), upload, SSRF redirects/DNS, response error leakage và log redaction. Thực hiện dependency advisories/patching trong CI. Các câu hỏi phỏng vấn phía trên cần cập nhật: OAuth không đối lập JWT; JWT có thể revoke qua state/rotation policy; tenant global scope không thay authorization.
