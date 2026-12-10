---
title: "Webhook: Acknowledge receipt, retry và xử lý event đến trễ"
excerpt: "Đặt hợp đồng cho HTTP callback qua ca mất ACK sau commit, event trùng, cập nhật đến sai thứ tự và replay."
date: 2026-04-27
category: architecture
image: /prezet/img/ogimages/blogs-laravel-index.webp
tags: [webhook]
---

Hệ thống kho gửi `shipment.updated` sang đối tác. Bên gửi cần biết từng subscription đã được receiver ghi nhận hay chưa. Trong ví dụ này, hai subscription của cùng tài khoản nhận có thể cùng chuyển một business event, còn shipment chỉ được cập nhật một lần cho event đó. [Notification](/blogs/architecture/notification) quyết định người dùng nào thấy thông báo và qua kênh nào.

## 2xx xác nhận điều gì?

Trong ví dụ này, ACK 2xx có nghĩa receiver đã ghi nhận event bền cho subscription tương ứng. Receiver xác minh chữ ký trên raw body và timestamp, rồi kiểm subscription có quyền với shipment. Khóa unique của inbox gồm tài khoản nhận, sender, subscription và ID event dùng khi giao. Nếu insert trùng đúng payload của event đã lưu, trả cùng loại ACK. Nếu trùng ID khác payload, ghi lỗi contract và xử lý theo quy ước. Gửi ACK sau commit. Worker xử lý từ inbox độc lập với vòng đời HTTP.

Khi worker xử lý, dùng khóa nghiệp vụ chung gồm tài khoản nhận, nguồn sự kiện, shipment ID, loại tác động và business event ID. Khóa này dùng cùng một định danh nguồn qua các subscription, kể cả khi ID dùng để giao khác nhau. Trong một transaction DB, worker thử ghi khóa unique vào bảng tác động đã áp dụng, chỉ cập nhật shipment nếu ghi được khóa mới, rồi đánh dấu inbox đã xử lý. Nếu cập nhật thất bại, rollback cả khóa. Worker gặp khóa đã tồn tại đánh dấu inbox của mình đã xử lý mà giữ nguyên shipment. Nếu còn gọi hệ thống khác, dùng outbox khi cần phục hồi bước phát lệnh và truyền khóa nghiệp vụ hoặc đối soát ở đích.

Ca kiểm dùng hai subscription hợp lệ của cùng tài khoản và hai ID giao khác nhau, cùng mang event nguồn `evt-42` cho shipment `S-8`. Receiver trả hai ACK 2xx và lưu hai hàng inbox. Sau khi xử lý cả hai, kiểm hai hàng đã xử lý, một khóa tác động và đúng một lần ghi lên shipment.

| Ca lỗi | Hành vi và chủ phục hồi |
| --- | --- |
| Receiver commit rồi mất ACK | Sender có thể thử lại cùng ID giao trong subscription với attempt ID mới. Receiver đọc inbox và trả ACK, không tạo mục thứ hai cho subscription đó |
| Receiver quá tải hoặc có lỗi tạm thời | Sender giới hạn theo endpoint, retry có backoff và jitter, xét `Retry-After` theo hợp đồng. Dừng khi hết retry window và hiện mục chờ xử lý |
| Chữ ký sai, đăng ký bị thu hồi hoặc payload không hỗ trợ | Phân loại lỗi theo contract thay vì retry mọi 4xx. Chủ tích hợp sửa cấu hình hoặc schema trước khi replay |
| Receiver ACK rồi worker không làm xong | Receiver chịu trách nhiệm backlog, failed job và đối soát. Sender đã hoàn thành giao nhận theo ACK của ví dụ |
| Event revision 12 đến trước 11 | Với snapshot đầy đủ, cập nhật có điều kiện theo revision và bỏ 11 khi state đã ở 12. Với phép cộng/trừ hoặc delta phụ thuộc thứ tự, phát hiện gap, đồng bộ từ API nguồn hoặc đọc lại đoạn thiếu |

Retry hữu hạn nghĩa là có event hết hạn dù chưa từng được receiver lưu. Đo tuổi event chưa ACK, số attempt mỗi endpoint và tuổi event đã ACK chưa áp dụng. Giữ cả khóa inbox lẫn khóa tác động đủ lâu cho phạm vi retry và replay đã hứa. Xác minh quy tắc chữ ký, timestamp, rotation, ordering và mã phản hồi theo từng provider. Quyền redrive thuộc chủ tích hợp và cần giữ nguyên định danh nguồn của business event.

## Khi polling phù hợp hơn

Nếu bên nhận chịu chậm vài phút và có API đồng bộ theo cursor với lịch sử đủ dài, polling định kỳ có thể giảm trách nhiệm callback công khai và retry theo từng endpoint. Khi callback cần phản hồi gần như ngay, chốt riêng latency ACK và freshness của tác động sau ACK.
