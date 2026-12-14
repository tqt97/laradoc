---
title: "Liskov Substitution Principle – Hợp đồng kế thừa có thể thay thế"
excerpt: "Hiểu LSP qua behavioral subtyping, precondition, postcondition, invariant và variance trong PHP; nhận diện inheritance sai và chọn composition khi hợp đồng không tương thích."
category: PHP Best Practices
date: 2025-09-30
order: 19
image: /prezet/img/ogimages/series-php-best-practices-solid-lsp.webp
---

Liskov Substitution Principle (LSP) thường được rút gọn thành “subclass dùng thay superclass mà chương trình vẫn chạy”. Cách hiểu đó quá yếu: code có thể chạy nhưng kết quả sai nghiệp vụ. LSP yêu cầu subtype bảo toàn hợp đồng hành vi mà caller được quyền kỳ vọng từ base type.

Nếu `S` là subtype của `T`, mọi chương trình dùng `T` theo hợp đồng đã công bố phải tiếp tục đúng khi nhận `S`. Hợp đồng gồm nhiều hơn chữ ký method: precondition, postcondition, invariant, side effect, exception, ordering, mutability và semantics quan sát được.

## Ví dụ: hình chữ nhật và hình vuông

Một `Rectangle` mutable cho phép caller đổi width và height độc lập. `Square extends Rectangle` thường override setter để giữ hai cạnh bằng nhau:

```php
class Rectangle
{
    public function __construct(
        protected float $width,
        protected float $height,
    ) {}

    public function setWidth(float $width): void
    {
        $this->width = $width;
    }

    public function setHeight(float $height): void
    {
        $this->height = $height;
    }

    public function area(): float
    {
        return $this->width * $this->height;
    }
}

final class Square extends Rectangle
{
    public function setWidth(float $width): void
    {
        $this->width = $width;
        $this->height = $width;
    }

    public function setHeight(float $height): void
    {
        $this->width = $height;
        $this->height = $height;
    }
}

function resize(Rectangle $shape): float
{
    $shape->setWidth(5);
    $shape->setHeight(4);

    return $shape->area(); // Caller kỳ vọng 20 từ hợp đồng Rectangle
}
```

Với `Square`, kết quả là 16. Tên quan hệ toán học “square is a rectangle” không đủ để chứng minh quan hệ subtype cho một API mutable. Thiết kế có thể dùng immutable value object, interface mô tả phép tính chung, hoặc composition; lựa chọn phụ thuộc use-case chứ không phải quy tắc cấm mọi inheritance.

## Hợp đồng và variance

Các quy tắc kinh điển của behavioral subtyping:

- **Không tăng precondition:** subtype không được đòi input chặt hơn caller đã cam kết.
- **Không giảm postcondition:** subtype phải đảm bảo kết quả ít nhất mạnh như hợp đồng base.
- **Giữ invariant:** trạng thái quan sát được vẫn hợp lệ trước/sau lời gọi.
- **Không thay đổi bất ngờ side effect, exception hay lifecycle** nếu caller dựa vào chúng.

Trong type system, tham số override có thể rộng hơn (contravariance) và return type có thể cụ thể hơn (covariance), trong giới hạn PHP hỗ trợ. Nhưng variance chữ ký chỉ là một phần: chữ ký tương thích không chứng minh semantics tương thích.

Ví dụ hợp đồng `Storage::get(string $key): ?string` cho phép `null` khi không tồn tại. Implementation trả `false` qua một layer coercion, ném exception mới cho trường hợp thường gặp, hoặc trả stale value có thể vẫn lọt type check nhưng phá kỳ vọng của caller.

## Exceptions và lỗi nghiệp vụ là một phần hợp đồng

Nếu base method có thể ném `NotFound`, subtype không nên âm thầm đổi thành trả chuỗi rỗng nếu caller phân biệt hai trường hợp. Ngược lại, subtype cũng không nên thêm exception tùy ý trong trường hợp mà base contract hứa hoạt động bình thường. PHP không khai báo checked exceptions trong chữ ký, nên tài liệu, interface tests và static analysis trở nên quan trọng.

