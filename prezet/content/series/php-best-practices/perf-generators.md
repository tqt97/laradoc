---
title: "Generators – Xử lý dữ liệu lớn theo luồng trong PHP"
excerpt: "Tìm hiểu Generators trong PHP (yield) để xử lý file lớn, dataset lớn với giảm bộ nhớ khi consumer xử lý tuần tự. Kèm ví dụ thực tế, best practices và interview questions."
category: PHP Best Practices
date: 2025-09-26
order: 8
image: /prezet/img/ogimages/series-php-best-practices-perf-generators.webp
---

## Generator là gì?

Generator là một cách để **trả về từng phần dữ liệu (lazy)** thay vì toàn bộ array.

👉 Dùng `yield` thay vì `return`

## Bad Example (Anti-pattern)

```php
function getAllUsers(PDO $pdo): array
{
    return $pdo->query('SELECT * FROM users')->fetchAll();
}
```

**Vấn đề**

* Load toàn bộ data vào RAM
* Dataset lớn → crash
* Không scalable

## Good Example (Best Practice)

### 1. File processing

```php
function readLines(string $path): \Generator
{
    $handle = fopen($path, 'r');

    try {
        while (($line = fgets($handle)) !== false) {
            yield trim($line);
        }
    } finally {
        fclose($handle);
    }
}
```

👉 Đọc từng dòng → giảm bộ nhớ khi consumer xử lý tuần tự

### 2. Database chunking

```php
function getAllUsers(PDO $pdo, int $chunk = 1000): \Generator
{
    $offset = 0;

    do {
        $stmt = $pdo->prepare('SELECT * FROM users LIMIT :l OFFSET :o');
        $stmt->bindValue(':l', $chunk, PDO::PARAM_INT);
        $stmt->bindValue(':o', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll();

        foreach ($rows as $row) {
            yield User::fromArray($row);
        }

        $offset += $chunk;
    } while (count($rows) === $chunk);
}
```

### 3. Lazy range

```php
function lazyRange(int $start, int $end): \Generator
{
    for ($i = $start; $i <= $end; $i++) {
        yield $i;
    }
}
```

### 4. Chain generator

```php
function activeUsers(PDO $pdo): \Generator
{
    foreach (getAllUsers($pdo) as $user) {
        if ($user->isActive()) {
            yield $user;
        }
    }
}
```

## Giải thích sâu

### 1. Lazy evaluation

Generator chỉ tạo giá trị khi cần

👉 Không compute trước

### 2. Memory model

* Array → O(n)
* Generator + consumer không tích lũy → O(1) theo số phần tử

👉 Khác biệt cực lớn với big data

### 3. Streaming mindset

Generator = stream data

👉 Phù hợp:

* File lớn
* API stream
* Queue processing

### 4. yield vs return

* `return`: kết thúc function
* `yield`: pause và resume

👉 Function trở thành iterator

### 5. yield from

```php
yield from anotherGenerator();
```

👉 Compose dễ dàng

## Tips & Tricks (Senior level)

### 1. Rule

👉 Dataset lớn → dùng generator

### 2. Laravel

* `cursor()` thay cho `get()`

```php
User::cursor()->each(fn($u) => ...);
```

### 3. Không dùng cho mọi case

👉 Small dataset → array vẫn ok

### 4. Debug khó hơn

👉 Vì lazy → không thấy data ngay

### 5. Kết hợp pipeline

Generator + filter + map → giống stream processing

## Interview Questions

<details>
  <summary>1. Generator là gì?</summary>

**Summary:**

* Trả dữ liệu từng phần

**Deep:**
Dùng yield → không load toàn bộ vào memory

</details>

<details>
  <summary>2. Generator vs array?</summary>

**Summary:**

* Generator tiết kiệm RAM

**Deep:**
Array load toàn bộ, generator lazy load

</details>

<details>
  <summary>3. Khi nào nên dùng generator?</summary>

**Summary:**

* Dataset lớn

**Deep:**
File lớn, DB lớn, streaming

</details>

<details>
  <summary>4. yield from là gì?</summary>

