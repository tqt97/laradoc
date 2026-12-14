---
title: "Task Scheduling trong Laravel: Cron, Lock và Tác vụ định kỳ"
excerpt: "Khai báo lịch chạy trong ứng dụng, tránh chạy trùng trên nhiều server và vận hành tác vụ định kỳ có thể retry, quan sát và phục hồi."
date: 2026-04-03
order: 26
category: Laravel
tags: [laravel, scheduler, cron, operations, queue]
---

Laravel Scheduler tập trung lịch của ứng dụng trong source code thay vì phân tán nhiều cron entry. Scheduler quyết định task nào đến hạn; command hoặc job thực hiện công việc. Scheduler không tự làm tác vụ idempotent, không đảm bảo distributed exactly-once và cũng cần một cron/process gọi nó đúng cách.

## Khai báo schedule và kích hoạt scheduler

Schedule thường được khai báo trong `routes/console.php` hoặc cấu hình console phù hợp với skeleton hiện tại. Hạ tầng cần gọi `php artisan schedule:run` mỗi phút; trên nhiều nền tảng Laravel có thể chạy qua scheduler service riêng.

```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('reports:generate')
    ->dailyAt('02:00')
    ->timezone('Asia/Ho_Chi_Minh')
    ->withoutOverlapping(120)
    ->onOneServer();
```

Timezone ảnh hưởng thời điểm chạy; giờ mùa hè và timezone của host có thể tạo lệch lịch. Dùng timezone rõ ràng và kiểm tra hành vi khi đồng hồ đổi giờ nếu lịch nghiệp vụ nhạy với thời điểm. `schedule:list` cho biết task và lần chạy kế tiếp; `schedule:run` hữu ích khi debug cục bộ.

`schedule:work` tiện chạy liên tục trong local; production thường kích hoạt `schedule:run` mỗi phút qua cron hoặc scheduler service. Cấu hình này phải nằm trong infrastructure-as-code/runbook; nếu cron không gọi, code schedule đúng vẫn không chạy. `schedule:list` hiển thị expression, timezone và next due time; `schedule:test`/event assertion có thể kiểm tra task condition trong test tùy phiên bản API đang dùng.

Mỗi task nên gọi command/job có thể chạy độc lập, có log và exit code; không nhét nhiều nghiệp vụ vào closure schedule. Task có thể chạy trong maintenance mode hay bị bỏ qua tùy cấu hình; quyết định rõ việc gửi hóa đơn, cleanup hoặc đồng bộ có nên tiếp tục trong lúc deploy/bảo trì không.

Laravel 13 defer schedule registration trong `withScheduling()` cho đến khi `Schedule` được resolve. App tự đăng ký schedule trong bootstrap không nên dựa vào side effect chạy ngay lúc builder được gọi; dùng API được hỗ trợ và kiểm tra `schedule:list` sau bootstrap.

## Lock không thay idempotency

`withoutOverlapping()` dùng cache lock để tránh một task overlap với chính lần chạy trước. `onOneServer()` giúp nhiều scheduler node chỉ một node giành quyền chạy, nhưng các node phải dùng cache store chung có lock atomic. Nếu lock hết hạn khi task còn chạy, task khác có thể bắt đầu; TTL phải lớn hơn thời gian chạy hợp lệ và cần cách dọn lock bị kẹt.

Lock giảm xác suất chạy đồng thời, không bảo đảm tác vụ chạy đúng một lần. Một process có thể chết sau khi tạo side effect nhưng trước khi xác nhận hoàn tất. Thiết kế command/job có checkpoint, unique constraint hoặc idempotency key để chạy lại an toàn.

Lock dùng cache nên cache store phải hỗ trợ atomic lock và được chia sẻ giữa các node. Nếu `onOneServer()` chạy trên ba node nhưng mỗi node dùng file cache local, mỗi node có thể nghĩ mình là node duy nhất. Thời hạn lock cần lớn hơn duration hợp lệ, nhưng TTL quá dài gây task bị treo logic sau crash; thêm metric và quy trình `schedule:clear-cache` có kiểm soát. Kiểm tra lock key khi nhiều schedule cùng command để tránh dùng chung tên ngoài ý muốn.

## Tác vụ dài, queue và giới hạn tài nguyên

Scheduler phù hợp điều phối: chọn bản ghi đến hạn, dispatch batch job, kiểm tra điều kiện. Công việc dài nên chuyển sang queue để có retry, timeout và worker riêng; giới hạn batch để tránh memory/time tăng không kiểm soát. `runInBackground()` cho command/exec phù hợp các task độc lập nhưng không thay queue retry/failure management.

Ghi log start/end, duration, số bản ghi, exit code và correlation/run ID. Đặt alert khi task không chạy đúng hạn hoặc liên tục fail; theo dõi lock, queue depth và thời lượng. Các task xóa dữ liệu cần dry-run, giới hạn ngày/phạm vi và retention policy.

Lịch “mỗi ngày lúc 02:00” có thể chạy hai lần hoặc không lần nào ở timezone có daylight saving khi giờ đổi. Nếu quy tắc domain là “mỗi ngày nghiệp vụ”, lưu ngày business date và unique key để chống xử lý lặp, thay vì chỉ dựa vào timestamp scheduler. Với catch-up khi hệ thống downtime, truy vấn các kỳ chưa xử lý từ watermark, không giả định scheduler sẽ replay mọi phút đã mất.

Sub-minute task làm `schedule:run` tiếp tục sống đến hết phút; tác vụ chậm có thể làm trễ các task kế tiếp. Đẩy công việc thực sang queue/job hoặc command background thích hợp và đảm bảo process manager/cron timeout không kill vòng chạy. Không dùng scheduler thay queue khi cần throughput, retry từng message và backpressure.

## Test và vận hành

Test logic trong command/job như code bình thường; dùng scheduler event test để xác nhận lịch, timezone, constraints và command được gắn đúng. Test lock phân tán cần shared cache backend tương ứng. Kiểm tra cron thật trong deploy/runbook, vì test lịch không chứng minh hạ tầng đã kích hoạt scheduler.

Runbook cho một task cần trả lời: tên/owner, lịch và timezone, nguồn kích hoạt, thời gian dự kiến, nơi xem log/metric, cách retry thủ công, cách resume watermark, điều kiện dừng, và tác động trùng lặp. Trước lần chạy thủ công, xác nhận environment, phạm vi tenant/date, queue/catch-up behavior và lock. Với thao tác phá hủy, dry-run + phê duyệt vận hành phải cho thấy count/IDs dự kiến trước khi commit.

## Checklist ôn tập

1. Giải thích ai gọi `schedule:run` và tần suất cần thiết.
2. Phân biệt `withoutOverlapping`, `onOneServer` và idempotency.
3. Chia một báo cáo hàng đêm thành scheduler orchestration và queue work.
4. Viết runbook cho task quá hạn, lock bị kẹt và failed job.

Tham khảo: [Task Scheduling](https://laravel.com/docs/13.x/scheduling), [Queues](https://laravel.com/docs/13.x/queues), [Artisan Console](https://laravel.com/docs/13.x/artisan).
