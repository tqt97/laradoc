---
title: "Strategy Pattern: Tách biến thể nghiệp vụ khỏi luồng use case"
excerpt: "Đưa chính sách thay đổi độc lập sau contract ổn định; chọn strategy qua allowlist, kiểm thử tương thích và biết lúc nào switch vẫn rõ hơn."
date: 2026-04-18
category: Design pattern
image: /prezet/img/ogimages/blogs-design-pattern-strategy-pattern.webp
tags: [design-patterns, php, laravel, refactoring]
---

Strategy biểu diễn một nhóm thuật toán/chính sách thay thế được qua cùng contract. Use case gọi contract ổn định; composition root hoặc registry chọn implementation. Mục tiêu là cô lập variation có thật, không phải biến mọi `if` thành class.

## Ví dụ chọn phương thức thanh toán

```php
enum PaymentMethod: string
{
    case Card = 'card';
    case Wallet = 'wallet';
}

final readonly class PaymentCommand
{
    public function __construct(
        public string $orderId,
        public int $amountMinor,
        public string $currency,
    ) {}
}

interface PaymentStrategy
{
    public function authorize(PaymentCommand $command): AuthorizationResult;
}

final class PaymentAuthorizer
{
    /** @param array<string, PaymentStrategy> $strategies */
    public function __construct(private array $strategies) {}

    public function authorize(PaymentMethod $method, PaymentCommand $command): AuthorizationResult
    {
        $strategy = $this->strategies[$method->value]
            ?? throw new DomainException('Unsupported payment method.');

        return $strategy->authorize($command);
    }
}
```

Map registry bằng trusted enum/config; không lấy class name tùy ý từ request rồi instantiate. Mỗi implementation phải giữ semantics chung: currency/amount units, outcome, timeout/unknown và side effect. Nếu provider có capability khác nhau, biểu diễn capability/result rõ thay vì làm contract chung giả vờ mọi provider giống nhau.

## Chọn Strategy thay vì `switch`

Giữ `match` nếu chỉ có vài nhánh ổn định và mỗi nhánh rất nhỏ. Strategy có ích khi các biến thể thay đổi độc lập, cần test contract riêng, có dependency riêng hoặc được compose/chọn tại runtime. Nếu việc thêm provider vẫn phải sửa một registry trung tâm thì OCP không có nghĩa là “không sửa file nào”; registry là composition boundary có thể thay đổi có chủ đích.

Strategy không phù hợp khi các bước là một chuỗi có thứ tự/short-circuit (Pipeline/Chain), khi hành vi phụ thuộc transition của object qua lifecycle (State), hoặc chỉ cần chọn một class constructor (Factory). Không biến mỗi giá trị config thành một class nếu không có behavior đáng tách.

## Laravel composition và failure semantics

Bind implementations ở provider/container hoặc truyền registry đã validate vào use case. Đừng resolve service từ container bên trong domain class nếu constructor injection có thể diễn đạt dependency. Khi strategy gọi cổng ngoài, timeout sau khi gửi request phải biểu diễn outcome chưa rõ; retry, idempotency và reconciliation thuộc contract nghiệp vụ chứ không chỉ là chi tiết adapter.

## Bộ kiểm thử

- Contract test chạy cùng ca cho mọi strategy: thành công, từ chối, timeout/unknown và đơn vị tiền.
- Selection test: mỗi enum map đúng implementation; key lạ bị từ chối trước side effect.
- Use case test: quyết định chung không phụ thuộc class cụ thể.
- Integration test riêng cho payload/auth/status mapping từng provider.

Nếu chỉ một strategy tồn tại, chưa có biến thể dự kiến và không có boundary test riêng, function/match thường đọc rõ hơn. Thêm abstraction khi nó giảm coupling hoặc giới hạn blast radius đã quan sát được.

## Refactor từ conditional mà không tạo abstraction sớm

Trước khi tách, lập bảng từng nhánh: điều kiện chọn, dữ liệu cần, side effect và invariant chung. Nếu nhánh chỉ đổi rate/constant, đưa giá trị thành cấu hình hoặc data table. Nếu mỗi nhánh có dependency, failure semantics hoặc lifecycle riêng, tách thành strategy sau khi có test khóa behavior hiện tại. Giữ selector ở một boundary có allowlist; không chuyển input trực tiếp thành tên class để resolve.

Đổi từng bước: thêm contract, bọc một nhánh cũ, so output/side effects với baseline, rồi chuyển nhánh kế tiếp. Bỏ conditional chỉ khi mọi variant cần thiết đã được map và default/unknown case có kết quả rõ. Strategy không làm business rule tự đúng; nó chỉ làm variation và ownership dễ quan sát hơn.
