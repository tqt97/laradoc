---
title: "Laravel Queue: Đo độ trễ và vận hành worker"
excerpt: "Theo dõi từ lúc nhận yêu cầu xuất báo cáo đến khi file sẵn sàng, tính ngân sách retry và chẩn đoán backlog theo từng queue."
date: 2026-04-27
category: Laravel
image: /prezet/img/ogimages/blogs-laravel-index.webp
tags: [laravel, queue]
---

Một khách hàng bấm **Xuất báo cáo**. API trả `202` với `export_id` để khách hàng xem tiến độ. Nếu hàng đợi ngừng chạy, phép đo latency của API vẫn có thể đẹp trong khi toàn bộ báo cáo trễ. Mục tiêu của queue là chuyển việc tạo file sang tiến trình khác và cho người dùng một cách theo dõi kết quả.

## Đặt mục tiêu ở thời điểm file tải được

Giả sử sản phẩm cam kết 99% yêu cầu đã nhận có file tải được trong 60 giây. Đây là SLO minh họa. Đếm theo `export_id` trong nhóm yêu cầu đã nhận, chỉ chấm sau khi nhóm có đủ 60 giây quan sát. Một export hết hạn, thất bại hoặc thiếu file vào mốc đó đều trượt mục tiêu, kể cả khi worker hoàn thành sau. Tách số yêu cầu bị từ chối do quá tải ra thành chỉ số riêng để thấy tác động của chính sách nhận việc.

| Mốc đo | Cách đọc |
| --- | --- |
| `accepted_at` → enqueue thành công | Độ trễ từ lúc nhận yêu cầu đến khi driver xác nhận ghi job. Nếu dùng outbox, đoạn này gồm thời gian relay chờ và gửi. |
| Enqueue → worker bắt đầu lần đầu | Thời gian chờ trong queue. Tách job đang sẵn sàng khỏi job chưa đến giờ chạy hoặc đang được worker giữ. |
| Worker bắt đầu → kết thúc từng attempt | Thời gian thực thi. Nhóm theo queue và kết quả như thành công, release, timeout hoặc lỗi terminal. |
| `accepted_at` → `ready_at` | Thời gian người dùng chờ. Chỉ ghi `ready_at` khi file đã tải được qua đường dẫn mà người dùng có quyền truy cập. |

Dùng `export_id` để ghép các mốc trong log. Ghi thêm connection, tên queue, job UUID và số attempt để phân biệt một yêu cầu nghiệp vụ với một lần chạy. Giữ các ID này trong log hoặc trace, còn histogram và counter dùng nhãn có số lượng giá trị thấp như queue và trạng thái.

Tách HTTP khỏi queue chỉ có ích khi tác vụ sau có trạng thái riêng. Ví dụ nếu API cần xác nhận đã giữ tồn kho thì phải kiểm invariant trước khi trả thành công, hoặc trả trạng thái chờ và nói rõ ai chốt kết quả. Nếu luồng export cam kết đã nhận việc ngay cả khi broker lỗi, lưu yêu cầu và ý định xử lý trong cùng transaction rồi để relay gửi lại. Khoảng hở giữa commit và enqueue được phân tích trong bài [Event, Listener và Queue](/blogs/architecture/event-driven-laravel).

## Chọn connection trước khi tăng số worker

Connection chọn backend và cấu hình. Tên queue chọn luồng việc bên trong connection. Một worker chỉ xử lý các queue mà lệnh chạy của nó đăng ký.

| Driver | Cần kiểm trước khi chọn |
| --- | --- |
| `sync` | Handler chạy trong tiến trình gọi tại thời điểm dispatch có hiệu lực, có thể sau commit nếu được cấu hình. Dùng khi kết quả cần có ngay hoặc để kiểm logic handler. Muốn đo backlog hay chạy lại sau khi worker dừng, dùng backend bất đồng bộ. |
| `database` | Job nằm trong bảng queue. Đo tải đọc/ghi, tranh chấp khi reserve và việc bảng queue cạnh tranh với truy vấn nghiệp vụ. Kiểm `retry_after` của connection. |
| `redis` | Kiểm `retry_after`, cấu hình persistence, replication và eviction thực tế. Theo dõi memory và khả năng phục hồi message khi node khởi động lại hoặc failover. |
| `sqs` | Đo độ trễ và chi phí API. Kiểm visibility timeout và redrive policy trên AWS. Các mốc reserve của Database và Redis không dùng làm cấu hình cho SQS. |

Nếu tệp có thể tạo nhanh, ổn định và người dùng cần thấy ngay, xử lý đồng bộ giúp giảm trạng thái phải quản lý. Với báo cáo nặng, dành nhóm worker riêng cho `exports` để backlog ở đó không tranh hết slot với email hoặc tác vụ ngắn.

## Đọc backlog trước khi scale

