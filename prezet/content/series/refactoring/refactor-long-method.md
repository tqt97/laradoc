---
title: "Refactor Long Method và Cách Xử Lý Hiệu Quả"
excerpt: "Trong quá trình phát triển phần mềm, Long Method (hàm quá dài) là một trong những “code smell” phổ biến nhất. Khi một method trở nên quá dài, nó không chỉ khó đọc mà còn rất khó bảo trì, test và mở rộng."
category: Refactoring
date: 2026-03-08
order: 5
image: /prezet/img/ogimages/series-refactoring-refactor-long-method.webp
---

## Mô tả

Trong quá trình phát triển phần mềm, **Long Method (hàm quá dài)** là một trong những “**code smell**” phổ biến nhất. Khi một method trở nên quá dài, nó không chỉ khó đọc mà còn rất khó bảo trì, test và mở rộng.

Bài này sẽ đi sâu vào **các tình huống thực tế (case)** khi gặp Long Method và cách xử lý chúng bằng các kỹ thuật refactoring kinh điển như:

* Extract Method
* Replace Temp with Query
* Introduce Parameter Object
* Replace Method with Method Object
* Decompose Conditional

🎯 Mục tiêu là giúp bạn **biến code dài, rối → thành code rõ ràng, có cấu trúc, dễ maintain**.

## Extract Method (Tách Method)

**🚨 Problem**

Bạn có một đoạn code trong method có thể **gom nhóm lại thành một chức năng riêng**.

```php
final class Statement
{
    public function __construct(
        private string $customerName,
        private int $outstandingMinor,
    ) {}

    public function printOwing(): void
    {
        $this->printBanner();
        printf("name: %s\n", $this->customerName);
        printf("amount: %d\n", $this->outstandingMinor);
    }

    private function printBanner(): void
    {
        echo "Outstanding statement\n";
    }
}
```

**✅ Solution**

Tách phần render chi tiết thành một method cohesive, đồng thời giữ nguyên output, thứ tự ghi và giá trị. `printOwing()` còn vai trò điều phối; `printDetails()` đặt tên cho boundary hiển thị:

```php
final class Statement
{
    public function __construct(
        private string $customerName,
        private int $outstandingMinor,
    ) {}

    public function printOwing(): void
    {
        $this->printBanner();
        $this->printDetails($this->outstandingMinor);
    }

    private function printDetails(int $amountMinor): void
    {
        printf("name: %s\namount: %d\n", $this->customerName, $amountMinor);
    }

    private function printBanner(): void
    {
        echo "Outstanding statement\n";
    }
}
```

Không extract nếu method mới chỉ đổi tên một biểu thức hiển nhiên hoặc làm caller phải lần qua nhiều lớp để hiểu flow. Tên method nên biểu đạt ý nghĩa nghiệp vụ, không mô tả cú pháp như `processPart2()`.

**🎯 Insight**

* Mỗi method chỉ nên làm **1 việc**
* Tên method giúp code **tự mô tả (self-documenting)**

## Giảm biến tạm và parameter trước khi Extract

**🚨 Problem**

Biến local hoặc parameter làm bạn **khó tách method**

### Cách 1: Replace Temp with Query

**❌ Trước**

```php
$basePrice = $this->quantity * $this->itemPriceMinor;

if ($basePrice > 1000) {
  return $basePrice * 0.95;
}
```

**✅ Sau**

```php
if ($this->basePrice() > 1000) {
    return $this->basePrice() * 0.95;
}

return $this->basePrice();
```

```php
private function basePrice(): int
{
    return $this->quantity * $this->itemPriceMinor;
}
```

👉 Query method chỉ nên dùng khi phép tính thuần, xác định và đủ rẻ. Nếu tính toán tốn kém hoặc phụ thuộc thời gian/trạng thái, giữ snapshot hoặc truyền kết quả để tránh tính lại và đổi behavior.

### Cách 2: Introduce Parameter Object

**🚨 Problem**

Method có nhiều parameter lặp lại

```php
function createOrder($name, $price, $quantity, $address) {}
```

**✅ Solution**

