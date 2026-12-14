---
title: "Refactor Primitive Obsession – Value Object, Type và Data Boundary"
excerpt: "Thay string/int/array mơ hồ bằng domain type khi có invariant thực; triển khai Value Object trong PHP/Laravel, mapping persistence/API và rollout tương thích."
category: Refactoring
date: 2026-12-14
order: 9
image: /prezet/img/ogimages/series-refactoring-refactor-primitive-obsession.webp
---

Primitive Obsession xuất hiện khi primitive type mang ý nghĩa domain nhưng code không thể phân biệt semantics của nó. `int` có thể là user ID, số tiền theo minor units hoặc số lần retry; `string` có thể là email, currency, trạng thái hay access token. Compiler không ngăn truyền nhầm, validation bị lặp và quy tắc normalization/formatting trôi ra nhiều call site.

Không phải mọi primitive đều cần class. Tạo domain type khi nó có invariant, behavior, lifecycle hoặc nhầm lẫn thực tế đáng ngăn; nếu chỉ là DTO field tạm với một consumer, wrapper có thể thêm boilerplate không có lợi.

## 1. Nhận diện dấu hiệu có giá trị

- Cùng một nhóm primitive luôn đi cùng nhau (`amount`, `currency`, `scale`).
- Nhiều hàm lặp validate/normalize cùng giá trị.
- Tham số cùng kiểu thường bị đảo vị trí.
- Magic string/number tạo invalid state hoặc nhánh lặp.
- Quy tắc equality, parsing, arithmetic hoặc serialization có semantics riêng.

Một tên property không đủ để biện minh cho Value Object; cần rule được bảo vệ hoặc contract rõ hơn.

## 2. Bắt đầu bằng Value Object bất biến

```php
final readonly class EmailAddress
{
    private function __construct(public string $value) {}

    public static function fromString(string $input): self
    {
        $normalized = trim($input);
        if (filter_var($normalized, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Invalid email address.');
        }

        return new self($normalized);
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
```

Đây là ví dụ policy đơn giản, không phải bộ xác thực email đầy đủ theo mọi mail system. Không lowercase local-part tùy tiện nếu domain semantics chưa xác nhận. Equality/normalization phải theo contract nghiệp vụ.

Money cần amount representation, currency, scale và rounding policy; không dùng float:

```php
final readonly class Money
{
    public function __construct(
        public int $minorUnits,
        public string $currency,
    ) {
        if (!preg_match('/^[A-Z]{3}$/', $currency)) {
            throw new InvalidArgumentException('Invalid currency code.');
        }
    }

    public function add(self $other): self
    {
        if ($this->currency !== $other->currency) {
            throw new DomainException('Currency mismatch.');
        }

        return new self($this->minorUnits + $other->minorUnits, $this->currency);
    }
}
```

Currency scale không phải lúc nào cũng hai chữ số; production nên dựa vào currency metadata/domain policy. Cộng integer có thể overflow; cần giới hạn hoặc decimal arithmetic phù hợp.

## 3. Refactor call sites có kiểm soát

1. Thống kê mọi nơi tạo, so sánh, parse, serialize và query primitive hiện tại.
2. Xác định invalid state nào phải bị loại và behavior nào đang được dựa vào.
3. Tạo named factory/parser; tránh public constructor nếu nó cho phép bypass invariant.
4. Chuyển một use case/caller và cập nhật tests.
5. Thêm mapping rõ ở HTTP/DB/message boundary; không ép serializer tự đoán.
6. Tìm toàn bộ caller còn dùng primitive và di chuyển dần.

Với status, PHP backed enum phù hợp khi tập giá trị cố định trong code. Nếu trạng thái cấu hình được bởi tenant hoặc database, enum có thể không phù hợp; dùng value type/registry có validation.

## 4. Laravel: boundary mapping thay vì rò type framework

- HTTP: validate raw input, sau đó map sang command/DTO/Value Object; trả lỗi theo transport contract.
- Eloquent: cast tùy chỉnh có thể map column sang Value Object, nhưng cần xử lý `null`, dirty tracking, serialization và query predicates.
- Queue/event: serialize scalar schema có version; reconstruct qua named factory khi consumer nhận message. Không serialize object PHP tùy ý làm contract bền vững giữa deploy versions.
- Database: thay string/int representation có thể cần expand-contract migration, backfill, dual-read/write có giới hạn và compatibility với worker cũ.

Giữ database constraint phù hợp. Value Object kiểm tra trong PHP không ngăn raw SQL, concurrent writes hoặc dữ liệu cũ; DB check/unique constraint có thể vẫn cần.

## 5. Tránh tạo type cho mọi primitive

Một `UserId` hữu ích nếu ngăn nhầm identifier, có parser và contract serialization. Một class `StringWrapper` không thêm semantics thì chỉ tăng indirection. Một `EmailAddress` không cần giữ mọi lỗi validation nếu caller chỉ cần boolean; chọn API theo use case.

Value Object immutable cũng có chi phí allocate/map, memory và ORM integration. Benchmark nếu object count lớn là rủi ro; không giả định `readonly` tự tối ưu memory. Public readonly nested object vẫn mutable nếu graph bên trong mutable.

## 6. Kiểm thử

Test valid/invalid construction, canonicalization, equality, arithmetic boundaries/overflow, serialization round-trip, DB cast round-trip và compatibility với dữ liệu cũ. Property-based tests hữu ích cho parser/arithmetic. Test consumer để bảo đảm error mapping, authorization và query semantics không đổi khi type mới được đưa vào.

## Kết luận

Value Object làm rõ semantics và tập trung invariant; nó không phải mục tiêu tự thân. Chuyển primitive khi nhầm lẫn hoặc policy lặp gây chi phí thực. Thực hiện ở từng boundary, giữ schema/message compatibility và tiếp tục bảo vệ dữ liệu ở database/runtime nơi cần thiết.
