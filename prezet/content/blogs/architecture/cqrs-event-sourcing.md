---
title: "CQRS và Event Sourcing: Tách mô hình đọc đến đâu?"
excerpt: "Dùng màn hình lịch sử thanh toán để chọn giữa truy vấn trực tiếp, projection và event store, rồi kiểm độ trễ và khả năng dựng lại dữ liệu."
date: 2026-04-18
category: Architecture
image: /prezet/img/ogimages/blogs-architecture-cqrs-event-sourcing.webp
tags: [architecture, cqrs, event-sourcing, system-design, scalability, audit-log]
---

Trang lịch sử thanh toán cần lọc theo tài khoản, tiền tệ và thời gian. Lệnh `CapturePayment` cần đọc trạng thái đủ mới để quyết định có thể thu tiền. Trang lịch sử có thể chậm vài giây nếu giao diện báo đang cập nhật. Hai yêu cầu này dẫn đến hai mô hình khác nhau. Quyết định gọi cổng và đối soát vẫn thuộc [hợp đồng CapturePayment](/blogs/architecture/decision-framework).

## Nâng cấp từng bước từ truy vấn trực tiếp

| Chọn | Điều kiện để dừng hoặc đi tiếp |
| --- | --- |
| Giữ bảng trạng thái và bảng audit | Lọc theo tài khoản có index, phân trang và trả đúng trường cần dùng. Ghi audit cùng transaction nếu chỉ cần lịch sử thao tác. Dừng ở đây nếu p95 màn hình đạt mục tiêu và đọc lịch sử không làm tăng thời gian ghi. |
| Tách mô hình đọc/ghi trong cùng DB | Luồng ghi kiểm quy tắc thanh toán, còn query service trả dữ liệu theo dạng màn hình. Hai mô hình có thể đọc cùng bảng. Cân nhắc projection cập nhật cùng transaction nếu cần kết quả mới ngay và phép ghi thêm vẫn nằm trong ngân sách của luồng ghi. |
| Dùng projection bất đồng bộ | Query vẫn gây tranh tài nguyên ở tải mục tiêu sau khi sửa query plan, hoặc phép tổng hợp quá đắt để làm khi ghi. Chốt độ trễ chấp nhận được, cách đọc sau ghi và cách quay lại truy vấn cũ trước khi chuyển traffic. |

Đo trên cùng tập lịch sử, bộ lọc, kích thước trang và tỷ lệ đọc/ghi. Ví dụ đặt mục tiêu p95 màn hình dưới 250 ms, độ trễ projection p99 dưới 3 giây và không làm p95 của lệnh thu vượt ngân sách đã chốt. Đây là ngưỡng thiết kế minh họa. Với trang vừa thực hiện lệnh, ưu tiên kết quả command đã lưu theo thẩm quyền hiện có. Nếu lệnh trả `needs_reconciliation`, giao diện vẫn hiện đang đối soát. Với một thay đổi đã commit ở revision 42, query có watermark 41 cần báo đang cập nhật hoặc đọc đúng giao dịch từ nguồn ghi sau khi kiểm quyền. Khi projection bắt kịp, lần đọc tiếp theo có thể dùng kết quả tổng hợp.

## Chạy thử projection trước khi chuyển lượt đọc

Giữ bảng thanh toán là nguồn dữ liệu gốc. Ghi thay đổi và intent xuất event trong cùng transaction. Mỗi event mang ID ổn định và revision liên tiếp trong luồng sự kiện của khoản thanh toán. Ở projection, lưu dữ liệu đã tính cùng checkpoint của khoản thanh toán trong một transaction. Nếu nhiều worker có thể xử lý cùng một khoản, kiểm checkpoint bằng khóa hoặc cập nhật có điều kiện trong transaction đó. Chỉ xác nhận nhận event sau commit. Nếu tổng hợp theo ngày, khóa nhóm cần chứa cả tài khoản và tiền tệ để tránh cộng chung các đơn vị tiền.

| Lượt giao cho khoản `p-42` | Kết quả kỳ vọng |
| --- | --- |
| Từ revision 41, nhận 42 `CaptureConfirmed(120000 VND)` | Ghi tổng đã thu 120.000 VND và checkpoint 42. |
| Tiến trình dừng sau commit, nhận lại chính event 42 | Tổng vẫn 120.000 VND, checkpoint vẫn 42. Cùng revision với payload khác cần báo bất nhất để điều tra. |
| Nhận 44 khi checkpoint vẫn 42 | Giữ kết quả và đánh dấu thiếu 43. Phục hồi dải còn thiếu từ nguồn có retention trước khi áp dụng 44. |

Để chạy song song, tạo projection mới từ snapshot nhất quán và lưu vị trí bắt đầu đọc tiếp từ change log tương ứng. Kiểm snapshot đã bao gồm gì và kiểm phép đọc bù không bỏ sót ghi phát sinh. So số dòng, số tiền theo tài khoản/tiền tệ và revision tại cùng mốc dữ liệu. Chỉ chuyển lượt đọc khi kết quả khớp và độ trễ đạt mục tiêu qua một chu kỳ tải đại diện. Nếu độ trễ hoặc sai lệch vượt ngưỡng, đưa trang lịch sử về query cũ. Luồng ghi giữ nguyên trong quá trình này.

## Khi nào đổi nguồn dữ liệu sang Event Sourcing?

CQRS tách mô hình đọc và ghi. Event Sourcing chọn chuỗi event nghiệp vụ làm dữ liệu gốc để dựng state. Cân nhắc quyết định thứ hai khi hệ thống thực sự cần dựng trạng thái tại một revision hoặc áp dụng một phép chiếu mới trên lịch sử đã giữ. Nếu chỉ cần biết ai đổi trạng thái và lúc nào, bảng trạng thái và audit transaction thường đáp ứng được với ít việc vận hành hơn.

Trước khi đổi nguồn ghi, thử dựng lại một khoản từ event cũ đến mới bằng code hiện tại. Kiểm ghi với expected revision để hai command không cùng append dựa trên một state cũ. Chốt cách đọc schema cũ, giới hạn retention, chính sách dữ liệu nhạy cảm và thời gian rebuild. Replay dùng để dựng dữ liệu, qua một đường thực thi tách khỏi các side effect như gọi cổng thanh toán. Khi nguồn cũ chỉ còn trạng thái cuối, dùng mốc khởi tạo có đối soát và ghi rõ lịch sử nào bắt đầu từ mốc đó. Việc đổi nguồn ghi cần kế hoạch đối soát và phục hồi riêng.
