---
title: "Laravel Job Internals: Payload, timeout và phục hồi job lỗi"
excerpt: "Lần theo một job trên Laravel 12.56.0 từ lúc tạo payload đến khi bị giao lại, rồi kiểm điều kiện để phát lại job lỗi an toàn."
date: 2026-04-18
category: Laravel
image: /prezet/img/ogimages/blogs-laravel-queue-job-internals.webp
tags: [laravel, queue, jobs, internals, performance]
---

Worker lấy job xuất báo cáo, ghi trạng thái thành công rồi dừng ngay trước khi xóa message. Hàng đợi có thể giao lại job dù người dùng đã thấy kết quả. Muốn quyết định lượt sau có làm lại hay không, cần biết payload chứa dữ liệu gì, driver cho nhận lại lúc nào và tác động nào đã được ghi bền. Các đường thực thi dưới đây được đối chiếu với Laravel 12.56.0. Bài [Vận hành Laravel Queue](/blogs/laravel/laravel-queue) phụ trách chọn connection, chẩn đoán backlog và tính SLO.

## Chọn thứ cần giữ trong payload

Với job dạng object trên các driver bất đồng bộ trong bài, `Queue::createObjectPayload()` tạo JSON có UUID, loại command và các metadata như `maxTries`, `timeout`, `backoff`. Trường `data.command` chứa kết quả PHP serialize job. Khi job yêu cầu mã hóa và có encrypter, Laravel bọc trường command bằng ciphertext. Worker dùng `CallQueuedHandler` để giải mã nếu cần, khôi phục command và gọi handler qua container. Truyền dữ liệu đầu vào nhỏ qua constructor, resolve dependency như kết nối hoặc client qua tham số `handle()`.

Trait `SerializesModels` thay property Eloquent phù hợp bằng `ModelIdentifier` gồm class, ID, connection và tên relation đã tải tùy cấu hình. Với một model, Laravel truy vấn lại bằng `useWritePdo()`, rồi nạp relation theo tên. Điều kiện truy vấn đã dùng khi tải relation ban đầu không nằm trong danh sách tên đó. Nếu dispatch với `items` đã giới hạn một dòng, worker có thể thấy nhiều dòng. Dùng `withoutRelations()` hoặc `#[WithoutRelations]` ở lớp/property phù hợp rồi truy vấn lại với điều kiện cần thiết.

| Kỳ vọng của job | Dữ liệu và phép kiểm |
| --- | --- |
| Đọc trạng thái khi chạy | Truyền ID và đọc lại trong `handle()`, hoặc dùng model reference. Fixture đổi tên `draft` thành `final` sau dispatch, lần chạy đọc `final`. |
| Dùng thông số lúc người dùng bấm xuất | Payload giữ scalar đã chọn như phiên bản bộ lọc, hoặc ID của snapshot đã lưu. Với fixture trên, cùng job vẫn thấy scalar `draft`. Nếu cần toàn bộ dữ liệu tại thời điểm đó, lưu hoặc đọc dữ liệu qua cơ chế snapshot phù hợp. |
| Bản ghi biến mất trước lần chạy | Với một model truyền qua trait, khôi phục mặc định dẫn tới failed path khi thiếu hàng. Đặt `public $deleteWhenMissingModels = true;` chỉ khi biến mất đồng nghĩa hủy công việc hợp lệ. Kiểm handler không chạy và failed provider không có hàng mới ở nhánh chủ động bỏ qua. Khi truyền scalar ID, handler tự quyết định thiếu hàng có ý nghĩa gì. |

Deploy cũng là phép kiểm tương thích dữ liệu. Giữ một payload tạo bằng release cũ, chạy bằng release mới và kiểm công việc vẫn được hiểu đúng. Đổi tên class hoặc thêm property bắt buộc có thể khiến job cũ không giải mã hoặc không thực thi được. Chọn giữ class chuyển tiếp, hỗ trợ phiên bản payload cũ, hoặc xử lý hết queue cũ trước khi bỏ hợp đồng đó. Với enqueue phụ thuộc transaction, xem [ca lỗi sau commit](/blogs/architecture/event-driven-laravel).

## Vì sao một message được chạy lại

Với Database queue, worker reserve hàng và tăng attempt khi lấy. Nếu xử lý thành công, `CallQueuedHandler` xóa job sau khi handler trở về qua middleware. Với Database và Redis, job giữ quá hạn `retry_after` có thể được nhận lại. SQS dựa vào visibility timeout và số lần nhận do SQS báo. Hãy đặt timeout của một lần chạy ngắn hơn thời gian message bị giữ, với khoảng dư để worker có thể dừng. Đồng thời cấu hình connect timeout và request timeout ở client I/O.

