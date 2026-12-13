---
title: "Validation trong Laravel: Form Request, Phân quyền và Invariants"
excerpt: "Thiết kế ranh giới request validation, authorization, validated payload và database constraints; xử lý nested input, race condition và lỗi API."
date: 2026-06-30
category: Laravel
image: /prezet/img/ogimages/series-laravel-basics-laravel-validation.webp
tags: [laravel, validation, security, form request]
order: 9
---

Validation là một trong những phần quan trọng nhất trong hệ thống.

Nếu làm sai:

* Dữ liệu bẩn
* Bug khó debug
* Lỗ hổng bảo mật

> Nhưng nhiều developer chỉ dừng ở mức cơ bản.

## Validation là gì?

> Là quá trình kiểm tra dữ liệu đầu vào trước khi xử lý.

Ví dụ:

```php
$request->validate([
    'email' => 'required|email',
]);
```

## Các cách validate trong Laravel

### Validate trực tiếp

```php
$request->validate([...]);
```

Nhanh nhưng khó reuse

### Form Request (best practice)

```bash
php artisan make:request StoreUserRequest
```

```php
public function rules()
{
    return [
        'email' => 'required|email'
    ];
}
```

Clean + reusable

Form Request được resolve trước controller; `authorize()` xác định actor có được gọi use case không, còn `rules()` kiểm tra shape/format input. Nếu trả false mặc định Laravel từ chối request; kiểm tra policy và scope tài nguyên thay vì chỉ xác thực role.

## Custom Validation Rule

### Rule Object

```bash
php artisan make:rule ValidPhone
```

```php
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class ValidPhone implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^0[0-9]{9}$/', $value)) {
            $fail('Số điện thoại không đúng định dạng.');
        }
    }
}
```

Laravel 13 dùng rule object với `ValidationRule::validate`; cú pháp cũ `Rule::passes()` có thể gặp trong bài viết phiên bản cũ.

### Closure

```php
'email' => function ($attr, $value, $fail) {
    if (!str_contains($value, '@company.com')) {
        $fail('Invalid email');
    }
}
```

## Conditional Validation

```php
'required_if:type,admin'
```

Validate theo điều kiện

## Validate Array & Nested Data

```php
'users.*.email' => ['required', 'email:rfc'],
```

Khai báo rõ các key được phép trong array để tránh key lạ lọt vào validated result:

```php
'profile' => ['required', 'array:display_name,timezone'],
'profile.display_name' => ['required', 'string', 'max:100'],
'profile.timezone' => ['required', 'timezone'],
'items' => ['required', 'array', 'max:100'],
'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
'items.*.quantity' => ['required', 'integer', 'min:1', 'max:20'],
```

Thêm `list` khi cần array tuần tự; đặt giới hạn phần tử để tránh payload phình quá lớn.

## Security trong Validation

### Không tin input

Luôn validate mọi input

### XSS

* Escape output
* Không tin HTML input

### Mass Assignment

```php
protected $fillable = ['name', 'email'];
```

Tránh ghi dữ liệu ngoài ý muốn

Validation không phải sanitization, output escaping, authentication hay authorization. `validated()` giới hạn dữ liệu được xác thực; vẫn map field rõ ràng sang command/model, không gọi `$model->fill($request->all())`. `exclude_*` loại field khỏi validated result nhưng không từ chối field; rule `prohibited_*` dùng khi field bị cấm trong ngữ cảnh đó.

Rule `unique`/`exists` kiểm tra tại thời điểm validate, nhưng điều kiện có thể đổi trước lúc ghi (race condition). Constraint unique/foreign key và transaction ở database vẫn cần thiết. Chỉ bỏ qua ID hiện tại sau khi resource đã được authorize; không lấy ID tùy ý từ body làm ngoại lệ.

## Rule hữu ích và xử lý failure

* `sometimes`: chỉ validate khi key có mặt; `nullable`: cho phép null. Hai rule này có semantics khác nhau.
* `bail`: dừng các rule tiếp theo cho một field sau lỗi đầu tiên; không dừng toàn bộ request.
* `prepareForValidation()`: normalize định dạng trước khi áp rules, nhưng không biến dữ liệu sai thành dữ liệu hợp lệ một cách âm thầm.
* Với PATCH, phân biệt field vắng mặt (giữ nguyên) với `null` (clear nếu domain cho phép).
* Kiểm tra custom rule có gọi external service/DB theo từng phần tử không; tránh N+1 validation query.

