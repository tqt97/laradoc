---
title: "Chain of Responsibility: chuyển tiếp, xử lý hoặc dừng request"
excerpt: "Thiết kế handler chain với contract tiếp diễn/short-circuit rõ; so sánh middleware onion, pipeline và event fan-out."
date: 2026-04-18
category: Design pattern
image: /prezet/img/ogimages/blogs-design-pattern-chain-of-responsibility.webp
tags: [design-patterns, php, behavioral, middleware]
---

Chain of Responsibility cho phép nhiều handler có cơ hội xử lý request mà sender không gắn cứng vào một handler cụ thể. Handler có thể xử lý, chuyển cho bước sau hoặc dừng chuỗi. Chain có thể cấu hình theo thứ tự; semantics khi không handler nào nhận request phải được định nghĩa (not found, default handler hoặc error).

```php
interface Handler
{
    public function handle(Request $request, Closure $next): Response;
}

final class RequireUser implements Handler
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user()) return new UnauthorizedResponse();
        return $next($request);
    }
}
```

Middleware onion thường cho phép code trước `$next` chạy khi request đi vào và code sau `$next` chạy khi response quay ra. Handler có thể short-circuit bằng response mà không gọi next. Exception có thể bubble lên hoặc được transform tùy pipeline; thứ tự danh sách ảnh hưởng cả request path lẫn response unwind.

## Chain khác fan-out event

Chain thường biểu diễn tuyến xử lý có thứ tự và khả năng dừng/chọn handler. Event dispatcher phát thông báo cho nhiều subscriber, không mặc định tạo một chuỗi chuyển tiếp; các listener có thể độc lập, chạy async hoặc có retry. Dùng chain khi bước sau phụ thuộc bước trước hoặc cần middleware cross-cutting; dùng event khi producer phát fact/intent tới consumer tách rời.

Laravel HTTP middleware và `Illuminate\Pipeline\Pipeline` là các ví dụ gần với chain/pipeline, nhưng implementation cụ thể có exception rendering, response unwind và thứ tự priority riêng. Không suy ra framework luôn chạy các lớp theo một thứ tự chỉ từ mảng khai báo; kiểm stack được resolve ở route/runtime version.

## Failure modes và kiểm thử

Chain dài làm trace khó; log handler name, duration và decision, nhưng tránh ghi token/PII. Side effect trước `$next` có thể xảy ra dù handler sau reject; nếu cần rollback, transaction/compensation phải được thiết kế rõ. Handler idempotency/retry không tự được đảm bảo bởi pattern.

Test đường gọi hết chain, short-circuit ở từng vị trí, exception, thứ tự unwind, handler throw và chuỗi rỗng. Đừng tạo chain cho vài điều kiện đơn giản nếu thứ tự/extension không phải yêu cầu; abstraction khi đó che luồng hơn là làm nó rõ.