Ví dụ dùng Database queue với `retry_after=90`, timeout job 30 giây, worker daemon có PCNTL và còn lượt thử. Nếu tiến trình dừng trong lúc giữ job mà chưa delete hay release, job có thể vẫn reserved sau 30 giây. Khi reserve hết hạn ở giây 90, worker khác mới có thể lấy lại trong kịch bản này. Nếu timeout lại đặt 120 giây, từ giây 90 worker mới có thể bắt đầu khi worker cũ còn chạy. Đó là cửa sổ chạy chồng, khác với ca lỗi PHP được worker bắt và release theo backoff. Nếu job bật `$failOnTimeout` hoặc đã chạm điều kiện fail khác, đường xử lý tín hiệu có thể đánh dấu failed và xóa message thay vì đợi hết reserve. `SIGKILL` từ bên ngoài không cho PHP chạy đường xử lý đó.

### Ca mất ACK sau commit

Giả sử tác động trong phạm vi một DB là ghi một chứng từ công bố vào `export_publications` và đổi export sang `ready`. Bảng công bố có unique constraint trên `export_id`, định danh một lần công bố trong ví dụ. Ghi nhận đã công bố và cập nhật trạng thái cùng transaction, với file đã được tạo trước và có địa chỉ cố định cho export.

```php
DB::transaction(function () use ($exportId, $artifactKey) {
    $inserted = DB::table('export_publications')->insertOrIgnore([
        'export_id' => $exportId,
        'artifact_key' => $artifactKey,
    ]);

    if ($inserted === 0) {
        // Xác nhận phép ghi bị bỏ qua đúng vì tác động này đã tồn tại.
        $existing = DB::table('export_publications')
            ->where('export_id', $exportId)
            ->value('artifact_key');

        if ($existing !== $artifactKey) {
            throw new LogicException('Conflicting export publication');
        }

        return;
    }

    $updated = DB::table('exports')
        ->where('id', $exportId)
        ->where('status', 'pending')
        ->update(['status' => 'ready']);

    if ($updated !== 1) {
        throw new LogicException('Export cannot be published');
    }
});
```

Ví dụ SQLite dùng khóa file cố định cho mỗi export. Nếu export biến mất hoặc đã bị hủy trước lần công bố đầu tiên, cập nhật có điều kiện không khớp hàng nào và transaction rollback cả bản ghi công bố. Khi chuyển DB, ưu tiên câu lệnh xử lý xung đột đúng unique key hoặc phân loại lỗi trùng khóa của driver. Một số engine có thể bỏ qua thêm lỗi dữ liệu với `insertOrIgnore()`.

| Bước kiểm | Kết quả cần thấy |
| --- | --- |
| Lấy job lần 1, chạy phần transaction rồi dừng trước bước xóa message | Một hàng công bố, export `ready`, message còn reserved. |
| Lấy lại khi reserve đã hết hạn | Attempt là 2 và cùng UUID với lần 1 trên Database queue. |
| Chạy handler lần 2 và để worker xóa message | Vẫn một hàng công bố, export vẫn `ready`, message đã biến mất. |

Ranh giới của transaction trên là DB. Nếu tác động là gửi email hoặc gọi API, có thể mất phản hồi sau khi hệ thống đích đã ghi. Khi đó cần hợp đồng idempotency của phía đích hoặc đối soát trước khi gửi lại. Cấy lỗi ngay sau tác động, trước ACK, để kiểm cả số lần nhận message lẫn số tác động quan sát được.

## Đếm riêng lượt nhận, lượt chạy và tác động

Trên Database queue của Laravel 12.56.0, với `$tries = 3`, không có `retryUntil()` và mỗi lượt được một worker xử lý lần lượt, phép kiểm cho hai kết quả khác nhau.

| Hành vi trong `handle()` | Attempt khi worker nhận | Attempt vào `handle()` | Kết quả cuối |
| --- | --- | --- | --- |
| Ném exception mỗi lần, dùng `backoff() = [5, 15]` | `[1, 2, 3]` | `[1, 2, 3]` | Hai lần release có delay 5 và 15 giây. Worker đánh dấu failed ngay sau exception ở attempt 3. |
| Gọi `release(0)` rồi trả về mỗi lần | `[1, 2, 3, 4]` | `[1, 2, 3]` | Lần release thứ ba để job sẵn sàng lại. Worker nhận attempt 4, thấy đã vượt giới hạn rồi đánh dấu failed với `MaxAttemptsExceededException` trước khi gọi handler. |

Giới hạn ba lượt thực thi trong hai ca này đi cùng số lượt nhận khác nhau. Đếm callback trong `handle()` để đo số lần thực thi. `JobProcessing` được phát trước bước kiểm giới hạn nên dùng được để quan sát lượt nhận, kể cả attempt 4. Middleware release sớm cũng có thể tiêu một attempt mà handler chưa chạy. Với SQS, `SqsJob::attempts()` đọc `ApproximateReceiveCount` từ broker.

Khi tính ngân sách retry, tính cả lần chạy đầu, thời gian chờ giữa các lượt và thời gian bắt đầu muộn do backlog. Hai khoảng 5 và 15 giây trên là thời gian tối thiểu trước khi job đủ điều kiện được lấy lại sau exception. `release($delay)` có delay riêng, còn kill trước release thì mốc nhận lại theo driver. Hãy đếm lượt gọi dependency riêng nếu một lần chạy handler có thể gọi nhiều lần. Lượt nhận vượt giới hạn vẫn tốn thao tác queue nhưng không gọi dependency trong handler.

