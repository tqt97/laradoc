---
title: "Interpreter Pattern – Mô hình hóa và đánh giá ngôn ngữ nhỏ"
excerpt: "Hiểu GoF Interpreter qua grammar, abstract syntax tree, context và trade-off giữa DSL tự xây với parser chuyên dụng; tránh dùng eval cho rule do người dùng nhập."
category: Design pattern
date: 2026-12-14
order: 38
image: /prezet/img/ogimages/series-design-pattern-interpreter-pattern.webp
---

> Interpreter là một trong 23 GoF patterns, thuộc nhóm Behavioral. Pattern này biểu diễn grammar nhỏ bằng cấu trúc object và cung cấp phép diễn giải cho cấu trúc đó.

## 1. Vấn đề: rule cần cấu trúc, nhưng không cần cả một ngôn ngữ lập trình

Ứng dụng có thể cần biểu thức như `country = 'VN' AND total >= 500000`, filter trong báo cáo, rule định tuyến hoặc biểu thức quyền. Nếu rải `if/else` theo từng chuỗi, cú pháp và semantics bị trộn vào business code. Nếu dùng `eval()`, chuỗi dữ liệu trở thành PHP code thực thi trong process với quyền truy cập rộng.

Interpreter phù hợp khi grammar nhỏ, đóng và có semantics rõ. Nó không tự parse text: pattern mô tả representation và evaluation; lexer/parser thường là phần khác chuyển input thành AST.

## 2. Cấu phần và grammar

Một grammar số học có thể là:

```text
Expression := Number | Add(Expression, Expression) | Multiply(Expression, Expression)
```

`Number` là terminal expression; `Add` và `Multiply` là nonterminal expressions kết hợp expression con. Context cung cấp biến/giá trị ngoài cây. Nếu operator precedence cần đúng, parser phải encode precedence vào AST; interpreter chỉ đánh giá cấu trúc đã parse.

```php
interface Expression
{
    public function evaluate(Context $context): int|float;
}

final class Context
{
    /** @param array<string, int|float> $variables */
    public function __construct(private array $variables) {}

    public function get(string $name): int|float
    {
        if (!array_key_exists($name, $this->variables)) {
            throw new DomainException("Unknown variable: {$name}");
        }

        return $this->variables[$name];
    }
}

final class NumberExpression implements Expression
{
    public function __construct(private int|float $value) {}

    public function evaluate(Context $context): int|float
    {
        return $this->value;
    }
}

final class VariableExpression implements Expression
{
    public function __construct(private string $name) {}

    public function evaluate(Context $context): int|float
    {
        return $context->get($this->name);
    }
}

final class AddExpression implements Expression
{
    public function __construct(
        private Expression $left,
        private Expression $right,
    ) {}

    public function evaluate(Context $context): int|float
    {
        return $this->left->evaluate($context) + $this->right->evaluate($context);
    }
}

final class MultiplyExpression implements Expression
{
    public function __construct(
        private Expression $left,
        private Expression $right,
    ) {}

    public function evaluate(Context $context): int|float
    {
        return $this->left->evaluate($context) * $this->right->evaluate($context);
    }
}

$expression = new MultiplyExpression(
    new AddExpression(new VariableExpression('subtotal'), new NumberExpression(10)),
    new NumberExpression(2),
);
$result = $expression->evaluate(new Context(['subtotal' => 90])); // 200
```

Expression tree immutable giúp evaluation deterministic nếu Context cũng được kiểm soát. Với monetary rules, thay `int|float` bằng Money/Decimal type; float không thích hợp cho tiền.

## 3. Parse, evaluate và security boundary

Không nối input thành PHP source và gọi `eval()`. Tokenize ký hiệu được phép, parse theo grammar allowlist, giới hạn độ dài input, số token, độ sâu AST và thời gian evaluation. Cấm function call/property access tùy ý trừ khi language chủ động cung cấp capability giới hạn. “Chỉ chạy trong sandbox” không phải giải pháp an toàn cho PHP `eval`.

Tách ba bước:

1. **Lexing:** chuyển chuỗi thành token hữu hạn, báo lỗi vị trí rõ ràng.
2. **Parsing:** kiểm tra grammar và precedence, tạo AST có type.
3. **Evaluation:** chạy AST trên context có whitelist biến/hàm và resource budget.

Có thể cache AST theo canonical source/version, nhưng không cache kết quả nếu context thay đổi hoặc rule phụ thuộc user/tenant. Khi lưu rule trong DB, version grammar và quy trình migrate/invalid rule cần được xác định.

## 4. Độ phức tạp tăng theo grammar

Interpreter rất sáng sủa với vài node; mỗi syntax feature mới có thể cần lexer rule, parser branch, AST node, evaluator, validator, serializer và tests. Grammar có recursion, precedence, error recovery, source locations hoặc tooling phức tạp nhanh chóng. Khi grammar không còn nhỏ, dùng parser library/compiler architecture thay vì tiếp tục thêm class theo từng ký hiệu.

Nếu DSL chỉ có vài điều kiện cấu hình được chọn từ UI, JSON AST có schema chặt có thể an toàn và dễ version hơn text DSL. Nếu người dùng cần tìm kiếm, query builder/Specification có thể đúng abstraction hơn. Pattern không biện minh cho việc tạo một language mới nếu product không cần nó.

## 5. Kiểm thử và khả năng quan sát

Test từng expression, precedence, nested tree, biến thiếu, type mismatch, chia cho zero nếu có operator tương ứng, AST quá sâu và input sai cú pháp. Property-based tests có thể so sánh evaluator với oracle độc lập trên biểu thức sinh ngẫu nhiên. Lỗi cần chỉ vị trí/token nhưng không echo dữ liệu nhạy cảm của rule vào log công khai.

Nếu rule ảnh hưởng quyền truy cập hoặc giá/chiết khấu, test policy deny-by-default, tenant isolation, giới hạn CPU và version migration. Evaluation phải thuần hoặc side effect được giới hạn rõ; interpreter chạy nhiều lần không được tự ý gửi email hay sửa database.

## 6. Khi nào dùng

- Grammar nhỏ, hữu hạn, có thể kiểm soát bởi ứng dụng.
- Có nhiều biểu thức cần cùng semantics và muốn AST rõ để validate/serialize.
- Cần tách cú pháp khỏi evaluation để thêm visitor như pretty-printer, validator hoặc compiler sang query.

Tránh khi một `match` hoặc Specification composition đủ rõ, hoặc khi DSL đã thành ngôn ngữ tổng quát cần parser/tooling chuyên dụng.

## Kết luận

Interpreter biến grammar nhỏ thành cấu trúc có thể validate và evaluate theo quy tắc xác định. Phần chuyên môn không nằm ở số lượng expression class, mà ở giới hạn grammar, semantics, complexity budget, versioning và security boundary. Không thực thi source do người dùng cung cấp như PHP code.
