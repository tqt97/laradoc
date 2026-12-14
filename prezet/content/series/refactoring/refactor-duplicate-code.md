---
title: "Refactor Duplicate Code – Tách logic lặp mà không tạo abstraction sai"
excerpt: "Phân biệt duplication ngẫu nhiên với lặp business knowledge; refactor bằng extract function, policy/service hoặc module boundary kèm test để tránh coupling sai."
category: Refactoring
date: 2026-12-14
order: 8
image: /prezet/img/ogimages/series-refactoring-refactor-duplicate-code.webp
---

Duplicate code không chỉ là hai đoạn text giống nhau. Rủi ro thực sự là một quyết định nghiệp vụ có nhiều bản authoritative và chúng drift theo thời gian. Ngược lại, hai đoạn cú pháp giống nhau có thể thuộc hai domain/owner khác nhau; gom chúng vào một helper khiến một thay đổi phải phối hợp nhiều team.

Trước khi xóa duplication, xác định hai câu hỏi: **cùng knowledge hay chỉ cùng hình dạng?** và **có cùng lý do để thay đổi không?**

## 1. Nhận diện loại duplication

- **Exact duplication:** cùng biểu thức/behavior, thường có thể so sánh trực tiếp.
- **Structural duplication:** control flow giống nhưng value/branch khác; cần xem variation là policy hay data.
- **Semantic duplication:** cùng rule nhưng code khác nhau (ví dụ hai chỗ tính thời hạn bằng cách khác).
- **Coincidental similarity:** cú pháp gần giống nhưng invariant/owner khác; không nên mặc định extract.

Ví dụ cùng `if ($age >= 18)` có thể là rule tuổi pháp lý ở một domain và pagination threshold ở domain khác. Ngược lại, password policy có thể bị lặp trong registration và password reset dưới những biểu thức khác nhau.

## 2. Bắt đầu từ behavior và test matrix

Ghi cases chung, edge cases và các khác biệt hiện tại. Nếu hai consumer có behavior khác nhau, phân biệt bug drift với variation có chủ ý trước khi hợp nhất. Characterization tests khóa behavior legacy; unit/contract tests cho policy mới bảo vệ rule tương lai.

```php
final class PasswordPolicy
{
    public function assertAcceptable(string $password): void
    {
        if (mb_strlen($password, 'UTF-8') < 12) {
            throw new WeakPassword('Password is too short.');
        }
    }
}
```

Hai application use case có thể gọi cùng policy nhưng tiếp tục tự quản lý response/transport error ở boundary. Tránh helper nhận mảng config generic nếu thực tế chỉ có một policy rõ ràng.

## 3. Chọn mức extraction nhỏ nhất có ý nghĩa

### Extract function/method

Dùng khi computation thuần hoặc behavior cohesive, có input/output rõ và không sở hữu state lifecycle riêng. Hàm nên đặt tên theo domain meaning, nhận type rõ, không đọc global config âm thầm.

### Extract policy/service

Dùng khi rule có nhiều collaborator, version, audit hoặc cần được gọi từ HTTP, CLI và job. Tách orchestration khỏi policy; đừng tạo service chỉ để bọc một câu gọi.

### Extract module/package

Dùng khi ownership, release cadence hoặc dependency boundary khác nhau. Shared package giảm duplicate code nhưng tạo version/release coupling; cân nhắc contract compatibility và consumer migration.

## 4. Refactor từng consumer

1. Chọn một bản đại diện, thêm characterization tests.
2. Tạo abstraction với contract hẹp và migrate consumer đầu tiên.
3. Migrate consumer tiếp theo, đối chiếu behavior và xử lý variation có chủ đích.
4. Xóa code cũ, tìm caller còn sót và thêm test contract.
5. Theo dõi metric/error nếu rule ảnh hưởng pricing, auth, compliance hoặc persistence.

Đừng giữ cả hai implementation song song quá lâu nếu chúng cùng được gọi production mà không có chủ sở hữu/source-of-truth rõ. Dual-run comparison hữu ích trong migration nhưng cần tiêu chí quyết định và deadline.

## 5. Khi duplication có chủ ý là tốt hơn

- Hai domain có ownership/roadmap độc lập.
- Consumer cần semantics khác nhau và abstraction chung phải nhận nhiều boolean/flag.
- Shared package tạo coordinated release lớn hơn chi phí sửa hai bản copy.
- Behavior chưa ổn định; vài dòng duplication giữ khả năng học hỏi.

Nếu chấp nhận duplication, comment/link ticket có thể ghi lý do; đừng dùng comment thay cho owner lâu dài. Khi thay đổi rule, review cả bản copy bằng search/test để tránh accidental drift.

## 6. Laravel/PHP lưu ý

- Request validation có thể chia sẻ Rule object, nhưng authorization và domain invariant không nên chỉ tồn tại trong FormRequest nếu job/CLI cũng gọi use case.
- Eloquent scope giúp reuse query fragment; scope không tự là domain policy và có thể ẩn query semantics.
- Config/Enum chỉ là SSOT khi consumer thực sự đọc chúng; hard-code ngoài hệ thống (client, service khác) cần versioned contract/replication policy.
- Với tiền/ngày giờ, dùng Money/DateTimeImmutable và quy tắc currency/timezone/rounding rõ; không trừ duplication bằng cách chuyển sang float hoặc string magic.

## 7. Checklist review

1. Các đoạn cùng biểu đạt một business decision hay chỉ nhìn giống nhau?
2. Chúng có cùng owner và cùng thời điểm thay đổi không?
3. Consumer nào cần contract chung? Có variation thật hay chỉ giả định?
4. Test nào khóa behavior cũ và behavior mới?
5. Abstraction có hidden config, side effect hoặc flag argument không?
6. Chi phí release/coupling của reuse so với maintenance của duplication là gì?

## Kết luận

DRY giảm nhiều nguồn chân lý cho cùng một knowledge; nó không bắt buộc mọi đoạn code giống nhau phải dùng chung một implementation. Extract khi semantics, ownership và change cadence cùng hướng. Nếu chưa chắc, giữ duplication nhỏ, ghi nhận lý do và refactor sau khi có thêm evidence.
