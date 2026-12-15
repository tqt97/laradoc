---
title: "Circuit Breaker: Khi caller cần ngừng gọi upstream"
excerpt: "Theo dõi cửa sổ lỗi, trạng thái half-open và kết quả fallback bằng một trace có số lần gọi upstream."
date: 2026-04-18
category: Architecture
image: /prezet/img/ogimages/blogs-architecture-circuit-breaker-pattern.webp
tags: [architecture, distributed-systems, reliability, microservices]
---

Checkout gọi dịch vụ báo phí giao hàng. Khi upstream mất phản hồi, mỗi request giữ một slot đến hết timeout. Luồng lấy hàng tại cửa hàng vẫn cần phục vụ. Circuit breaker dùng lịch sử lỗi để từ chối sớm lượt gọi mới đến dependency. [Rate limiter](/blogs/architecture/rate-limit) bảo vệ quota theo lượt nhận kể cả khi dependency đang khỏe; [Bulkhead](/blogs/architecture/bulkhead-isolation) giữ riêng concurrency và backlog theo failure domain.

## Chạy thử theo đồng hồ giả

Trong fixture, mỗi lượt gọi có deadline 150 ms. Breaker lưu riêng theo caller instance. Xét 5 mẫu hoàn tất gần nhất trong 2 giây. Mở breaker nếu có đủ 5 mẫu và ít nhất 4 là timeout hoặc lỗi upstream đã phân loại. “Ngoài vùng giao” là phản hồi nghiệp vụ hợp lệ. Fixture đếm từng attempt và tắt retry.

| Đầu vào | Trạng thái và số lượt gọi thực |
| --- | --- |
| 4 timeout và 1 phản hồi hợp lệ trong cửa sổ | Đã gọi 5 lần. Mở breaker khi ghi nhận mẫu thứ năm |
| Request thứ sáu đến trong 3 giây kể từ lúc mở | Không gọi upstream. Trả phí giao hàng tạm chưa có. Lấy tại cửa hàng vẫn có phí 0 |
| Hết 3 giây và hai request đến cùng lúc | Cấp quyền cho đúng một probe ở half-open. Request còn lại dùng fallback |
| Probe thành công hoặc timeout | Thành công thì đóng và reset cửa sổ. Timeout thì mở lại và đặt lại thời gian chờ |

Bảo vệ quyền probe bằng chuyển trạng thái nguyên tử trong instance. Nếu các instance mở gần nhau, mỗi instance vẫn có thể probe. Phân tán thời điểm tới hạn hoặc cấp quota tổng nếu upstream khó chịu được nhiều probe. Tách scope theo route hoặc dependency để một lỗi cục bộ tránh làm mất cả nhóm lượt gọi vốn thành công.

Caller sở hữu deadline, giới hạn đồng thời và fallback. Upstream owner xử lý nguyên nhân. Sau khi mở lại, xem số slot chờ, tỷ lệ fail-fast và số probe. Nếu có retry, chỉ thử lại trong budget với thao tác an toàn hoặc có khóa chống trùng, dùng backoff có jitter khi lịch chạy cho phép. Với lệnh ghi đã timeout, đọc trạng thái theo ID nghiệp vụ để xử lý kết quả chưa rõ.

## Khi deadline và giới hạn đồng thời đã đủ

Một dependency ít lưu lượng có thể chỉ cần timeout ngắn và tách slot của nó khỏi phần còn lại. Thêm breaker khi trace cho thấy chuỗi timeout liên tiếp chiếm slot và caller có phản hồi fail-fast hữu ích. Giá của ngưỡng quá nhạy là bỏ cả lượt gọi đáng lẽ thành công.
