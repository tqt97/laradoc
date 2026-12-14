---
title: "Monolith hay microservices? Khi nào cần tách một dịch vụ"
excerpt: "So worker dùng chung bản phát hành với dịch vụ triển khai độc lập qua ca xử lý ảnh, có tiêu chí chuyển tải và quay lui."
date: 2026-04-18
category: Architecture
image: /prezet/img/ogimages/blogs-architecture-monolith-vs-microservices.webp
tags: [architecture, microservices, monolith, scalability, system-design, distributed-systems]
---

Người bán tải ảnh lên, sau đó trang sản phẩm đợi thumbnail. Vào giờ cao điểm, nén ảnh làm tăng CPU và chậm cả trang xem sản phẩm. Bạn có thể chuyển việc nén sang worker dùng chung bản phát hành, cấp CPU riêng cho worker, hoặc tách một dịch vụ có thể phát hành độc lập. Ba thay đổi này giải quyết các vấn đề khác nhau.

## Đo xem đang cần cô lập tài nguyên hay bản phát hành

| Điều quan sát được | Thử trong hệ thống hiện tại | Điều kiện cân nhắc tách dịch vụ |
| --- | --- | --- |
| CPU của xử lý ảnh tranh với request đọc sản phẩm | Dùng queue và nhóm worker có CPU, RAM, concurrency riêng. Đo p95 đọc sản phẩm và tuổi job ảnh chờ trong cùng bài thử tải. | Nhu cầu cách ly còn lại vượt khả năng của nhóm worker riêng, chẳng hạn phải chạy trong vùng có quyền truy cập hoặc giới hạn tài nguyên riêng. |
| Sửa thư viện nén ảnh phải chờ lịch phát hành của web | Đo số lần hoãn và lý do. Diễn tập nâng phiên bản worker với hai bản message cùng tồn tại. | Việc phát hành hoặc rollback riêng thường xuyên bị chặn, môi trường chạy worker cần vòng đời riêng và hợp đồng job hoạt động với cả hai bản producer. |
| Một thao tác cần ghi nhất quán vào nhiều phần của dữ liệu | Giữ thao tác ghi trong cùng transaction nếu nó cần bảo vệ một quy tắc chung, và làm rõ module sở hữu phần ghi. | Đã chốt phần nào có thể chờ, phần nào cần đồng bộ, và ai phục hồi khi một bên đã commit còn bên kia lỗi. |

Đặt ngưỡng trước khi thử. Ví dụ p95 trang sản phẩm dưới 200 ms, 99% ảnh hợp lệ có thumbnail trong 60 giây ở tải cao điểm, và có thể đưa lượt xử lý về worker cũ trong 10 phút. Đây là tiêu chí giả định. Chạy cùng tập ảnh và tải web trên bản hiện tại rồi trên nhóm worker riêng. Nếu nhóm riêng đạt các ngưỡng và lịch phát hành chung đáp ứng nhu cầu, tiếp tục vận hành theo cách đó. Dịch vụ riêng cần chứng minh phần lợi ích còn thiếu, cùng đội chịu trách nhiệm deploy, cảnh báo, phục hồi và nâng phiên bản hợp đồng.

## Tách luồng ảnh mà vẫn có đường lui

1. Cho ứng dụng giữ thông tin ảnh và revision mong muốn. Ghi yêu cầu tạo thumbnail bền cùng thay đổi cần xử lý, rồi phát job có `image_id`, `revision` và phiên bản message. Bên xử lý đọc ảnh và ghi output vào vùng do nó quản lý. Khi nhận kết quả, ứng dụng chỉ gắn thumbnail nếu revision vẫn là revision mong muốn.
2. Để dịch vụ mới xử lý một tập job đã chọn và ghi output vào vùng đối chiếu riêng. So kích thước, định dạng và quyền đọc. Khi chuyển canary sang đường thật, định tuyến theo ảnh và dùng cùng hợp đồng revision cho cả hai worker, kể cả khi job được giao lại.
3. Diễn tập dừng dịch vụ giữa lúc xử lý. Trang sản phẩm giữ thumbnail trước đó hoặc hiển thị trạng thái chờ khi chưa có ảnh. Chuyển job mới về worker cũ và đưa các job đang treo về hàng xử lý với cùng ID/revision. Kiểm job tạo ảnh revision 7 xong muộn trong khi revision 8 đã gắn, kết quả 8 vẫn được giữ. Đo thời gian khôi phục và số job phải xử lý tay.

Nếu thay đổi phải bảo vệ một quy tắc xuyên nhiều bên ghi, việc tách sẽ phát sinh thêm trạng thái thất bại cần thiết kế riêng. Xem [ca Saga đặt hàng](/blogs/architecture/saga-pattern-microservices) để phân tích giữ hàng, xác thực thanh toán và bù trừ. Nếu điểm đau nằm ở module gọi tắt qua bảng của nhau trong cùng ứng dụng, có thể xử lý trước ở [ranh giới Modular Monolith](/blogs/architecture/modular-monolith-transition).
