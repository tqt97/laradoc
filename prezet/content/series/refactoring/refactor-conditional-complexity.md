---
title: "Refactor Conditional Complexity – Làm rõ policy trước khi thêm abstraction"
excerpt: "Đọc decision tree, tách predicate và nhánh có ý nghĩa, dùng Strategy khi variation thực sự ổn định; giữ precedence, default và fail-closed semantics."
category: Refactoring
date: 2026-12-14
order: 10
image: /prezet/img/ogimages/series-refactoring-refactor-conditional-complexity.webp
---

Conditional complexity không được đo chỉ bằng số `if`. Rủi ro đến từ số quyết định độc lập, nhánh lồng nhau, state bị sửa ở nhiều nhánh và các điều kiện có thứ tự ưu tiên ngầm. Một đoạn `match` ngắn vẫn có thể chứa policy sai; một chuỗi `if` dài có thể phản ánh workflow rõ ràng.

Mục tiêu refactor là làm lộ policy, boundary và default behavior, không phải thay mọi conditional bằng polymorphism.

## 1. Ghi lại decision table trước khi đổi code

Với mỗi nhánh, liệt kê input, điều kiện, kết quả, side effect và trường hợp overlap. Thứ tự `if/elseif` là behavior nếu hai predicate cùng đúng. Đặc biệt ghi rõ unknown/null state, quyền truy cập, timeout và retry.

```php
function shippingFee(Order $order): int
{
    if ($order->isInternational() && $order->isExpress()) {
        return 2500;
    }

    if ($order->isInternational()) {
        return 1500;
    }

    if ($order->isExpress()) {
        return 800;
    }

    return 0;
}
```

Hai predicate có thể cùng đúng, vì vậy đưa nhánh `international && express` xuống dưới sẽ đổi phí. Lập test cho overlap, boundary và default trước khi sắp xếp lại.

## 2. Decompose Conditional khi tên làm rõ policy

```php
if ($this->isEligibleForExpress($order)) {
    return $this->expressFee($order);
}

return $this->standardFee($order);
```

Predicate nên thể hiện domain rule và trả kết quả ổn định với input đã cho. Tránh method tên `isValid()` nếu không chỉ rõ hợp lệ theo policy nào. Không extract điều kiện thành nhiều helper một dòng nếu người đọc phải nhảy qua file để khôi phục decision tree.

Guard clause hữu ích khi loại bỏ case lỗi sớm giúp phần còn lại có invariant đơn giản:

```php
if (!$user->canPlaceOrder()) {
    throw new AuthorizationException();
}

return $this->placeOrder($user, $command);
```

Thứ tự authorization, validation và side effect là contract bảo mật. Đừng chuyển một check xuống sau khi đã đọc dữ liệu nhạy cảm hoặc ghi DB. Với permission, trạng thái không biết phải từ chối theo policy (fail closed), không mặc định cho phép.

## 3. Chọn `match`, Strategy hay state machine theo variation

- `match`/`switch` phù hợp khi tập giá trị nhỏ, ổn định và policy dễ thấy tại một nơi.
- Strategy phù hợp khi algorithms có collaborator, lifecycle, cấu hình hoặc thay đổi độc lập.
- State machine phù hợp khi transition phụ thuộc current state + event và transition không hợp lệ phải bị chặn rõ.

Không tạo class cho từng nhánh chỉ để bỏ `switch`. Chi phí indirection, wiring và contract tests phải thấp hơn lợi ích cô lập variation.

```php
enum ShippingSpeed: string
{
    case Standard = 'standard';
    case Express = 'express';
}

function feeFor(Order $order, ShippingSpeed $speed): int
{
    return match ([$order->isInternational(), $speed]) {
        [true, ShippingSpeed::Express] => 2500,
        [true, ShippingSpeed::Standard] => 1500,
        [false, ShippingSpeed::Express] => 800,
        [false, ShippingSpeed::Standard] => 0,
    };
}
```

Ví dụ dùng enum có tập giá trị đóng; nếu giá trị đến từ DB/cấu hình ngoài, parser phải xử lý unknown value tường minh thay vì để `match` gây lỗi không kiểm soát hoặc fallback tùy tiện.

## 4. Boolean condition cần được xem như policy

Điều kiện dạng `!$a || $b && (!$c || $d)` dễ bị đổi precedence. Dùng parentheses và tên predicate có nghĩa, rồi test từng tổ hợp quan trọng. Với nhiều boolean flag, hãy xem chúng có thực ra là trạng thái mutually-exclusive hay policy object không; đừng chỉ gom thành config array khiến mọi tổ hợp đều hợp lệ.

Truth table có ích cho quyền, giá, eligibility và feature rollout. Không nhất thiết test mọi tổ hợp nếu số input lớn; phân vùng theo boundary, pairwise interaction và các tổ hợp có hậu quả cao. Ghi rõ giá trị null/unknown.

## 5. Rollout và compatibility

Nếu đổi policy, đó là behavior change; tách khỏi structural refactor để review và release có thể quy nguyên nhân. Khi cần đối chiếu old/new calculation, chạy shadow comparison chỉ trên dữ liệu đã được phép, không nhân đôi side effect. Đặt tolerance/metric và thời gian kết thúc shadow path.

Với PHP/Laravel, rà soát enum cast của Eloquent, dữ liệu legacy/null, request validation, queue payload và worker cũ trước khi đóng tập giá trị. Conditional trong authorization, billing, inventory hoặc webhook retry cần integration/contract coverage tương ứng, không chỉ test helper.

## Checklist

1. Tất cả nhánh, overlap, thứ tự và default đã được ghi nhận chưa?
2. `null`, unknown value và lỗi provider có outcome rõ không?
3. Tên predicate phản ánh domain rule hay chỉ cú pháp?
4. Việc đổi là structural hay thay product behavior?
5. Strategy/state machine có caller và lifecycle thực sự không?
6. Security/transaction/side effect vẫn xảy ra đúng thứ tự chứ?

Refactor conditional tốt làm policy dễ kiểm chứng và khó hiểu sai. Số class giảm/tăng không phải oracle; decision semantics và failure behavior mới là contract cần giữ.
