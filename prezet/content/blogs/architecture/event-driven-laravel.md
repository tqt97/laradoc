---
title: "Laravel Event và Queue: Email sau commit được gửi khi nào?"
excerpt: "Phân biệt listener đồng bộ, listener chạy qua queue và khoảng hở giữa transaction đăng ký, enqueue và gửi email."
date: 2026-04-18
category: Architecture
image: /prezet/img/ogimages/blogs-architecture-event-driven-laravel.webp
tags: [laravel, event-driven, queues, architecture, decoupling]
---

Tài khoản và hồ sơ tối thiểu có thể đã commit trước khi endpoint gửi phản hồi. Trạng thái email có vòng đời riêng. Hợp đồng HTTP phụ thuộc cách ứng dụng nối bước tạo tài khoản và bước đưa email vào queue.

## Xác định nơi listener chạy

Listener thông thường chạy khi dispatcher gọi nó. Nếu lỗi không được bắt và listener chạy bên trong transaction hiện tại, lỗi có thể làm transaction rollback. Listener thực hiện `ShouldQueue` được đưa qua queue connection. Với driver `sync`, phần xử lý có thể vẫn chạy trong request. Với driver bất đồng bộ, cần worker đang nghe đúng connection và queue. Tách listener có thể giúp tách trách nhiệm ngay cả khi chưa cần worker.

Nếu event dispatch bên trong transaction và listener cần dữ liệu đã commit, dùng `ShouldQueueAfterCommit` trên queued listener hoặc cấu hình after-commit của connection theo phiên bản Laravel. Với queue ngoài, sau commit vẫn có khoảng hở trước khi job được lưu. Có hai cách tổ chức với hai hợp đồng HTTP khác nhau.

- **A. Enqueue trực tiếp sau commit.** Nếu enqueue ném exception và exception thoát ra controller, người dùng có thể nhận HTTP 500 dù tài khoản đã tồn tại. Retry đăng ký dùng cùng khóa idempotency đã lưu trong transaction tạo tài khoản. Cùng khóa và cùng dữ liệu lấy lại kết quả của lần tạo trước, còn cùng khóa với dữ liệu khác bị từ chối. Việc trả lại kết quả tài khoản không tự khôi phục email chưa enqueue. Khi cần khôi phục có hệ thống, dùng intent bền như cách B.
- **B. Lưu intent cùng transaction.** Ghi tài khoản và intent gửi email trong cùng transaction. Endpoint có thể trả 201 với `email_status: pending` sau commit vì request không phụ thuộc vào publish. Relay độc lập quét lại intent chưa publish, thử lại có backoff và cảnh báo khi intent quá hạn. Chỉ đánh dấu đã publish sau ACK của queue. Nếu mất ACK hoặc relay dừng sau ACK, lượt publish tiếp dùng cùng intent ID để worker nhận ra bản trùng.

Với cách B, form giữ nguyên khóa đăng ký cho lần gửi lại. API dùng khóa idempotency trong phạm vi cùng client và thao tác đăng ký. Trong transaction đầu tiên, lưu bản ghi khóa duy nhất cùng dấu vân tay của request đã chuẩn hóa, ID tài khoản, ID intent và phản hồi đã chọn. Nếu nhận lại cùng khóa và cùng dữ liệu, trả lại nguyên HTTP 201 cùng `account_id`, `intent_id` và `email_status: pending` của lần đầu, kể cả khi relay đã tiến triển. Client tra trạng thái hiện tại qua đường đọc trạng thái riêng. Cùng khóa với dữ liệu khác trả HTTP 409. Nếu hai request tranh cùng khóa, chỉ transaction giữ được khóa thực hiện ghi. Request còn lại đọc lại kết quả đã commit của khóa đó. Trả lại phản hồi cũ không tạo thêm tài khoản, intent hay lượt publish.

| Ca kiểm | Kết quả và chủ phục hồi |
| --- | --- |
| Transaction rollback | Không gửi email. Đội đăng ký kiểm không có intent đã commit và queued listener after-commit không được enqueue cho ca rollback |
| A: enqueue trực tiếp ném exception sau commit | HTTP có thể là 500. Tài khoản còn trong DB. Đội đăng ký kiểm retry cùng khóa trả về đúng tài khoản và không tạo hàng thứ hai |
| B: relay không publish được intent đã commit | HTTP 201 với email còn pending theo hợp đồng B. Đội vận hành queue theo dõi tuổi intent và relay thử lại từ bản đã lưu |
| B: gửi form hai lần với cùng khóa và cùng dữ liệu | Cả hai phản hồi đều là 201 pending với cùng account ID và intent ID. Đội đăng ký kiểm DB có đúng một tài khoản và một intent |
| Provider nhận, worker timeout trước khi lưu kết quả | Cùng intent ID đến lại. Một row unique chặn tạo hai intent, còn retry tái sử dụng khóa provider nếu được hỗ trợ hoặc đối soát theo tham chiếu. Nếu không xác định được, chuyển kết quả sang cần đối soát theo chính sách gửi |
| Payload bị từ chối vĩnh viễn | Dừng retry lỗi này. Với lỗi tạm thời, giới hạn attempts và backoff; owner xử lý failed job hoặc intent hết hạn và chạy lại theo cùng ID |

Đặt timeout của job và thời gian queue giữ quyền xử lý theo driver, để lượt chạy mới không đến khi lượt trước vẫn làm việc bình thường. UI phân biệt đã tạo tài khoản với email đã được provider nhận. Queue lag là một khoảng trễ có thể tăng trong lúc thiếu worker. Kiểm riêng thời điểm commit, enqueue, worker bắt đầu và provider ACK.

## Khi gọi trực tiếp dễ hiểu hơn

Các bước bắt buộc để quyết định đăng ký thành công nên nằm trong cùng application service và transaction phù hợp. Với một side effect nền duy nhất, một job có tên rõ ngay sau commit có thể dễ lần trace hơn event với nhiều listener. Chọn event khi nhiều phần của ứng dụng có lý do riêng để phản ứng. [Bài Kafka](/blogs/architecture/event-driven-kafka-concepts) giải thích hợp đồng khác, gồm giữ event log và replay độc lập.