## Luồng cập nhật an toàn

`request → authenticate → authorize resource → normalize → validate → map validated fields → enforce domain invariants → persist under constraints → response`.

Test trường hợp thiếu field, null, key lạ, field không được phép, actor ngoài tenant, race với unique constraint và array quá lớn. Với API, chuẩn hóa status/error shape; với web form, kiểm tra redirect/errors/old input.

## Từ input đến command có kiểu

HTTP input là chuỗi/array do client kiểm soát; validated payload vẫn chưa tự trở thành domain object. Normalize rõ ràng (trim, parse date/timezone, canonicalize email) rồi map vào command/DTO với kiểu và field allowlist. Đừng dùng PHP truthiness để parse `'false'`; parse boolean/date theo rule/normalizer đúng. Với tiền, dùng integer minor units/decimal và currency thay float.

`exists`/`unique` rules giúp đưa lỗi thân thiện nhưng race vẫn xử lý ở DB. Rule có query cần giới hạn phần tử; validate array 10.000 phần tử có thể tạo hàng nghìn query. Với batch, validate cấu trúc trước, query ID theo scope tenant một lần rồi đối chiếu.

Field phụ thuộc trạng thái domain (ví dụ chỉ đổi lịch khi booking `pending`) không nên chỉ nằm trong custom validation query vì trạng thái có thể đổi trước lúc ghi. Kiểm tra lại dưới transaction/lock hoặc dùng conditional update.

## Tài liệu tham khảo

* [Validation – Laravel 13](https://laravel.com/docs/13.x/validation)
* [Authorization – Laravel 13](https://laravel.com/docs/13.x/authorization)

## Real Case Production

### Case: API

API cập nhật profile chỉ nhận `display_name` và `timezone`; `role`, `tenant_id`, `email_verified_at` bị từ chối/bỏ qua theo contract. Form Request authorize actor trên đúng profile, giới hạn nested key, trả lỗi 422 ổn định; DB unique constraint xử lý hai request đổi email cùng lúc.

### Case: Form

Form web redirect về trang edit với error bag và old input không nhạy cảm. Sau POST thành công dùng redirect canonical để refresh không gửi lại form. Browser validation chỉ cải thiện UX; server vẫn áp dụng mọi rule.

## Anti-pattern

* **Validate trong controller**: Code rối

* **Không validate**: Security risk

* **Coi validation là sanitization/encoding**: dữ liệu hợp lệ vẫn có thể chứa markup; escape ở output theo context.

## Performance Tips

* Validate sớm
* Tránh validate dư thừa

## Mindset

Junior:

> “Validate để tránh lỗi”

Senior:

> “Validate để bảo vệ hệ thống”

## Câu hỏi thường gặp (Interview)

<details open>
<summary>1. Validation trong Laravel là gì?</summary>

Kiểm tra shape/format để phản hồi sớm; invariant quan trọng vẫn cần enforce tại domain/DB ở thời điểm ghi.

</details>

<details open>
<summary>2. Form Request dùng để làm gì?</summary>

Đưa rules, normalization và authorization request-level vào class riêng; không biến Form Request thành nơi chứa toàn workflow nghiệp vụ.

</details>

<details open>
<summary>3. Khi nào dùng custom rule?</summary>

Khi logic có semantics domain, cần test độc lập hoặc được dùng nhiều nơi; rule nên tránh side effect và query N+1.

</details>

<details open>
<summary>4. Validation có liên quan gì đến security?</summary>

Giảm input sai nhưng không thay prepared query, output escaping, authorization, CSRF hay database constraints. Mỗi lớp bảo vệ xử lý threat riêng.

</details>

<details open>
<summary>5. Mass assignment là gì?</summary>

Là việc gán dữ liệu hàng loạt vào model, cần kiểm soát bằng fillable

</details>

## Kết luận

Validation không chỉ là kiểm tra dữ liệu.

> Nó là lớp bảo vệ đầu tiên của hệ thống.

Làm đúng giúp:

* Tránh bug
* Tăng security
* Dữ liệu sạch
