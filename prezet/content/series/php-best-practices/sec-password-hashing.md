---
title: "Password Hashing – Cách lưu mật khẩu an toàn với Argon2id"
excerpt: "Hướng dẫn hash password an toàn trong PHP với password_hash, Argon2id, bcrypt, chống brute force và timing attack."
category: PHP Best Practices
date: 2025-09-28
order: 14
image: /prezet/img/ogimages/series-php-best-practices-sec-password-hashing.webp
---

## Nguyên tắc cốt lõi

👉 **Không bao giờ lưu password dạng plain text hoặc hash yếu**

👉 Rule:

* Hash password → lưu DB
* Verify password → login

## Bad Example (Anti-pattern)

```php
$hash = md5($password);
$hash = sha1($password);
$hash = hash('sha256', $password);
```

**Vấn đề**

* Quá nhanh → dễ brute force
* Không có salt đúng chuẩn
* Bị rainbow table attack

## Good Example (Best Practice)

### 1. Hash password

```php
$hash = password_hash($password, PASSWORD_ARGON2ID);
```

### 2. Verify password

```php
if (password_verify($input, $hash)) {
    // login success
}
```

### 3. Rehash khi cần

```php
if (password_needs_rehash($hash, PASSWORD_ARGON2ID)) {
    $hash = password_hash($input, PASSWORD_ARGON2ID);
}
```

### 4. Regenerate session

```php
session_regenerate_id(true);
```

### 5. Custom Argon2

```php
password_hash($password, PASSWORD_ARGON2ID, [
    'memory_cost' => 65536,
    'time_cost' => 4,
    'threads' => 3,
]);
```

## Giải thích sâu (Senior mindset)

### 1. Hashing vs Encryption

* Hash: 1 chiều
* Encrypt: có thể decrypt

👉 Password chỉ nên hash

### 2. Argon2id

👉 Memory-hard → chống GPU brute force

### 3. Salt

👉 password_hash tự generate salt

### 4. Timing attack

👉 So sánh string thường bị leak timing

👉 password_verify an toàn

### 5. bcrypt limitation

👉 72 bytes max → cần validate

## Tips & Tricks (Senior level)

### 1. Always use PASSWORD_DEFAULT hoặc ARGON2ID

### 2. Không tự viết hash

### 3. Thêm rate limit login

### 4. Không log password

### 5. Password reset phải dùng token

## Interview Questions

<details>
  <summary>1. Tại sao không dùng MD5?</summary>

**Summary:**

* Quá yếu

**Deep:**
Dễ brute force và rainbow table

</details>

<details>
  <summary>2. password_hash làm gì?</summary>

**Summary:**

* Hash password

**Deep:**
Tự salt + chọn algorithm

</details>

<details>
  <summary>3. Argon2id vs bcrypt?</summary>

**Summary:**

* Argon2id tốt hơn

**Deep:**
Memory-hard chống GPU

</details>

<details>
  <summary>4. password_verify an toàn ở đâu?</summary>

**Summary:**

* Timing-safe

**Deep:**
Không leak thời gian so sánh

</details>

<details>
  <summary>5. password_needs_rehash dùng khi nào?</summary>

**Summary:**

* Khi nâng cấp hash

**Deep:**
Update algorithm/cost

</details>

## Kết luận

👉 Password hashing là tuyến phòng thủ quan trọng nhất

Nếu sai → toàn bộ user bị compromise

👉 Luôn:

* password_hash
* password_verify
* Argon2id
* Rehash khi cần

## Chọn thuật toán và cost theo threat model

`PASSWORD_DEFAULT` là lựa chọn tương thích để PHP có thể đổi thuật toán mặc định theo thời gian; `PASSWORD_ARGON2ID` là lựa chọn tường minh khi runtime được build với hỗ trợ Argon2. Không giả định mọi môi trường production đều có cùng thuật toán hoặc extension. Kiểm tra khả năng runtime lúc deploy và lưu hash theo định dạng tự mô tả mà `password_verify()` hiểu được.

Cost không nên chép từ blog. Benchmark trên loại máy production dưới tải login dự kiến, chọn memory/time cost tạo độ trễ chấp nhận được nhưng vẫn giới hạn được CPU và RAM khi attacker gửi nhiều yêu cầu. Argon2id tiêu thụ bộ nhớ cho mỗi phép hash; cấu hình quá cao có thể biến endpoint login thành vector DoS. Rate limit, giới hạn concurrency và giám sát latency là một phần của thiết kế.

```php
$options = [
    'memory_cost' => 19 * 1024, // ví dụ cần benchmark trên runtime mục tiêu
    'time_cost' => 2,
    'threads' => 1,
];

$hash = password_hash($password, PASSWORD_ARGON2ID, $options);
if ($hash === false) {
    throw new RuntimeException('Password hashing failed');
}
```

Các con số trên chỉ minh họa cấu hình truyền vào API, không phải profile production được khuyến nghị. Khi dùng `PASSWORD_DEFAULT`, có thể truyền options phù hợp thuật toán hiện hành nhưng cần đánh giá lại khi PHP đổi mặc định.

## Quy trình verify và nâng cấp hash

Xác thực bằng `password_verify()`; không tự tách salt/cost từ chuỗi hash và không so sánh bằng `==`. Sau lần đăng nhập hợp lệ, kiểm tra `password_needs_rehash()` với policy hiện tại rồi ghi hash mới. Bản cập nhật cần có semantics cạnh tranh: chỉ thay hash cũ nếu credential chưa bị đổi đồng thời (optimistic condition trên giá trị hash cũ), tránh ghi đè thao tác đổi mật khẩu mới hơn.

```php
if (!password_verify($submittedPassword, $storedHash)) {
    return false;
}

if (password_needs_rehash($storedHash, PASSWORD_ARGON2ID, $options)) {
    $newHash = password_hash($submittedPassword, PASSWORD_ARGON2ID, $options);
    // UPDATE users SET password_hash = :new WHERE id = :id AND password_hash = :old
}
```

## Bcrypt và giới hạn đầu vào

Bcrypt chỉ xét tối đa 72 byte đầu vào. Byte không phải ký tự: chuỗi Unicode có thể chiếm nhiều byte. Không cắt mật khẩu âm thầm vì hai mật khẩu khác nhau có thể trở thành cùng prefix. Nếu cần tương thích bcrypt, đặt giới hạn byte rõ ràng khi đăng ký và migration; đừng tự pre-hash tùy tiện nếu chưa thiết kế encoding/domain separation và migration an toàn.

## Phần còn lại của hệ thống xác thực

Password hashing không chống credential stuffing, phishing, session theft hay abuse endpoint. Cần rate limiting theo nhiều tín hiệu, thông báo lỗi không tiết lộ tài khoản tồn tại, MFA cho rủi ro cao, reset token ngẫu nhiên một lần có expiry, thu hồi session sau đổi mật khẩu và không log password/token. `session_regenerate_id(true)` chỉ phù hợp trong flow session PHP được thiết kế đúng; regenerate không tự sửa toàn bộ race condition giữa các request đang chạy.