```php
final readonly class CreateOrderData
{
    public function __construct(
        public string $name,
        public int $unitPriceMinor,
        public int $quantity,
        public ShippingAddress $address,
    ) {}
}
```

👉 Gom các giá trị luôn đi cùng nhau và có semantics chung; đừng tạo Parameter Object chỉ để che một API nhiều tham số không liên quan.

### Cách 3: Preserve Whole Object

**❌ Trước**

```php
$low = $range->getLow();
$high = $range->getHigh();

$plan->withinRange($low, $high);
```

**✅ Sau**

```php
$plan->withinRange($range);
```

👉 Tránh “bóc tách object” → giữ nguyên object để truyền

## Replace Method with Method Object

**🚨 Problem**

Method dài có các biến local phụ thuộc nhau; tách từng đoạn sẽ phải truyền nhiều biến qua lại hoặc làm lộ state trung gian:

```php
final class Order
{
    public function __construct(
        private int $quantity,
        private int $unitPriceMinor,
    ) {}

    public function priceMinor(): int
    {
        $subtotal = $this->quantity * $this->unitPriceMinor;
        $discountMinor = $subtotal >= 100_000
            ? intdiv($subtotal * 5, 100)
            : 0;
        $taxableMinor = $subtotal - $discountMinor;

        return $taxableMinor + intdiv($taxableMinor * 10, 100);
    }
}
```

**✅ Solution**

Chuyển method thành **một class riêng**

```php
final class PriceCalculation
{
    private int $subtotalMinor;
    private int $discountMinor;
    private int $taxableMinor;

    public function __construct(
        private int $quantity,
        private int $unitPriceMinor,
        private int $discountThresholdMinor,
        private int $taxRateBasisPoints,
    ) {}

    public function calculate(): int
    {
        $this->subtotalMinor = $this->quantity * $this->unitPriceMinor;
        $this->discountMinor = $this->subtotalMinor >= $this->discountThresholdMinor
            ? intdiv($this->subtotalMinor * 5, 100)
            : 0;
        $this->taxableMinor = $this->subtotalMinor - $this->discountMinor;

        return $this->taxableMinor + $this->taxMinor();
    }

    private function taxMinor(): int
    {
        return intdiv($this->taxableMinor * $this->taxRateBasisPoints, 10_000);
    }
}

final class Order
{
    public function __construct(
        private int $quantity,
        private int $unitPriceMinor,
    ) {}

    public function priceMinor(): int
    {
        return (new PriceCalculation(
            $this->quantity,
            $this->unitPriceMinor,
            discountThresholdMinor: 100_000,
            taxRateBasisPoints: 1_000,
        ))->calculate();
    }
}
```

Ví dụ giả định quantity/amount không âm, dùng integer minor units và `intdiv` làm tròn xuống với dữ liệu dương. Hệ thống tiền thật cần policy rounding/currency và giới hạn overflow đã được xác định; đây là minh họa phép chuyển local state thành state của calculation object, không phải công thức thuế dùng chung.

**🎯 Insight**

* Các local biến phụ thuộc nhau trở thành state của calculation object để tách từng bước thành method có tên.
* State mới có lifecycle/ownership rõ; object thường chỉ sống trong một phép tính.
* Đây là kỹ thuật cục bộ, không tự yêu cầu thêm Service/Clean Architecture layer.

## Xử lý Conditionals và Loops

**🚨 Problem**

* if/else phức tạp
* loop dài và khó đọc

### Cách 1: Decompose Conditional

**❌ Trước**

```php
if ($date < $summerStart || $date > $summerEnd) {
    $charge = $quantity * $winterRate + $winterServiceCharge;
} else {
    $charge = $quantity * $summerRate;
}
```

**✅ Sau**

```php
if ($this->isSummer($date)) {
    $charge = $this->summerCharge($quantity);
} else {
    $charge = $this->winterCharge($quantity);
}
```

👉 Tách condition và từng nhánh xử lý

### Cách 2: Extract Method với Loop

**❌ Trước**

