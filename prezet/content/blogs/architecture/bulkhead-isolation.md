---
title: "Bulkhead Isolation: Giới hạn concurrency và blast radius"
excerpt: "Tách slot, queue và capacity theo dependency để một upstream chậm không chiếm hết tài nguyên của caller; phân biệt bulkhead với quota và circuit breaker."
date: 2026-12-15
category: Architecture
image: /prezet/img/ogimages/blogs-architecture-circuit-breaker-pattern.webp
tags: [architecture, resilience, bulkhead, concurrency, distributed-systems]
---

Một API tổng hợp gọi Orders và Recommendation. Khi Recommendation chậm, các request giữ connection, memory và worker trong lúc chờ; nếu dùng chung pool với Orders, nhánh tùy chọn có thể làm checkout bắt buộc cạn slot. Bulkhead cô lập phần tài nguyên hữu hạn theo dependency, workload hoặc mức ưu tiên để lỗi ở một phía không lan khắp caller.

## Bulkhead bảo vệ tài nguyên nào?

Bulkhead có thể là semaphore giới hạn số lời gọi đang chạy, connection pool riêng, worker pool riêng hoặc queue riêng có capacity hữu hạn. Mục tiêu là giới hạn số request đồng thời và vùng ảnh hưởng. Nó không làm upstream khỏe hơn và không tự quyết định request nào được nhận.

Theo Little’s Law, số permit trung bình đang bị giữ `L = λW`: nếu nhánh nhận 100 request/giây và mỗi call giữ permit trung bình 200 ms, cần khoảng 20 permit trong điều kiện ổn định. Đây không phải capacity an toàn: tail latency, burst, retry và headroom đều ảnh hưởng. Chọn cap bằng load test trên downstream, connection budget và deadline; đo riêng thời gian giữ permit và thời gian chờ queue.

Ví dụ sizing riêng cho hai nhánh: Orders bắt buộc có pool riêng 40 slot, Recommendation tùy chọn có 8 slot và không được mượn slot của Orders. Con số chỉ minh họa ranh giới. Nếu 8 slot Recommendation bận, caller thử lấy slot trong một khoảng ngắn nằm trong deadline còn lại; hết thời gian thì trả trạng thái gợi ý tạm thiếu, còn Orders tiếp tục theo budget riêng. Không giữ permit trong lúc chờ queue nếu thiết kế yêu cầu giới hạn concurrency đang thực thi.

## Khác nhau với rate limit và circuit breaker

| Cơ chế | Giới hạn | Khi nào từ chối/dừng |
|---|---|---|
| Rate limit | Tốc độ hoặc quota request được nhận trong cửa sổ | Đã dùng hết quota; không nhất thiết upstream đang lỗi |
| Bulkhead | Số tác vụ đồng thời hoặc backlog theo pool | Hết slot/queue capacity; bảo vệ tài nguyên caller và dependency |
| Circuit breaker | Lời gọi dựa trên tín hiệu lỗi/latency gần đây | Dependency vượt ngưỡng lỗi; fail-fast trong thời gian phục hồi |
| Timeout/deadline | Thời gian tối đa một request được phép chiếm tài nguyên | Hết budget; phải truyền phần thời gian còn lại xuống call tree |

Các cơ chế bổ sung nhau. Bulkhead chặn cạn slot ngay cả khi breaker chưa mở; breaker ngừng tiếp tục gọi dependency đã lỗi; rate limit admission giảm tốc độ đầu vào. [Rate limiting](/blogs/architecture/rate-limit) không thay concurrency isolation, còn [Circuit Breaker](/blogs/architecture/circuit-breaker-pattern) không thay giới hạn pool.

## Placement, queue và retry

Đặt permit quanh đoạn thật sự sử dụng resource, và luôn release trong `finally` khi thành công, exception hoặc cancellation. Không chờ một queue không giới hạn trước semaphore: hàng đợi chỉ chuyển overload thành latency và memory growth. Nếu cần buffer, đặt queue cap, deadline/expiry cho job, backpressure ở producer và hành vi từ chối rõ khi đầy. Với request interactive, trả lỗi/degraded response sớm thường an toàn hơn giữ hàng chờ vô hạn.

Tách pool theo dependency và mức ưu tiên quan trọng hơn tách theo class nếu các class vẫn chia cùng connection/thread pool. Per-tenant cap có thể ngăn một tenant chiếm hết pool nhưng cần fairness và số lượng key được giới hạn. Local semaphore trên mỗi instance không phải global cap: 8 slot × 10 replica cho phép tối đa 80 lời gọi. Autoscaling làm tổng giới hạn thay đổi; upstream có quota cứng có thể cần quota phân bổ theo instance hoặc coordinator dùng chung.

Retry tiêu thụ slot và làm tăng tải đúng lúc downstream yếu. Chỉ retry lỗi có thể retry, cùng một nơi trong call chain, có backoff/jitter và budget bị chặn bởi deadline. Nếu retry giữ permit trong lúc sleep, slot bị chiếm mà không làm việc; nếu nhả permit, request mới có thể vào và retry sau phải xin slot lại. Với command timeout có kết quả chưa rõ, idempotency và tra cứu trạng thái xử lý correctness; bulkhead không làm command an toàn để gửi lại.

## Fallback, telemetry và kiểm thử

Phân loại nhánh bắt buộc và tùy chọn trước khi cạn pool. Nhánh tùy chọn có thể trả trạng thái thiếu kèm metric; nhánh bắt buộc trả lỗi đã quy ước. Đừng trả dữ liệu cũ nếu freshness hoặc quyền không cho phép. Theo dõi active permits, wait time, reject count, queue depth/age, timeout, upstream latency và mức sử dụng theo pool/tenant. Chỉ nhìn CPU tổng có thể bỏ sót một pool cạn trong khi phần còn lại nhàn.

Kiểm tải burst, upstream tăng latency, upstream treo, queue đầy, worker crash và replica tăng/giảm. Oracle gồm: số call đồng thời không vượt cap đã công bố tại đúng scope; pool độc lập còn phục vụ được; wait không vượt deadline; permit được trả sau lỗi; queue không tăng vô hạn; retry không nhân tải vượt budget. Nếu dependency rẻ, ổn định và không chia tài nguyên nguy hiểm, một timeout cùng pool mặc định có thể đủ; thêm bulkhead chỉ khi có failure domain đáng cô lập và có người vận hành giới hạn đó.
