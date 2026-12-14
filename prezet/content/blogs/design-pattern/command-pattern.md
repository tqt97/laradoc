---
title: "Command Pattern: Lưu ý định, trì hoãn thực thi và xử lý replay"
excerpt: "Đóng gói yêu cầu nghiệp vụ thành command có contract rõ; phân biệt command với job, event và query khi thực thi đồng bộ hoặc bất đồng bộ."
date: 2026-04-18
category: Design pattern
image: /prezet/img/ogimages/blogs-design-pattern-command-pattern.webp
tags: [design-patterns, php, laravel, architecture]
---

Command đóng gói một yêu cầu thành dữ liệu/đối tượng có thể truyền tới handler. Invoker không cần biết chi tiết thực hiện; handler sở hữu quyết định nghiệp vụ. Điều này hữu ích cho authorization, audit, retry hoặc queue khi các behavior đó là yêu cầu thật, nhưng thêm một class cho mỗi method CRUD không tự tạo kiến trúc tốt.

## Command, handler và invoker

Một `CapturePayment` command có thể chứa payment attempt ID, amount/currency và idempotency key; handler kiểm trạng thái hiện tại, gọi gateway và ghi outcome. HTTP controller tạo command từ input đã validate/authorize; queue worker có thể gọi cùng use case theo đường phù hợp.

Command là intent (“capture khoản đã authorize”), còn event là fact đã xảy ra (“payment captured”). Query đọc dữ liệu và không nên được ngụy trang thành command nếu không có side effect. Job của Laravel là đơn vị dispatch/transport/worker execution; nó có thể chứa command hoặc chính là adapter thực thi intent, nhưng queue không biến business action thành retry-safe tự động.

## Bền vững và idempotency

Nếu command được queue, payload có thể được xử lý ít nhất một lần, worker có thể chết sau side effect trước khi acknowledge. Do đó command/job cần identifier ổn định, payload nhỏ/versioned và handler idempotent theo nghiệp vụ. Không serialize service/container/request object. Timeout sau khi provider nhận request là outcome unknown; cùng command ID/idempotency key cần lookup/reconcile trước khi gửi lại.

```php
final readonly class CapturePayment
{
    public function __construct(
        public string $attemptId,
        public string $authorizationId,
        public int $amountMinor,
        public string $currency,
    ) {}
}

interface CommandHandler
{
    public function handle(CapturePayment $command): CaptureOutcome;
}
```

Ví dụ cho thấy contract dữ liệu; handler còn phải kiểm ownership, amount/currency, state transition và persistence. Type-safe object không thay input validation hoặc authorization.

## Undo/redo không miễn phí

Undo chỉ khả thi nếu có inverse operation hoặc snapshot đủ để khôi phục. Gửi email, charge payment hay giao hàng không thể “undo” bằng cách xóa command khỏi stack; cần compensation/refund/retraction với lifecycle riêng. Với document editor, command có thể giữ prior value/cursor và thực hiện inverse. Với distributed workflow, lưu kết quả và compensation thay vì giả định rollback xuyên hệ thống.

## Áp dụng trong Laravel

Dispatch Job khi latency/user experience yêu cầu xử lý nền hoặc workload cần retry/backpressure. Job cần retry budget, timeout, unique/idempotency policy, queue version compatibility và failure monitoring. Với side effect cần nhất quán sau DB commit, dùng after-commit/outbox theo failure model; enqueue sau commit vẫn có khoảng hở nếu process chết trước publish.

Unit test handler cho quyết định nghiệp vụ, integration test queue serialization/DB transaction, và contract test adapter ngoài. Nếu command chỉ chuyển tham số sang một method và không có caller/retry/audit boundary riêng, method trực tiếp có thể rõ hơn.
