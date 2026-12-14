---
title: "Prepared Statements – Cách chống SQL Injection trong PHP"
excerpt: "Hướng dẫn sử dụng prepared statements với PDO để chống SQL Injection, đảm bảo an toàn dữ liệu và tối ưu hiệu năng."
category: PHP Best Practices
date: 2025-09-28
order: 15
image: /prezet/img/ogimages/series-php-best-practices-sec-sql-prepared.webp
---

## Nguyên tắc cốt lõi

👉 **Không bao giờ nối chuỗi SQL với input từ user**

👉 Rule:

* SQL + input → luôn dùng prepared statement

## Bad Example (Anti-pattern)

```php
$email = $_POST['email'];
$db->query("SELECT * FROM users WHERE email = '$email'");
```

**Vấn đề**

Input:

```sql
' OR '1'='1
```

👉 Query trở thành:

```sql
SELECT * FROM users WHERE email = '' OR '1'='1'
```

👉 Leak toàn bộ data

## Good Example (Best Practice)

### 1. Named parameters

```php
$stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email');
$stmt->execute(['email' => $email]);
```

### 2. Positional parameters

```php
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$id]);
```

### 3. Bind type

```php
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
```

### 4. Insert safe

```php
$stmt = $pdo->prepare(
    'INSERT INTO users (name, email) VALUES (:name, :email)'
);
```

### 5. PDO config

```php
PDO::ATTR_EMULATE_PREPARES => false
```

👉 Bắt buộc dùng real prepared

### 6. Dynamic column (whitelist)

```php
$allowed = ['id', 'name'];
$col = in_array($sort, $allowed, true) ? $sort : 'id';
```

## Giải thích sâu (Senior mindset)

### 1. SQL Injection là gì?

👉 Inject SQL vào query

```sql
'; DROP TABLE users; --
```

### 2. Prepared statement hoạt động thế nào?

👉 Query và data tách riêng:

* SQL: template
* Data: bind sau

👉 DB không parse data như SQL

### 3. Tại sao escape string không đủ?

👉 Escape thủ công dễ sai

👉 Prepared statement = chuẩn nhất

### 4. Emulated vs real prepared

* Emulated: PHP xử lý
* Real: DB xử lý

👉 Real an toàn hơn

### 5. Không bind được column/table

```php
ORDER BY :column ❌
```

👉 Phải whitelist

## Tips & Tricks (Senior level)

### 1. Luôn dùng PDO hoặc ORM

### 2. Disable emulate prepares

### 3. Log query lỗi

### 4. Combine với validation

### 5. ORM không phải lúc nào cũng an toàn

👉 Raw query vẫn cần prepared

## Interview Questions

<details>
  <summary>1. SQL Injection là gì?</summary>

**Summary:**

* Inject SQL

**Deep:**
User control query → leak data

</details>

<details>
  <summary>2. Prepared statement giúp gì?</summary>

**Summary:**

* Tách data khỏi SQL

**Deep:**
DB không parse data thành SQL

</details>

<details>
  <summary>3. Có thể bind column name không?</summary>

**Summary:**

* Không

**Deep:**
Phải whitelist

</details>

<details>
  <summary>4. PDO::ATTR_EMULATE_PREPARES là gì?</summary>

**Summary:**

* Fake prepared

**Deep:**
Nên tắt để dùng real prepared

</details>

<details>
  <summary>5. ORM có chống SQL injection không?</summary>

**Summary:**

* Có nhưng không hoàn toàn

**Deep:**
Raw query vẫn nguy hiểm

</details>

## Kết luận

👉 Parameter binding là biện pháp cốt lõi để value không bị hiểu thành SQL syntax

Identifier và từ khóa động cần whitelist; authorization và giới hạn truy vấn phải được xử lý riêng

👉 Luôn:

* Prepare
* Bind
* Whitelist

## Ranh giới bảo vệ của bind parameter

Parameter đại diện cho **value**, không đại diện cho cú pháp SQL. Không thể bind tên bảng, tên cột, từ khóa `ASC/DESC` hay một danh sách placeholder bất kỳ bằng một parameter. Những phần cấu trúc đến từ input phải được ánh xạ qua whitelist do ứng dụng kiểm soát:

```php
$sortColumns = [
    'created' => 'created_at',
    'email' => 'email',
];
$sortColumn = $sortColumns[$requestedSort] ?? 'created_at';
$direction = $requestedDirection === 'asc' ? 'ASC' : 'DESC';

$sql = "SELECT id, email FROM users ORDER BY {$sortColumn} {$direction}";
```

Whitelist phải map key bên ngoài sang identifier nội bộ; đừng chỉ kiểm tra chuỗi có trong một danh sách rồi quên kiểm soát direction. Với `IN (...)`, tạo một placeholder cho từng giá trị hoặc dùng API query builder phù hợp.

## PDO: cấu hình, type và khả năng tương thích

Bật exception mode để lỗi SQL không bị bỏ qua như kết quả rỗng; chỉ chọn emulated hay native prepares sau khi kiểm tra driver, tính năng SQL và behavior cần thiết. `PDO::ATTR_EMULATE_PREPARES => false` là lựa chọn hữu ích với nhiều cấu hình MySQL nhưng không phải định luật an toàn cho mọi driver. Native prepare không thay thế bind đúng cách; emulation cũng không tự động đồng nghĩa injection khi dùng API đúng. Kiểm thử trên chính database/driver production.

```php
$pdo = new PDO($dsn, $user, $password, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    // Quyết định ATTR_EMULATE_PREPARES theo driver và integration tests.
]);
```

Bind type khi semantics quan trọng, nhất là integer `LIMIT`, boolean và giá trị null. Tránh đưa raw exception/query có dữ liệu nhạy cảm vào response hoặc log không kiểm soát.

## Parameterization không giải quyết mọi rủi ro truy vấn

Prepared statement chặn việc value bị diễn giải thành SQL syntax, nhưng không đảm bảo authorization, tenant isolation, chống mass assignment, an toàn logic nghiệp vụ hay giới hạn tài nguyên. Một câu query đã parameterize vẫn có thể trả dữ liệu tenant khác nếu thiếu predicate quyền truy cập. Parameter cũng không làm `LIKE` literal: `%` và `_` vẫn là wildcard theo ngữ nghĩa LIKE; escape wildcard nếu nghiệp vụ yêu cầu tìm kiếm chính xác.

`PDO::prepare()` không biến mọi query thành prepared statement nếu caller vẫn nối input vào chuỗi SQL trước đó. Quy tắc review là xác định từng đoạn SQL: value phải bind; identifier/keyword phải chọn từ mapping tĩnh; quyền truy cập phải được kiểm tra riêng.
