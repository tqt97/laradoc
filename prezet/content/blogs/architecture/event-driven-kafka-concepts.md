---
title: "Kafka: Consumer group, thứ tự và cách đọc lại event"
excerpt: "Theo dõi hai consumer group và ca crash sau khi ghi dữ liệu để xác định phạm vi ordering, replay và xử lý trùng."
date: 2026-04-18
category: Architecture
image: /prezet/img/ogimages/blogs-architecture-event-driven-kafka-concepts.webp
tags: [architecture, kafka, event-driven, messaging, microservices]
---

Đơn hàng đã xác nhận cần đi tới nhóm đồng bộ kho và nhóm phân tích doanh thu. Hai nhóm có tiến độ riêng và nhóm phân tích cần đọc lại dữ liệu sau khi sửa công thức. Đây là nhu cầu giữ log có thể đọc lại. Một listener Laravel có thể xử lý side effect của ứng dụng mà không cần lưu log dùng chung. [Laravel Event và Queue](/blogs/architecture/event-driven-laravel)

## Đơn vị lưu, đọc và khôi phục

Topic chia thành partition. Offset là vị trí trong một partition. Hai group giữ checkpoint độc lập. Trong một group, phân công partition chia việc giữa các consumer. Nếu group có 4 partition và 6 consumer theo cách phân công thông thường, tối đa 4 consumer có partition của topic đó. Thêm group tạo một lượt đọc độc lập.

Dùng order ID làm key nếu cần đọc các event của một đơn theo log order. Điều kiện là producer dùng cách phân partition nhất quán và các record nằm cùng partition. Khi đổi số partition hoặc partitioner, kiểm lại mapping, kể cả luồng đang chạy. Log order không sửa được thứ tự mà producer tạo sai, và không tạo ordering giữa hai partition. Đọc lại chỉ trong phạm vi record còn được giữ theo retention, compaction và cấu hình topic.

Trace đọc offset bên dưới giả định event đã vào Kafka. Phía ghi có một khoảng hở trước thời điểm đó. Orders có thể commit trạng thái xác nhận rồi dừng trước khi publish. Khi cần phục hồi, ghi outbox với event ID ổn định trong cùng transaction, rồi dùng relay hoặc CDC đọc thay đổi đã commit để publish. Sau ACK từ broker mới tiến checkpoint của relay hoặc connector theo hợp đồng. Nếu đã publish nhưng checkpoint chưa được lưu, event có thể tới lại với cùng ID.

| Trace trên partition P0 | Tác động |
| --- | --- |
| Group kho ghi tác động của offset 41 vào DB, rồi crash trước khi commit checkpoint | Worker thay thế có thể đọc lại 41. Trong cùng transaction DB, ghi event ID vào bảng đã xử lý và cập nhật kho để tránh áp dụng hai lần |
| Group phân tích commit offset 42, vị trí sẽ đọc tiếp | Group kho vẫn khôi phục theo checkpoint của mình |
| Ghi broker timeout hoặc mất ACK | Producer có thể chưa biết record đã được lưu chưa. Dùng retry có giới hạn theo cấu hình và event ID ổn định để consumer xử lý lại an toàn |
| Payload hỏng chặn tiến độ hoặc replay đã qua retention | Consumer owner cách ly event và ghi lý do trước khi bỏ qua nếu hợp đồng cho phép. Nếu thiếu đoạn log, phục hồi từ nguồn dữ liệu có thẩm quyền rồi đối soát |

API có thể xác nhận đơn ở DB trước khi hai group cập nhật view của chúng. Hiển thị trạng thái theo nguồn phù hợp và đo tuổi event chưa xử lý, bên cạnh offset lag. Commit checkpoint sau khi DB commit có thể gây redelivery. Commit trước có thể bỏ mất tác động nếu worker crash. Kafka transactions có phạm vi nhất định với các bước Kafka được cấu hình phù hợp. Ghi DB ngoài Kafka cần contract riêng. Chi tiết durability và replay phụ thuộc broker, producer và consumer đã triển khai. [Kafka documentation](https://kafka.apache.org/documentation/#semantics)

## Khi một queue giao việc đã đủ

Nếu chỉ cần một worker gửi biên nhận và đội có thể phục hồi từ DB, một queue có retry và failed-job workflow thường đủ. Dùng Kafka khi nhiều nhóm thực sự cần tiến độ độc lập và đọc lại dữ liệu còn giữ. [Analytics pipeline](/blogs/architecture/pipeline-system) đi tiếp tới cửa sổ thời gian và tính đúng của kết quả.