**Summary:**

* Chain generator

**Deep:**
Delegate iteration cho generator khác

</details>

<details>
  <summary>5. Nhược điểm của generator?</summary>

**Summary:**

* Debug khó

**Deep:**
Lazy → không thấy data ngay, khó trace

</details>

## Kết luận

👉 Generator giúp:

* Tiết kiệm memory
* Scale với dataset lớn
* Code theo kiểu stream

> Nếu dữ liệu lớn, đo peak memory của cả producer lẫn consumer; array vẫn phù hợp khi cần random access hoặc kết quả nhỏ

## Đọc generator như một hợp đồng tài nguyên

Generator trì hoãn việc tạo phần tử; nó không biến cả pipeline thành O(1) một cách thần kỳ. Nếu consumer gọi `iterator_to_array()`, giữ toàn bộ object trong một collection, hoặc gom kết quả để sort, bộ nhớ vẫn tăng theo số phần tử. Mô hình chính xác hơn là:

| Cách xử lý | Bộ nhớ thường gặp | Điều kiện |
|---|---:|---|
| Tạo mảng đầy đủ | O(n) | Toàn bộ kết quả được giữ lại |
| Generator + consumer xử lý rồi bỏ | O(1) theo số phần tử | Mỗi phần tử được giải phóng trước phần tử kế tiếp |
| Generator + batch k phần tử | O(k) | Kích thước batch bị chặn |
| Generator + consumer tích lũy | O(n) | Consumer giữ tham chiếu tới dữ liệu |

Cần phân biệt memory của PHP với buffer ở driver, network, framework và process supervisor. `PDOStatement::fetch()` từng dòng không đồng nghĩa driver luôn stream từ server; hành vi phụ thuộc driver và cấu hình buffered query. Laravel `cursor()` cũng không thay thế việc kiểm tra giới hạn driver, eager loading và lifecycle của connection.

### Tránh OFFSET cho batch dài

Ví dụ `LIMIT/OFFSET` ở trên có hai rủi ro: offset lớn có thể tốn chi phí scan tăng dần; đồng thời insert/delete giữa các batch có thể làm bản ghi bị lặp hoặc bỏ sót. Với bảng có khóa tăng đơn điệu, keyset pagination thường ổn định và hiệu quả hơn:

```php
function usersAfter(PDO $pdo, int $lastId, int $batchSize): iterable
{
    $stmt = $pdo->prepare(
        'SELECT id, email FROM users WHERE id > :last_id ORDER BY id LIMIT :limit'
    );
    $stmt->bindValue(':last_id', $lastId, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $batchSize, PDO::PARAM_INT);
    $stmt->execute();

    while (($row = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) {
        yield $row;
    }
}
```

Để chạy nhiều batch, caller cập nhật `lastId` sau mỗi row và định nghĩa rõ snapshot semantics: job cần nhìn thấy dữ liệu tại thời điểm bắt đầu, hay chấp nhận dữ liệu mới phát sinh trong lúc chạy? Câu trả lời ảnh hưởng transaction, isolation, checkpoint và khả năng resume.

### Exception, đóng generator và side effect

Generator có thể chưa chạy cho tới lần iterate đầu tiên. `finally` bên trong generator chỉ hữu ích sau khi generator đã vào thân hàm; resource acquisition và cleanup phải đặt quanh đúng lifecycle. Nếu consumer dừng sớm, giải phóng tham chiếu tới generator/iterator một cách rõ ràng và không giữ nó trong object sống lâu. Tránh đặt side effect không idempotent trong generator nếu caller có thể iterate lại hoặc retry.

### Đo đúng trước khi tối ưu

So sánh array và generator bằng cùng input, cùng consumer và cùng PHP/driver; đo `memory_get_peak_usage(true)`, elapsed time, throughput và số query. Đo cả trường hợp consumer giữ lại kết quả lẫn xử lý rồi bỏ. Generator giảm eager allocation nhưng có thể tăng overhead gọi hàm/iterator; quyết định dựa trên profile và giới hạn vận hành, không dựa riêng vào cú pháp `yield`.
