---
title: "Laravel Event và Queue: Email sau commit được gửi khi nào?"
excerpt: "Phân biệt listener đồng bộ, listener chạy qua queue và khoảng hở giữa transaction đăng ký, enqueue và gửi email."
date: 2026-04-18
category: Architecture
image: /prezet/img/ogimages/blogs-architecture-event-driven-laravel.webp
tags: [laravel, event-driven, queues, architecture, decoupling]
---

Đăng ký thành công nghĩa là tài khoản và hồ sơ tối thiểu đã commit. Email chào mừng có thể tới sau. Endpoint nên trả kết quả đăng ký theo transaction thay vì biến độ sẵn sàng của dịch vụ email thành điều kiện tạo tài khoản.

## Xác định nơi listener chạy

Listener thông thường chạy khi dispatcher gọi nó. Nếu lỗi không được bắt và listener chạy bên trong transaction hiện tại, lỗi có thể làm transaction rollback. Listener thực hiện `ShouldQueue` được đưa qua queue connection. Với driver `sync`, phần xử lý có thể vẫn chạy trong request. Với driver bất đồng bộ, cần worker đang nghe đúng connection và queue. Tách listener có thể giúp tách trách nhiệm ngay cả khi chưa cần worker.

Nếu event dispatch bên trong transaction và listener cần dữ liệu đã commit, dùng `ShouldQueueAfterCommit` trên queued listener hoặc cấu hình after-commit của connection theo phiên bản Laravel. Sau commit vẫn còn khoảng hở nếu tiến trình dừng trước khi gửi job sang queue ngoài. Nếu yêu cầu phải khôi phục email bị bỏ sót, ghi một intent hoặc outbox trong cùng transaction tạo tài khoản. Worker quét lại các intent còn chờ.

| Ca kiểm | Kết quả và chủ phục hồi |
| --- | --- |
| Transaction rollback | Không gửi email. Đội đăng ký kiểm không có intent đã commit và queued listener after-commit không được enqueue cho ca rollback |
| Commit xong nhưng enqueue lỗi hoặc worker dừng | Tài khoản tồn tại. Email còn chờ. Đội ứng dụng theo dõi tuổi intent và khôi phục từ outbox nếu có yêu cầu giao lại |
| Provider nhận, worker timeout trước khi lưu kết quả | Cùng intent ID đến lại. Một row unique chặn tạo hai intent, còn retry tái sử dụng khóa provider nếu được hỗ trợ hoặc đối soát theo tham chiếu. Nếu không xác định được, chuyển kết quả sang cần đối soát theo chính sách gửi |
| Payload bị từ chối vĩnh viễn | Dừng retry lỗi này. Với lỗi tạm thời, giới hạn attempts và backoff; owner xử lý failed job hoặc intent hết hạn và chạy lại theo cùng ID |

Đặt timeout của job và thời gian queue giữ quyền xử lý theo driver, để lượt chạy mới không đến khi lượt trước vẫn làm việc bình thường. UI phân biệt đã tạo tài khoản với email đã được provider nhận. Queue lag là một khoảng trễ có thể tăng trong lúc thiếu worker. Kiểm riêng thời điểm commit, enqueue, worker bắt đầu và provider ACK.

## Khi gọi trực tiếp dễ hiểu hơn

Các bước bắt buộc để quyết định đăng ký thành công nên nằm trong cùng application service và transaction phù hợp. Với một side effect nền duy nhất, một job có tên rõ ngay sau commit có thể dễ lần trace hơn event với nhiều listener. Chọn event khi nhiều phần của ứng dụng có lý do riêng để phản ứng. [Bài Kafka](/blogs/architecture/event-driven-kafka-concepts) giải thích hợp đồng khác, gồm giữ event log và replay độc lập.
