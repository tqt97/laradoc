---
title: "Laravel Queue: Retry, Idempotency, Timeout và After-Commit"
excerpt: "Hiểu queue lifecycle, duplicate delivery, retry/backoff, timeout, failed jobs và cách bảo vệ side effect khi database commit hoặc worker lỗi."
date: 2026-05-29
category: Laravel
image: /prezet/img/ogimages/series-laravel-basics-laravel-queue-job.webp
tags: [laravel, queue, job, async, scaling]
order: 16
---

Trong nhiều ứng dụng thực tế, bạn sẽ gặp các tác vụ như:

* Gửi email
* Xử lý ảnh
* Gọi API bên thứ 3

Nếu xử lý trực tiếp trong request:

User sẽ phải chờ → hệ thống chậm → UX tệ

## Queue là gì?

Queue là cơ chế:

> Đưa các tác vụ nặng ra xử lý bất đồng bộ (async)

Giúp:

* Giảm thời gian response
* Tăng trải nghiệm người dùng

## Job là gì?

Job là một đơn vị công việc được đưa vào queue.

Ví dụ:

```php
SendWelcomeEmail::dispatch($user->id);
```

Khi connection là `sync`, job vẫn chạy ngay trong request; chỉ async connection cùng worker mới xử lý nền.

## Flow hoạt động

```txt
Request → Dispatch Job → Queue → Worker xử lý → Done
```

## Queue Driver trong Laravel

Laravel hỗ trợ:

* sync (dev)
* database
* redis
* sqs

Chọn driver theo durability, throughput, ordering, visibility timeout, operational skill và cloud dependency. `sync` chạy trong request; database có thể đủ ở tải vừa/đơn giản; Redis/SQS có trade-off vận hành riêng. Không có driver tốt nhất cho mọi app.

Laravel 13 cho phép định tuyến mặc định theo job class bằng `Queue::route()` tại service provider. Điều này gom connection/queue policy khỏi từng dispatch call, nhưng job có thể override route rõ ràng; kiểm tra queue naming và worker subscriptions để job không bị đưa vào queue không có worker.

```php
use Illuminate\Support\Facades\Queue;

Queue::route([
    ProcessPodcast::class => ['redis', 'podcasts'],
    SendInvoice::class => 'mail', // queue name trên default connection
]);
```

## Tạo Job

```bash
php artisan make:job SendWelcomeEmail
```

```php
class SendWelcomeEmail implements ShouldQueue
{
    public function __construct(public int $userId) {}

    public int $tries = 5;
    public int $timeout = 20;

    public function backoff(): array
    {
        return [10, 30, 60];
    }

    public function handle(WelcomeMailer $mailer): void
    {
        $mailer->sendForUserId($this->userId);
    }
}
```

Ví dụ cần khai báo payload property/constructor thật. Với dữ liệu nhạy cảm hoặc object thay đổi liên tục, truyền identifier và nạp lại trạng thái trong `handle`; job chỉ là thông điệp sẽ được serialize, không phải request scope.

## Dispatch Job

```php
SendWelcomeEmail::dispatch($user->id);
```

Hoặc delay:

```php
SendWelcomeEmail::dispatch($user->id)->delay(now()->addMinutes(5));
```

## Queue Worker

Chạy worker:

```bash
php artisan queue:work
```

Worker sẽ:

* Lắng nghe queue
* Xử lý job

## Retry & Failed Jobs

Laravel hỗ trợ:

* Retry job
* Lưu failed job

```bash
php artisan queue:failed
```

Retry đồng nghĩa `handle()` có thể chạy nhiều lần: worker có thể chết sau khi external provider xử lý nhưng trước khi queue xác nhận job hoàn tất. Tạo idempotency key cho từng tác vụ/đối tượng và lưu trạng thái hoặc unique constraint ở DB. `ShouldBeUnique` chỉ giảm dispatch job trùng trong điều kiện lock của cache; nó không làm side effect idempotent.

Đặt timeout của job thấp hơn `retry_after`/visibility timeout để cùng job không bị worker khác lấy lại khi tiến trình cũ vẫn đang chạy. Timeout HTTP/database phải được cấu hình riêng; signal timeout không hủy chắc chắn mọi I/O đang block.

## Dispatch và transaction

