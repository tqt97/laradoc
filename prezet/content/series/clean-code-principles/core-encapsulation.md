---
title: "Encapsulation là gì? Áp dụng trong PHP & Laravel để bảo vệ business logic"
excerpt: "Hướng dẫn chuyên sâu về Encapsulation, từ PHP thuần đến Laravel, giúp bảo vệ dữ liệu, enforce business rule và thiết kế hệ thống bền vững."
tags: [encapsulation, information-hiding, data-protection]
date: 2025-10-04
order: 10
image: /prezet/img/ogimages/series-clean-code-principles-core-encapsulation.webp
---

> "Hide internal state, expose behavior"

## Phần 1: Bản chất thật sự của Encapsulation

Encapsulation KHÔNG chỉ là:

* private / public

Encapsulation là:

* Ẩn **data**
* Chỉ expose **behavior hợp lệ**

#### Ví dụ bản chất

```php
$account->balanceMinor = 1000;
```

→ Sai

```php
$account->deposit(1000); // amountMinor
```

→ Đúng

## Phần 2: Bad Example (PHP thuần)

```php
class BankAccount {
    public string $accountNumber;
    public int $balanceMinor;
    public array $transactions = [];
}

$account = new BankAccount();

// ❌ phá vỡ rule
$account->balanceMinor = -999999;

// ❌ không có audit
$account->balanceMinor += 1000;

// ❌ fake transaction
$account->transactions[] = ['amount_minor' => 1000000];
```

#### Vấn đề

* Không kiểm soát state
* Không enforce business rule
* Không audit

## Phần 3: Refactor (PHP thuần)

#### Step 1: Ẩn data

```php
class BankAccount {
    private string $accountNumber;
    private int $balanceMinor;
    private array $transactions = [];

    public function __construct(string $accountNumber, int $balanceMinor) {
        if ($balanceMinor < 0) {
            throw new Exception('Invalid balance');
        }

        $this->accountNumber = $accountNumber;
        $this->balanceMinor = $balanceMinor;
    }
}
```

#### Step 2: Expose behavior

```php
public function deposit(int $amountMinor): void {
    if ($amountMinor <= 0) {
        throw new Exception('Invalid amount');
    }

    $this->balanceMinor += $amountMinor;
    $this->transactions[] = [
        'type' => 'deposit',
        'amount_minor' => $amountMinor
    ];
}
```

#### Step 3: Business rule

```php
public function withdraw(int $amountMinor): void {
    if ($amountMinor <= 0) {
        throw new Exception('Invalid amount');
    }

    if ($amountMinor > $this->balanceMinor) {
        throw new Exception('Insufficient funds');
    }

    $this->balanceMinor -= $amountMinor;
    $this->transactions[] = [
        'type' => 'withdraw',
        'amount_minor' => $amountMinor,
    ];
}
```

#### Step 4: Read-only access

```php
public function getBalanceMinor(): int {
    return $this->balanceMinor;
}
```

## Phân tích sâu

#### 1. Encapsulation = bảo vệ invariant

Invariant:

* balance không âm trong domain; ở database cần constraint/concurrency strategy tương ứng

#### 2. Encapsulation = enforce rule

* Không ai bypass được withdraw

#### 3. Encapsulation = kiểm soát side effect trong object

* mutation và audit có thể được phối hợp trong process; lưu bền vững vẫn cần transaction/constraint phù hợp

## Phần 4: Advanced - Value Object

```php
class Money {
    private int $amountMinor;

    public function __construct(int $amountMinor) {
        if ($amountMinor < 0) {
            throw new Exception('Money cannot be negative');
        }

        $this->amountMinor = $amountMinor;
    }

    public function add(Money $money): Money {
        return new Money($this->amountMinor + $money->amountMinor);
    }
}
```

#### Insight

* Data không bao giờ invalid
* Không cần validate lại nhiều nơi

## Phần 5: Mapping sang Laravel

#### 1. Model Encapsulation

```php
class User extends Model {

    protected $fillable = ['name'];

    public function changeEmail(string $email): void {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Invalid email');
        }

        $this->email = $email;
    }
}
```

#### 2. Attribute Casting

```php
protected $casts = [
    'balance_minor' => 'integer'
];
```

#### 3. Accessor / Mutator

```php
public function setEmailAttribute($value) {
    if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Invalid email');
    }

    $this->attributes['email'] = $value;
}
```

#### 4. Service Layer bảo vệ logic

```php
class BankService {
    public function deposit(User $user, int $amountMinor) {
        // logic ở đây
    }
}
```

## Phần 6: Encapsulation + các nguyên lý khác

#### 1. SRP

* Class chịu trách nhiệm quản lý state

#### 2. Law of Demeter

* Không expose structure sâu

#### 3. DDD

* Aggregate root bảo vệ state

## Phần 7: Khi nào cần Encapsulation?

* Khi có business rule
* Khi có state quan trọng
* Khi cần audit

## Khi nào KHÔNG cần?

* DTO đơn giản
* Data tạm

## Pitfalls

#### 1. Getter/Setter tràn lan

* Không còn encapsulation

#### 2. Anemic Model

* Data có nhưng không có behavior

#### 3. Over-engineering

* Bọc quá nhiều layer

## Advanced Insight (Staff level)

#### 1. Encapsulation = Boundary

* Giữa domain và external

#### 2. Encapsulation = Anti-corruption layer

* Bảo vệ domain khỏi input bẩn

#### 3. Encapsulation = giảm coupling

* Không ai biết internal structure

## Câu hỏi phỏng vấn

<details>
  <summary>1. Encapsulation là gì?</summary>

**Summary:**

* Ẩn data, expose behavior

**Deep:**

* Bảo vệ invariant
* Enforce rule

</details>

<details>
  <summary>2. Getter/Setter có phải encapsulation?</summary>

**Summary:**

* Không hẳn

**Deep:**

* Nếu chỉ expose data → sai

</details>

<details>
  <summary>3. Encapsulation giúp gì trong system lớn?</summary>

**Summary:**

* Bảo vệ domain

**Deep:**

* Giảm bug
* Dễ maintain

</details>

## Kết luận

Encapsulation không phải là:

* giấu biến

Mà là:

> kiểm soát cách data được thay đổi

Nếu bất kỳ code nào có thể sửa state trực tiếp → hệ thống của bạn đang rất dễ lỗi.

## Invariant trong object chưa đủ bảo vệ invariant trong database

Encapsulation chặn caller hợp lệ sửa state tùy tiện trong process, nhưng không ngăn hai request đồng thời cùng đọc balance rồi ghi đè nhau, raw SQL, mass assignment hay một worker khác. Invariant quan trọng phải được bảo vệ ở mọi boundary phù hợp: domain method, authorization, transaction/locking/version check, unique/check constraint và audit trail.

Ví dụ dùng integer minor units để tránh binary floating-point; production vẫn phải gắn currency/scale/rounding policy và xử lý overflow rõ. Không lưu balance và transaction history bằng hai thao tác rời nếu yêu cầu atomicity: transaction database, ledger model và concurrency control cần được thiết kế cùng nhau.

Trong Eloquent, `private` property không tự tạo aggregate boundary nếu controller có thể gọi `fill()`/`update()` tùy tiện hoặc model được sửa qua query builder. Giới hạn mass assignment, expose command methods cho rule quan trọng và test cả đường persistence thực.
