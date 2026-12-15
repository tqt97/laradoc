---
title: "Laravel Filesystem: disk abstraction, stream và quyền truy cập"
excerpt: "Dùng filesystem disk qua contract chung nhưng kiểm khả năng riêng của adapter, lỗi ghi, visibility và URL tạm thời."
date: 2026-04-18
category: Laravel
image: /prezet/img/ogimages/blogs-laravel-helper-filesystem-mechanics.webp
tags: [laravel, filesystem, storage, adapters, security]
---

Laravel Filesystem cung cấp API thống nhất để ứng dụng làm việc với disk/adapter. Abstraction giúp thay backend ở nhiều use case, nhưng không khiến Local, S3-compatible storage và các adapter khác có cùng consistency, ACL, rename, stream, URL hoặc failure semantics. Code portable chỉ trong phần giao nhau của contract.

```php
$path = Storage::disk('private')->putFile(
    'invoices',
    $request->file('invoice'),
);

if ($path === false) {
    throw new RuntimeException('Unable to store invoice.');
}
```

Hành vi ném exception hay trả `false` phụ thuộc cấu hình disk/framework; bật `throw` nếu use case cần failure rõ. Không ghi file vào disk public chỉ vì muốn lấy URL. Giữ metadata DB (owner, tenant, checksum, size, MIME đã xác minh) riêng với object path; DB transaction và object storage không atomic cùng nhau, nên cần cleanup/compensation cho upload thành công nhưng DB thất bại hoặc ngược lại.

## Portability và security boundary

- Dùng disk name từ server-side config/tenant policy, không nhận disk tùy ý từ request.
- Validate size/content theo threat model; MIME/extension client gửi không đáng tin. Với file nhạy cảm, lưu private và kiểm authorization trước khi cấp download.
- Stream file lớn để tránh giữ toàn bộ bytes trong PHP memory; xác định behavior khi client disconnect và cleanup temp file.
- Presigned/temporary URL là bearer capability đến khi hết hạn; TTL ngắn, scope resource cụ thể, tránh log/referrer leak. URL tạm không thay authorization tại thời điểm cấp.
- Nếu cần atomic rename, append, public ACL hoặc signed URL, kiểm adapter/provider thực tế thay vì assume contract chung.

Laravel helpers như `config()`, `app()` hoặc `request()` chỉ là convenience API và không phải “facade tĩnh hóa” đồng nhất. Trong service có dependency quan trọng, constructor injection làm ownership/test boundary rõ hơn; helper phù hợp khi service locator không che giấu collaborator quan trọng. Test storage qua fake cho logic ứng dụng, nhưng integration test trên adapter thật cho visibility, URL, stream và error behavior.