Ở phiên bản này, khi có `retryUntil()`, các nhánh kiểm attempt của Worker dùng hạn thời gian thay cho giới hạn `tries`. Job có thể chạy quá mốc nếu đã bắt đầu trước đó. Lưu thời hạn nghiệp vụ tuyệt đối và kiểm còn đủ thời gian trước khi thực hiện thao tác tiếp theo. Xem cách quy các mốc này về [SLO xuất báo cáo](/blogs/laravel/laravel-queue).

Worker daemon phục vụ nhiều job trong một tiến trình. Source 12.56.0 dọn scoped instances, facade roots và log context trong vòng lặp. Singleton do ứng dụng tự giữ hoặc biến `static` vẫn có thể lưu dữ liệu qua lần xử lý sau. Kiểm hai job khác tenant chạy liên tiếp trên cùng PID và xác nhận lần hai truy vấn đúng tenant. `--max-jobs` và `--max-time` tạo điểm thoát sau vòng xử lý để process manager thay worker. Chúng không thay cho timeout mỗi job.

## Phát lại job lỗi theo kết quả nghiệp vụ

Với worker CLI Laravel 12.56.0, `Job::fail()` gọi `delete()`, rồi gọi đường `failed()` nếu xóa thành công. Sự kiện `JobFailed` được phát trong `finally` để `WorkCommand` ghi vào failed-job provider đã cấu hình. Với `database-uuids` và lần ghi thành công, `queue:failed` đọc bản ghi trong `failed_jobs`.

Với driver SQS của phiên bản này, `SqsJob::delete()` gọi AWS `DeleteMessage` theo receipt handle. Ví dụ Laravel đánh dấu failed sau exception ở lần nhận 3, trong khi redrive policy của SQS có `maxReceiveCount=5`. Nếu lệnh xóa thành công trước khi broker chuyển message sang DLQ và lần ghi kho lỗi thành công, lỗi có thể chỉ xuất hiện trong kho Laravel. Một DLQ rỗng vẫn có thể đi cùng lỗi terminal trong ứng dụng.

Theo dõi sự kiện `JobFailed`, số bản ghi mới và lỗi ghi failed-job provider ở phía Laravel. Ở phía SQS, theo dõi lỗi `DeleteMessage` và `ChangeMessageVisibility` trong worker, tuổi message ở source queue và cảnh báo `ApproximateNumberOfMessagesVisible > 0` trên DLQ nếu có cấu hình. Lỗi ghi provider, provider `null` hoặc worker bị kill có thể để lại thiếu bằng chứng. Đối chiếu với trạng thái export trước khi replay.

- **Kiểm trước khi replay.** Lấy failed ID, exception, connection và queue. Tra `export_id` xem đã có công bố chưa. Nếu job trượt thời hạn thì để nghiệp vụ quyết định mở lại hay tạo yêu cầu mới. Hook `failed()` khôi phục job từ payload, vì vậy dữ liệu vừa gán trong `handle()` có thể không còn.
- **Sửa nguyên nhân rồi thử đúng một ID.** Dùng `php artisan queue:failed` và `php artisan queue:retry <failed-id>`. Ở phiên bản này lệnh retry push lại payload vào connection và queue cũ, đặt lại trường attempts nếu có và tính lại `retryUntil()` nếu khôi phục được job có method đó. Sau lượt push thành công, lệnh bỏ bản ghi failed. Dùng thời hạn nghiệp vụ tuyệt đối để việc tính lại hạn kỹ thuật không vô tình mở lại thao tác đã hết hạn. Payload không tương thích hoặc model tham chiếu đã mất có thể làm replay không thành công.
- **Kiểm sau khi worker chạy.** Trong fixture SQLite, lỗi cấu hình làm job hết ba lượt và để lại một failed record. Sau khi sửa cấu hình, retry đẩy lại một message và bản ghi lỗi biến mất trước khi handler chạy. Worker nhận lại với attempt 1, export chuyển sang `ready` và DB có đúng một chứng từ công bố. Fixture dừng ở trạng thái DB. Phép kiểm tích hợp cần tạo file thật và tải qua đường dẫn dành cho người dùng. Nếu chỉ thấy `failed_jobs` rỗng, mới biết kết quả của lệnh replay, chưa biết kết quả xử lý.

Nguồn đối chiếu gồm [Laravel 12.56.0 Queue source](https://github.com/laravel/framework/tree/v12.56.0/src/Illuminate/Queue), [Laravel 12.x Queues](https://laravel.com/docs/12.x/queues), [SQS visibility timeout](https://docs.aws.amazon.com/AWSSimpleQueueService/latest/SQSDeveloperGuide/sqs-visibility-timeout.html), [SQS dead-letter queues](https://docs.aws.amazon.com/AWSSimpleQueueService/latest/SQSDeveloperGuide/sqs-dead-letter-queues.html) và [SQS CloudWatch metrics](https://docs.aws.amazon.com/AWSSimpleQueueService/latest/SQSDeveloperGuide/sqs-available-cloudwatch-metrics.html).