Job được dispatch trước commit có thể chạy trước khi record tồn tại, hoặc vẫn chạy dù transaction rollback. Dùng `->afterCommit()` hoặc cấu hình queue `after_commit` cho job cần dữ liệu đã commit. Nếu yêu cầu không được mất job sau DB commit, after-commit đơn thuần chưa loại bỏ khe hở giữa commit và push broker; cân nhắc transactional outbox.

## Worker lifecycle, failure và operations

`queue:work` là process dài hạn: deploy phải restart worker; memory/static state cần được kiểm soát. Theo dõi queue depth/lag, runtime, retries, failure rate và oldest job age. Phân biệt lỗi transient để retry với lỗi validation/permanent; tránh retry storm bằng exponential backoff + jitter/rate limit, và có quy trình inspect/replay/dead-letter.

Concurrency tăng throughput nhưng cũng tăng áp lực lên DB/provider. Đặt worker count theo bottleneck, queue priority và rate limits; scale không thay backpressure.

## Real Case Production

### Case 1: Gửi email

❌ Sai:

* Gửi trực tiếp trong controller

✅ Đúng:

* Dispatch job gửi email

### Case 2: Xử lý ảnh

* Resize
* Upload S3

Nên dùng queue

### Case 3: Payment

* Không đẩy thanh toán sang nền chỉ để làm response nhanh nếu caller cần kết quả authorization ngay. Hoặc dùng bounded synchronous call, hoặc chấp nhận state machine bất đồng bộ (`pending → authorized/failed`) kèm callback/reconciliation.

## Queue nâng cao

### Job Chaining

```php
Bus::chain([
    new Job1,
    new Job2,
])->dispatch();
```

Các job sau chỉ chạy khi job trước hoàn tất thành công; nếu cần parallel work và tổng kết, cân nhắc batch. Chaining không tự tạo transaction xuyên các job.

### Job Batching

```php
Bus::batch([
    new Job1,
    new Job2,
])->dispatch();
```

### Horizon (Redis)

Monitor queue realtime

## Anti-pattern

**Dùng queue cho task nhỏ**: Overkill

**Không handle retry**: Mất dữ liệu

**Logic quá nặng trong job**: Khó maintain

## Bài tập ôn tập

Mô phỏng job tính phí: provider nhận request nhưng worker timeout trước khi lưu kết quả. Thiết kế idempotency key, trạng thái retryable/permanent, reconciliation và alert. Sau đó giải thích hành vi khi transaction chứa order bị rollback.

## Tài liệu tham khảo

* [Queues – Laravel 13](https://laravel.com/docs/13.x/queues)
* [Events và after-commit – Laravel 13](https://laravel.com/docs/13.x/events)

## Performance Tips

* Tách job nhỏ
* Retry hợp lý
* Monitor queue

## Mindset Senior

Junior:

> Queue để chạy background

Senior:

> Queue để scale hệ thống và tách workload

## Câu hỏi thường gặp (Interview)

<details open>
<summary>1. Queue là gì?</summary>

Cơ chế xử lý bất đồng bộ giúp giảm thời gian response

</details>

<details open>
<summary>2. Khi nào nên dùng queue?</summary>

Khi caller chấp nhận eventual result và lợi ích của latency isolation/retry outweigh queue lag và failure handling. Không queue bước cần response đồng bộ; cân nhắc timeout caller, downstream capacity và idempotency.

</details>

<details open>
<summary>3. Job là gì?</summary>

Là message/đơn vị công việc được serialize và xử lý bởi worker; payload cần nhỏ, tương thích qua deploy, retry-safe và không chứa secret hay state lớn/stale.

</details>

<details open>
<summary>4. Redis dùng trong queue như thế nào?</summary>

Redis là backend queue có throughput/latency phù hợp nhiều workload và hỗ trợ Horizon; database queue dễ vận hành ở quy mô nhỏ nhưng có contention/cleanup. Chọn theo delivery semantics, visibility/operations và capacity, không dựa vào “nhanh hơn” chung chung.

</details>

<details open>
<summary>5. Làm sao xử lý job thất bại?</summary>

Phân loại transient/permanent errors, đặt attempts/backoff/timeout, failed-job alert và runbook. Retry phải idempotent; reconcile trạng thái với provider nếu timeout xảy ra sau external side effect.

</details>

## Kết luận

Queue giúp bạn:

* Tăng tốc độ response
* Xử lý task nặng
* Scale hệ thống

Đây là bước quan trọng để xây dựng hệ thống lớn.