Tương tự, implementation ghi dữ liệu ngay trong `read()`, đóng connection sau mỗi lần gọi dù hợp đồng cho phép reuse, hoặc thay thứ tự kết quả có thể vi phạm behavioral contract dù PHPStan/Psalm không báo lỗi.

## Thiết kế contract trong PHP

Mô tả semantics trong interface và value object; dùng type declarations để loại bỏ một phần trạng thái không hợp lệ. Tách capability thành interface nhỏ khi client chỉ cần một phần hành vi, nhưng giữ một interface thống nhất nếu các method cần phối hợp để bảo toàn invariant.

```php
interface PaymentAuthorizer
{
    /**
     * Authorize an amount in the order currency.
     * Throws AuthorizationDeclined for a validly processed decline.
     */
    public function authorize(Money $amount, OrderId $orderId): Authorization;
}
```

Hợp đồng nên nói rõ idempotency, timeout, retry safety, currency, duplicate request và việc `Authorization` có phải đã capture tiền hay chỉ hold. Nếu semantics không thể diễn đạt trong type signature, cần documentation và tests có tính hợp đồng.

## Kiểm chứng bằng contract test

Tạo cùng một bộ test cho mọi implementation của abstraction: input hợp lệ/biên, kết quả, invariant, lỗi dự kiến, idempotency và side effect. Test concrete class riêng vẫn cần, nhưng contract suite giúp phát hiện adapter mới phá giả định chung.

```php
abstract class PaymentAuthorizerContractTest extends TestCase
{
    abstract protected function authorizer(): PaymentAuthorizer;

    public function test_decline_is_reported_with_domain_exception(): void
    {
        $this->expectException(AuthorizationDeclined::class);
        $this->authorizer()->authorize(Money::fromMinor(1000, 'USD'), OrderId::new());
    }
}
```

Test này chỉ có giá trị khi mỗi adapter chạy cùng suite và setup thể hiện behavior thực. Đừng mock chính abstraction trong contract test; dùng fake có semantics đúng hoặc integration test với sandbox của provider khi cần xác minh giao thức.

## Khi nào inheritance phù hợp?

Inheritance hữu ích khi subtype thực sự có thể thỏa hợp đồng base ổn định, chia sẻ semantics chứ không chỉ chia sẻ vài dòng code. Nếu subclass phải override method để vô hiệu hóa behavior, ném `UnsupportedOperationException`, hoặc thay đổi ý nghĩa method, đó là tín hiệu cần xem lại abstraction. Composition/delegation thường dễ giữ boundary hơn khi các implementation khác nhau về lifecycle hoặc capability.

Không phải mọi khác biệt đều là vi phạm LSP. Subtype có thể tối ưu nội bộ, dùng cache hoặc chọn thuật toán khác nếu output, lỗi và side effect quan sát được vẫn đúng hợp đồng.

## Checklist review

1. Caller nào đang dựa vào type base và điều gì được hứa với caller đó?
2. Subtype có yêu cầu thêm điều kiện đầu vào hoặc cấu hình ẩn không?
3. Kết quả, thứ tự, nullability, exception và side effect có thay đổi không?
4. Invariant có còn đúng sau chuỗi method hợp lệ của base không?
5. Mọi implementation có chạy chung contract tests không?
6. Nếu abstraction cần `instanceof` để phân nhánh theo subtype, có phải contract đang thiếu capability riêng?

## Kết luận

LSP không phải lời khuyên “hãy dùng inheritance nhiều hơn” hay “đừng override”. Đây là tiêu chuẩn để đánh giá lời hứa của abstraction: caller dùng interface/base type mà không phải biết loại concrete. Khi không thể bảo toàn lời hứa, thu hẹp abstraction, tách capability hoặc dùng composition; sau đó khóa semantics bằng contract tests.
