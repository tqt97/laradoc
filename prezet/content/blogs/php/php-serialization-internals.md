---
title: "PHP Serialization: Object graph, magic methods và queue compatibility"
excerpt: "Hiểu native serialize/unserialize có thể gọi code qua object lifecycle; chọn payload bền vững và quản lý class/version khi worker xử lý dữ liệu cũ."
date: 2026-04-18
category: PHP
image: /prezet/img/ogimages/blogs-php-php-serialization-internals.webp
tags: [php, internals, serialization, security]
---

`serialize()` chuyển một PHP value/object graph thành representation có thể lưu/chuyển; `unserialize()` tái tạo value và object nếu class khả dụng. Representation có thể chứa class name, properties visibility mang metadata, references và nested objects. Đây không phải wire format trung lập/ngôn ngữ chéo hay schema versioning system.

## Object lifecycle hooks

PHP 7.4+ hỗ trợ `__serialize()` trả array dữ liệu cần lưu và `__unserialize(array $data)` phục hồi object. `__sleep()`/`__wakeup()` là cơ chế cũ hơn. Các hook có thể chạy code trong serialization/deserialization; tránh serializing live connection, resource, container, request hoặc dependency graph.

Native serialization của `Closure` không được hỗ trợ mặc định, resource không phục hồi thành tài nguyên sống tương đương. Serialization cũng không đảm bảo constructor chạy như lúc `new`; object được phục hồi theo object lifecycle rules và hooks của runtime.

## Object injection và ranh giới tin cậy

Unserialize input không tin cậy có thể khởi tạo class có sẵn/autoload và gọi magic methods trong quá trình phục hồi/destruction. Khả năng RCE phụ thuộc gadget chain và codebase/dependency, không phải mọi lần gọi `unserialize()` tự động chạy lệnh. Dù vậy, không dùng native `unserialize()` cho cookie, request payload hoặc dữ liệu người dùng không được xác thực.

`allowed_classes => false` giảm khả năng khôi phục object nhưng không biến format thành protocol an toàn tổng quát; chọn JSON/typed schema cho input không tin cậy. Nếu phải đọc serialized data legacy, xác thực integrity/source, giới hạn classes, giới hạn kích thước và xử lý object không hợp lệ; không coi HMAC/secret cố định trong app là thay thế authorization.

## Queue payload là dữ liệu sống qua deployment

Job payload thường tồn tại qua thời điểm code deploy. Worker mới có thể đọc payload được tạo bởi code cũ; class rename, property thay đổi và enum/state đổi có thể làm job fail hoặc đổi semantics. Payload nên chứa identifier và scalar contract cần thiết, có versioning/compatibility strategy và không chứa secret không cần thiết. Queue storage có quyền đọc/ghi là trust boundary; bảo vệ Redis/DB, network và backup.

Laravel job serialization/model restoration là layer framework riêng. Model reference thường được khôi phục từ database lúc chạy nên worker có thể thấy state mới, model đã xóa hoặc quan hệ thay đổi; đây không phải snapshot object ban đầu. Xem bài [Laravel Job Internals](/blogs/laravel/queue-job-internals) cho reserve/retry/model restore behavior.

## Thiết kế payload bền vững

```php
final readonly class ExportInvoiceV1
{
    public function __construct(
        public string $invoiceId,
        public string $requestedById,
        public string $format,
    ) {}
}
```

Payload scalar/JSON có thể validate schema và migrate rõ hơn object graph phụ thuộc class internals. Dù dùng PHP object, thêm payload version, giới hạn field và converter khi consumer phải sống qua nhiều release. Chỉ serialize data cần để tái dựng intent; authorization và business invariant cần được kiểm tra lại lúc xử lý nếu quyền/state có thể đổi.

## Kiểm chứng

Test round-trip cho nested values/references, backward compatibility giữa payload version, class missing/renamed, corruption, unauthorized writer và payload quá lớn. Test hook không thực hiện external side effect khi decode. Với queue, deploy thử code mới trong khi có job cũ đang chờ và xác nhận success/failure/reconciliation; không chỉ unit test `serialize()` rồi kết luận rollout an toàn.
