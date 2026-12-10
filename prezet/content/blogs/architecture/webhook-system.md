---
title: "Webhook: Acknowledge receipt, retry và xử lý event đến trễ"
excerpt: "Đặt hợp đồng cho HTTP callback qua ca mất ACK sau commit, event trùng, cập nhật đến sai thứ tự và replay."
date: 2026-04-27
category: architecture
image: /prezet/img/ogimages/blogs-laravel-index.webp
tags: [webhook]
---

Hệ thống kho gửi `shipment.updated` sang đối tác. Bên gửi cần biết bên nhận đã lưu event hay chưa. Bên nhận cần áp dụng đúng một cập nhật nghiệp vụ dù callback cùng ID tới nhiều lần. [Notification](/blogs/architecture/notification) quyết định người dùng nào thấy thông báo và qua kênh nào.

## 2xx xác nhận điều gì?

Trong ví dụ này, ACK 2xx có nghĩa receiver đã lưu event bền vào inbox. Receiver xác minh chữ ký trên raw body và timestamp theo contract của sender rồi insert với khóa unique gồm sender, scope đăng ký và event ID. Nếu insert trùng đúng payload của event đã lưu, trả cùng loại ACK. Nếu trùng ID khác payload, ghi lỗi contract và xử lý theo quy ước. Gửi ACK sau commit. Worker xử lý từ inbox độc lập với vòng đời HTTP.

Nếu receiver cập nhật cùng một DB, có thể chuyển trạng thái nghiệp vụ và đánh dấu inbox đã xử lý trong cùng transaction. Nếu còn gọi hệ thống khác, dùng outbox khi cần khôi phục bước phát lệnh, và khóa chống trùng hoặc đối soát ở hệ thống đích. Một constraint ở inbox chỉ bảo vệ lần ghi nhận event. Nó không cho biết một side effect ngoài DB đã xong.

| Ca lỗi | Hành vi và chủ phục hồi |
| --- | --- |
| Receiver commit rồi mất ACK | Sender có thể thử lại cùng event ID với attempt ID mới. Receiver đọc inbox và trả ACK, không tạo mục thứ hai |
| Receiver quá tải hoặc có lỗi tạm thời | Sender giới hạn theo endpoint, retry có backoff và jitter, xét `Retry-After` theo hợp đồng. Dừng khi hết retry window và hiện mục chờ xử lý |
| Chữ ký sai, đăng ký bị thu hồi hoặc payload không hỗ trợ | Phân loại lỗi theo contract thay vì retry mọi 4xx. Chủ tích hợp sửa cấu hình hoặc schema trước khi replay |
| Receiver ACK rồi worker không làm xong | Receiver chịu trách nhiệm backlog, failed job và đối soát. Sender đã hoàn thành giao nhận theo ACK của ví dụ |
| Event revision 12 đến trước 11 | Với snapshot đầy đủ, cập nhật có điều kiện theo revision và bỏ 11 khi state đã ở 12. Với phép cộng/trừ hoặc delta phụ thuộc thứ tự, phát hiện gap, đồng bộ từ API nguồn hoặc đọc lại đoạn thiếu |

Retry hữu hạn nghĩa là có event hết hạn dù chưa từng được receiver lưu. Đo tuổi event chưa ACK, số attempt mỗi endpoint và tuổi event đã ACK chưa áp dụng. Giữ dedup state đủ lâu cho retry và replay đã hứa. Xác minh quy tắc chữ ký, timestamp, rotation, ordering và mã phản hồi theo từng provider. Quyền redrive thuộc chủ tích hợp và cần giữ nguyên business event ID.

## Khi polling phù hợp hơn

Nếu bên nhận chịu chậm vài phút và có API đồng bộ theo cursor với lịch sử đủ dài, polling định kỳ có thể giảm trách nhiệm callback công khai và retry theo từng endpoint. Khi callback cần phản hồi gần như ngay, chốt riêng latency ACK và freshness của tác động sau ACK.
