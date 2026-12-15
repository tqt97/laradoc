---
title: "Laravel Gate và Policy: quyết định quyền trên resource"
excerpt: "Tổ chức authorization theo ability/resource, phân biệt boolean check với authorize exception và kiểm đủ owner, tenant, guest, override."
date: 2026-04-18
category: Laravel
image: /prezet/img/ogimages/blogs-laravel-gate-policy-internals.webp
tags: [laravel, authorization, gate, policy, security]
---

Gate là hệ thống đánh giá ability; Policy gom các ability gắn với một resource/model. Đây là quy ước tổ chức, không phải quy tắc rằng mọi model phải có policy. Quyết định quyền nên nằm ở server-side boundary và nhận actor cùng resource cần kiểm; ẩn nút trong Blade chỉ là UX.

```php
final class InvoicePolicy
{
    public function view(User $user, Invoice $invoice): bool
    {
        return $user->tenant_id === $invoice->tenant_id
            && ($user->id === $invoice->owner_id || $user->hasRole('billing-admin'));
    }
}
```

Trong thực tế, tránh gắn cứng role string nếu permission model có abstraction riêng; luôn kiểm tenant/ownership trước khi cho phép admin override theo đúng domain. Query scoping có thể giảm khả năng lộ resource existence, còn Policy quyết định action; hai lớp có thể bổ trợ nhau.

## Boolean check, response và exception

`Gate::allows()`/`$user->can()` trả boolean. `Gate::authorize()`/`$this->authorize()` thường throw authorization exception khi bị từ chối để framework map sang HTTP response. Không mô tả `can()` như luôn throw. `Gate::inspect()` có thể giữ authorization response/message khi caller cần lý do có kiểm soát; không đưa nội dung nhạy cảm ra client.

Ability nên nhận đúng arguments và contract: `viewAny` không có model instance, `view/update/delete` thường có resource. Auto-discovery/mapping, before hook và guest behavior phụ thuộc cấu hình/version; kiểm route thực tế và không giả định tên method tự động bảo vệ mọi entry point.

## Kiểm thử theo ma trận quyền

Với mỗi resource, kiểm guest, owner cùng tenant, user khác tenant, cùng role nhưng sai ownership, admin override, resource missing và route model binding failure. Assert cả quyết định lẫn HTTP status/JSON/redirect theo route. Test queue/job/command riêng vì chúng không tự có authenticated HTTP actor; truyền actor/context tường minh hoặc thiết kế service boundary thích hợp.

Role-based permission không thay object-level authorization. Nếu permission phụ thuộc trạng thái, amount, relation hoặc thời gian, đặt invariant vào Policy/domain rule và test cạnh tranh/state change. Không cache quyết định quyền lâu hơn vòng đời của role/ownership nếu không có invalidation rõ.