- **Có job sẵn sàng, tuổi job cũ nhất tăng, không có lượt bắt đầu.** Kiểm process manager, log khởi động, connection và tên queue. Một worker khỏe đang đọc `default` vẫn để `exports` đứng yên.
- **Tuổi job tăng, có lượt bắt đầu, thời gian xử lý ổn định.** So tốc độ nhận và tốc độ hoàn tất, rồi thử thêm worker nếu DB, storage và dịch vụ phụ thuộc còn dư tải. Với tốc độ nhận 6 job/giây và trung bình mỗi job chiếm một worker trong 2 giây, 12 worker chỉ vừa khớp tải trung bình theo phép tính `6 × 2`. Cần thử với burst, phần retry và độ trễ đuôi trước khi chọn cấu hình.
- **Tuổi job tăng cùng timeout hoặc 429.** Kiểm dependency trước. Tăng worker lúc upstream đã chạm quota có thể làm tỷ lệ lỗi và lượng retry tăng. Giảm concurrency, hoãn tải không gấp theo chính sách, hoặc trả trạng thái từ chối rõ ràng trước khi nhận thêm việc. Yêu cầu đã trả `202` phải còn trạng thái để theo dõi.
- **Queue có ít job nhưng báo cáo vẫn trễ.** Kiểm job đã reserve, job có delay và trạng thái export trong DB. Một job mất nhiều thời gian chạy hoặc file chưa publish vẫn ảnh hưởng SLO dù hàng đợi sẵn sàng gần rỗng.

Ví dụ kiểm tra trên môi trường thử nghiệm dùng connection `database`. Dừng worker của queue `exports`, tạo đúng một yêu cầu, xác nhận `202`, một job chờ và chưa có mốc bắt đầu. Với job thông thường (không tự ghi đè timeout) và `retry_after` lớn hơn 30 giây, chạy worker sau rồi xác nhận đúng một export chuyển sang `ready`, file tải được và hàng job biến mất.

```sh
php artisan queue:work database --queue=exports --timeout=30 --stop-when-empty
```

Ở môi trường chạy liên tục, cấu hình process manager như Supervisor khởi động lại worker cả khi process thoát bình thường do `queue:restart`. Chạy lệnh restart sau khi release đã sẵn sàng. Lệnh ghi tín hiệu vào cache, nên các worker cần đọc được đúng store và namespace. Kiểm PID hoặc mã release trong log lần chạy tiếp theo. Thời gian chờ dừng của process manager cần đủ để lượt chạy hợp lệ kết thúc. Khi đổi cấu trúc job, vẫn cần tương thích với payload cũ đã nằm trong queue, theo [bài Job Internals](/blogs/laravel/queue-job-internals).

## Tính ngân sách retry theo thời hạn của người dùng

Giả sử file phải sẵn sàng sau 60 giây, mục tiêu chờ trước lần chạy đầu tối đa 20 giây và mỗi lần gọi storage tốn tối đa 2 giây trong kịch bản này. Với ba lần thử và các khoảng chờ 5, 15 giây, job bắt đầu ở giây 20, 27 và 44 nếu worker nhận lại đúng lúc. Lần cuối kết thúc ở giây 46. Còn 14 giây cho các chi phí khác và lần chờ phát sinh. Nếu lần thứ ba chỉ được nhận ở giây 59, job cần kiểm thời hạn tuyệt đối đã lưu với yêu cầu. Với điều kiện dành đủ 2 giây để gọi storage, lượt đó kết thúc theo nhánh hết ngân sách trước khi bắt đầu thao tác.

Retry một lỗi tạm thời trong thời hạn còn lại. Đưa lỗi cấu hình sang diện xử lý hoặc báo trạng thái thất bại rõ ràng. Nếu storage có thể đã ghi file nhưng phản hồi bị mất, dùng cùng khóa tác động qua các lần thử và kiểm trạng thái đã ghi. Với API bên ngoài, cần xác nhận API đó hỗ trợ idempotency key trong thời gian mình có thể retry, hoặc có cách tra cứu kết quả trước khi gửi lại. Lock quanh handler giới hạn chạy chồng trong thời hạn lock. Nó không lưu được bằng chứng hệ thống đích đã nhận tác động. Xem [ca commit rồi mất ACK và cách phát lại job lỗi](/blogs/laravel/queue-job-internals) trước khi replay.

Các ví dụ lệnh và hành vi Laravel trong bài dựa trên 12.56.0. Các mốc thời gian và lưu lượng trên là giả định để lập ngân sách. Khi áp dụng, đo theo workload và driver đã triển khai.

Nguồn đối chiếu: [Laravel 12.x Queues](https://laravel.com/docs/12.x/queues) và [SQS visibility timeout](https://docs.aws.amazon.com/AWSSimpleQueueService/latest/SQSDeveloperGuide/sqs-visibility-timeout.html).