```php
final class UserFormatter
{
    /** @param iterable<User> $users
     *  @return list<string>
     */
    public function formatAll(iterable $users): array
    {
        $formattedUsers = [];
        foreach ($users as $user) {
            $formattedUsers[] = $this->formatUser($user);
        }

        return $formattedUsers;
    }

    private function formatUser(User $user): string
    {
        return $user->name() . ' ' . $user->age();
    }
}
```

`foreach` chấp nhận iterable/generator, còn kết quả vẫn materialize thành array như contract ví dụ. Nếu caller cần streaming output, đổi contract sang `iterable`/generator riêng và kiểm tra thời điểm exception/resource cleanup; không âm thầm thay eager result bằng lazy evaluation trong một refactor cấu trúc.

## Payoff (Lợi ích)

* Flow có thể rõ hơn; code không nhất thiết ngắn hơn
* Dễ **test từng phần**
* Giảm duplicate code
* Dễ mở rộng và maintain

Đừng đặt mục tiêu “mọi method đều ngắn”; mục tiêu là contract và flow có thể theo dõi.

## Performance có bị ảnh hưởng không?

👉 Không có kết luận hiệu năng chung cho mọi runtime/workload.

* Method extraction có thể thêm call/indirection, thường không phải bottleneck nhưng cần đo nếu hot path.
* Với refactor algorithm/query, đo throughput, peak memory, query count và latency trên input đại diện.

## Tổng kết tư duy

Khi thấy một method dài, hãy tự hỏi:

* Có đoạn nào có thể **đặt tên được không?** → Extract Method
* Có biến tạm nào dư thừa không? → Replace Temp
* Parameter có quá nhiều không? → Object hóa
* Logic có quá phức tạp không? → Tách class

👉 Refactor không phải để “đẹp”, mà để:

> **Giảm chi phí thay đổi trong tương lai**

## Kỹ thuật chọn theo kiểu vướng mắc

| Vướng mắc | Kỹ thuật | Cần kiểm tra |
|---|---|---|
| Một đoạn có tên nghiệp vụ riêng | Extract Method | input/output, biến bị mutate, exception/order |
| Biểu thức thuần được tính lại | Replace Temp with Query | purity, chi phí lặp, snapshot semantics |
| Nhiều tham số luôn đi cùng | Parameter Object | invariant, optional fields, serialization/versioning |
| Local state phụ thuộc lẫn nhau quá dày | Method Object hoặc Extract Class | ownership, API surface, không expose toàn aggregate |
| Condition che policy | Decompose Conditional/policy | boundary, default/fail-closed behavior |

Replace Temp with Query chỉ an toàn khi query thuần và deterministic. Nếu method đọc DB/time hoặc đắt, gọi lại hai lần có thể đổi behavior hoặc latency; giữ local variable hoặc đưa snapshot vào parameter. Parameter Object không phải cách né constructor dài: chỉ gom fields thuộc cùng contract, validate state và đặt type/version phù hợp.

Method Object hữu ích khi một thuật toán có nhiều local variables tương tác và một lifecycle riêng. Truyền toàn bộ `Order` vào calculator có thể tạo feature envy/coupling; cân nhắc immutable input object chỉ chứa dữ liệu cần thiết. Không chuyển local variables thành public fields mặc định.

## Decompose Conditional không phải đổi mọi if thành polymorphism

Đặt tên cho predicate/nhánh khi điều đó làm rule rõ. Strategy/state object phù hợp khi có nhiều biến thể ổn định hoặc behavior thay đổi runtime; `match` đơn giản trên enum thường dễ review hơn một hierarchy mới. Mọi default branch phải giữ policy an toàn: unknown payment/permission state không được âm thầm cho phép.

Với loop, extract computation thuần như formatting/mapping; giữ orchestration và resource lifecycle ở nơi caller quản lý. Tránh đổi streaming loop thành `array_map()` nếu dataset lớn hoặc consumer cần xử lý lazy.

## Không refactor vì performance claim chung

Tách method thường không phải bottleneck chính, nhưng không có bảo đảm overhead luôn bằng không. Trước tối ưu, profile trên PHP/runtime/workload thật; đừng đánh đổi readability để tối ưu call không đo được. Khi refactor algorithm/query, so sánh output, memory peak, query count và latency trên input đại diện.
