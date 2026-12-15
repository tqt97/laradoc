---
title: "API Gateway và BFF: Đặt hợp đồng phản hồi ở biên hệ thống"
excerpt: "Theo dõi một request qua gateway và BFF để chọn deadline, dữ liệu bắt buộc và phản hồi khi downstream lỗi."
date: 2026-04-18
category: Architecture
image: /prezet/img/ogimages/blogs-architecture-api-gateway-deep-dive.webp
tags: [architecture, microservices, api-gateway, system-design]
---

Trang chi tiết đơn hàng trên mobile cần trạng thái đơn và gợi ý mua thêm. Khi service gợi ý chậm, người dùng vẫn cần xem được đơn. Hợp đồng của trang phải chỉ rõ dữ liệu bắt buộc và dữ liệu có thể thiếu.

Ingress gateway sở hữu route công khai, xác thực credential và quota theo client. Mobile BFF sở hữu hình dạng phản hồi và mức suy giảm UI chấp nhận được. Orders service kiểm quyền trên từng đơn và sở hữu trạng thái nghiệp vụ. Token đã qua gateway vẫn có thể bị Orders từ chối nếu đơn thuộc tài khoản khác. [Service mesh](/blogs/architecture/api-gateway-mesh-system) quản lý chính sách mạng giữa các workload.

Deadline phân bổ giới hạn thời gian chờ; [bulkhead isolation](/blogs/architecture/bulkhead-isolation) giới hạn số call đồng thời và backlog theo nhánh. Một cơ chế không thay cơ chế kia: timeout ngắn vẫn có thể làm cạn worker nếu fan-out quá lớn, còn pool riêng không ngăn một call đơn lẻ giữ slot quá lâu.

## Một deadline cho cả cây gọi

Giả sử client đợi 2.000 ms và dành 150 ms cho phần xử lý ở biên và gửi phản hồi. Fan-out có tối đa 1.850 ms, còn phải trừ thời gian đã dùng trước khi gọi. Đặt trần minh họa 900 ms cho Orders và 350 ms cho gợi ý, chạy song song sau khi xác định scope tài khoản. Nếu Orders xong ở 260 ms mà gợi ý quá 350 ms, BFF trả 200 với đơn và trạng thái gợi ý tạm thiếu. Danh sách gợi ý rỗng do truy vấn thành công mang ý nghĩa khác. Nếu cần mã vận đơn do Orders trả về để gọi tiếp, bước kế tiếp lấy deadline còn lại tại lúc bắt đầu.

| Tình huống | Hợp đồng và chủ phục hồi |
| --- | --- |
| Nhánh Orders quá deadline | BFF trả lỗi upstream đã quy ước, chẳng hạn 504. Đội Orders xem trace. Tín hiệu hủy chỉ dừng công việc upstream nếu handler xử lý nó |
| Nhánh tùy chọn lỗi | BFF ghi metric phản hồi thiếu dữ liệu bên cạnh HTTP 200. Đội gợi ý theo dõi lỗi theo deadline riêng |
| Client gửi lại lệnh tạo đơn sau timeout | Gateway chuyển tiếp khóa idempotency. Orders đối chiếu khóa và payload rồi trả trạng thái đã lưu. Chỉ retry ở một nơi, trong budget và với thao tác an toàn hoặc đã chống trùng |
| Route sai theo revision | Đội ingress dừng rollout, rollback cấu hình và kiểm tỷ lệ lỗi theo route và revision trên các instance |

Một phản hồi tổng hợp lấy dữ liệu ở nhiều thời điểm. Nếu hai trường cần cùng một invariant nghiệp vụ, lấy chúng từ service sở hữu invariant. Khi freshness ảnh hưởng quyết định của người dùng, hiển thị thời điểm nguồn cập nhật hoặc trả trạng thái chưa xác nhận.

## Khi reverse proxy đã đủ

Nếu có một backend công khai và client đọc một tài nguyên mỗi lần, bắt đầu bằng reverse proxy với TLS, routing và deadline. Trước khi thêm BFF, dựng ba ca gợi ý chậm, Orders chậm và lệnh tạo đơn bị gửi lại. Đo p95 của trang, tỷ lệ thiếu nhánh và số upstream attempts trên mỗi request.
