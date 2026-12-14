---
title: "Kiểm tra bản phát hành Laravel: Config cache, queue và query plan"
excerpt: "Dùng một bản phát hành xuất báo cáo để kiểm cấu hình sau deploy, tuổi job trong queue và chi phí của index trên cả đường đọc lẫn đường ghi."
date: 2026-04-18
category: Architecture
image: /prezet/img/ogimages/blogs-architecture-laravel-architect-tips.webp
tags: [laravel, architecture, deployment, queue, database]
---

Tính năng xuất báo cáo chạy được ở local, nhưng sau deploy giao diện chỉ hiện “đang xử lý”. Trước khi sửa controller hoặc thêm lớp, kiểm xem bản phát hành đã nhận đúng config, job đã có worker nhận và truy vấn có chạy trong ngân sách thời gian.

## Config: Chạy smoke test sau khi tạo cache

Ví dụ tên queue lấy từ `REPORT_QUEUE` trong file `.env`. Controller đọc trực tiếp `env('REPORT_QUEUE')`. Khi chưa cache, giá trị đến từ file. Khi chạy với config cache, Laravel bỏ bước nạp `.env` lúc bootstrap. Một biến hệ điều hành vẫn có thể có giá trị, nên lỗi có thể xuất hiện ở máy này và biến mất ở máy khác.

Đọc `env('REPORT_QUEUE', 'reports')` trong `config/reports.php` và dùng `config('reports.queue')` cho cả đường gửi job lẫn kiểm tra deploy. Trong môi trường thử với cấu hình của bản release, chạy `php artisan config:cache` rồi dùng smoke test đi qua endpoint. Xác nhận queue name và connection đầu producer khớp nơi worker đang nghe. Kiểm đầu ra đã chọn, tránh in toàn bộ config hoặc secret.

## Queue: Đo thời gian từ enqueue đến lúc thực thi

Khi dùng connection bất đồng bộ, HTTP thành công chỉ cho biết đã đi qua đường xử lý request. Một canary job với ID cố định cho lần deploy giúp phân biệt ba mốc: enqueue, worker bắt đầu, và báo cáo sẵn sàng. Nếu có mốc đầu mà thiếu mốc hai, kiểm worker, tên queue và tuổi job chờ. Nếu có mốc bắt đầu mà thiếu mốc cuối, xem lỗi, timeout và thử lại của lần chạy đó. Nếu worker vẫn đọc config cũ, kiểm cách restart của tiến trình đang vận hành. Với `queue:work`, `php artisan queue:restart` ghi tín hiệu vào cache. Worker đang kiểm tín hiệu này sẽ thoát sau job hiện tại nếu đọc được cùng cache key. Process manager cần khởi động tiến trình mới.

Ví dụ một hệ thống đặt mục tiêu canary bắt đầu trong **30 giây** và hoàn tất trong **2 phút**. Đây là ngưỡng giả định cho bài kiểm release, cần thay bằng SLO của hệ thống. Với báo cáo nhỏ phải trả ngay kết quả và đã nằm trong ngân sách HTTP, thêm queue buộc client chờ trạng thái và thêm chi phí vận hành worker. Dùng [lifecycle của Laravel Event/Listener](/blogs/architecture/event-driven-laravel) để xem dispatch sau commit và retry của side effect.

## Index: Đo cả truy vấn báo cáo và đường ghi

Giả sử báo cáo đọc bảng `orders`, lọc `account_id` bằng dấu bằng và lọc `created_at` theo một khoảng. `orders(account_id, created_at)` là một index ứng viên. Dùng SQL thực với bindings đại diện cho tài khoản ít và nhiều dữ liệu. So `EXPLAIN` trước/sau, số dòng đọc theo công cụ của engine và p95 trên cùng tập dữ liệu. Đo riêng p95 các thao tác thêm, xóa đơn hoặc cập nhật cột được index trên `orders`, vì các thao tác này có chi phí duy trì index. Nếu worker lưu kết quả xuất vào `report_exports`, đo thao tác ghi kết quả đó riêng để theo dõi thời gian của job. Một bảng nhỏ hoặc query đọc phần lớn bảng có thể vẫn dùng scan. So số đo trước/sau để biết có regression.

Chốt số đo trước thử nghiệm. Chẳng hạn, với mục tiêu p95 truy vấn dưới **200 ms**, thử giữ index nếu truy vấn đạt mục tiêu và p95 ghi vào `orders` vẫn trong ngân sách của luồng xử lý đơn. Ghi phiên bản engine, dữ liệu, phân bố và mức đồng thời. Ngưỡng trong ví dụ là giả định cho bài kiểm release.
