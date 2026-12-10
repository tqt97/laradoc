---
title: "Notification đa kênh: Ai nhận, gửi lúc nào và trạng thái nào?"
excerpt: "Từ intent tới receipt với fan-out chia lô, kiểm opt-out trước khi gửi và retry theo hạn dùng của từng kênh."
date: 2026-04-27
category: architecture
image: /prezet/img/ogimages/blogs-laravel-index.webp
tags: [notification]
---

Lịch giao hàng đổi. Người dùng cần thấy cập nhật trong ứng dụng, còn push chỉ hữu ích trước khi chuyến giao bắt đầu. Hệ thống phải chọn ai nhận, kênh nào được phép và thời điểm nào nên bỏ lần gửi. [Webhook](/blogs/architecture/webhook-system) dùng để chuyển sự kiện giữa hệ thống và xác nhận nhận dữ liệu qua HTTP. Notification chịu chính sách thông báo cho người dùng.

## Theo dõi một lần đổi lịch

Ghi intent kèm mã thay đổi và thời điểm hết hạn. Nếu intent phải tồn tại cùng thay đổi lịch, ghi vào cùng transaction rồi mở rộng danh sách người nhận theo lô. Chọn rõ đối tượng tại thời điểm đổi lịch hay tại thời điểm xử lý lô. Ví dụ này snapshot người được gán vào chuyến khi đổi lịch, sau đó kiểm opt-out của từng kênh ngay trước khi gửi. Nếu thay đổi lựa chọn sau lúc đã gửi request tới provider, lần gửi đang bay có thể không hủy được. Ghi thời điểm kiểm để hỗ trợ điều tra.

Mỗi delivery có khóa duy nhất gồm intent, người nhận và kênh. In-app có thể commit bản ghi theo khóa này. Với push, phân biệt `pending`, `provider_accepted`, trạng thái chưa rõ và `expired`. Ghi `delivered` chỉ khi có tín hiệu phù hợp từ provider. Người dùng mở hoặc đọc là một mốc riêng.

| Ca lỗi | Hành vi và chủ phục hồi |
| --- | --- |
| Worker gửi, provider nhận nhưng mất ACK | Đội delivery đối chiếu theo provider reference hoặc retry cùng khóa nếu provider hỗ trợ. Nếu chưa rõ, áp dụng policy chấp nhận rủi ro gửi trùng hoặc để intent hết hạn |
| Hai worker nhận cùng intent | Khóa unique chặn tạo hai delivery. Claim có thời hạn và chuyển trạng thái có điều kiện giúp một worker lấy lượt gửi. Nếu lease hết khi lượt gửi cũ còn chạy, vẫn cần chống trùng ở provider hoặc đối soát |
| Push bị 429 hoặc 5xx | Giới hạn theo provider và loại luồng, tôn trọng `Retry-After` nếu có, backoff có jitter và dừng ở thời điểm hết hạn. Đội vận hành theo dõi tuổi hàng đợi và tỷ lệ hết hạn |
| In-app đã có, push hỏng hoặc người dùng opt-out | Giữ bản ghi in-app. Kênh thay thế phải có quyền thông báo phù hợp và đủ giá trị trước hạn. Thiết bị offline không tự động là lý do gửi SMS |

Fan-out on write làm đọc inbox nhẹ, đổi lại cần ghi theo người nhận. Fan-out on read hợp với bulletin chung chỉ cần hiển thị khi mở app. Nếu dùng hai cách, chốt tiêu chí theo kích thước nhóm, read rate và SLO. Giả sử có 30.000 push đến hạn trong 5 phút và provider chỉ chấp nhận 50 mỗi giây. Mức tối đa là 15.000 lượt trong khoảng đó trước retry. Thêm worker không tăng giới hạn provider. Chủ sản phẩm chọn ưu tiên, gom digest hoặc bỏ thông báo đã hết giá trị.

## Khi một kênh đã đủ

Luồng ít người nhận chỉ cần in-app có thể ghi thẳng bản ghi với khóa unique. Email giao dịch nhỏ có thể dùng một queue với failed-job workflow. Trước khi thêm đa kênh, đối chiếu quota, nghĩa của receipt và hỗ trợ idempotency của provider thật.
