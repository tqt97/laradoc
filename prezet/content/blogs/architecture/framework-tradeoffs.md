---
title: "Laravel hay PHP thuần? Đo theo workload trước khi chọn"
excerpt: "So một trang quản trị phụ thuộc DB với một worker tốn CPU, kiểm chi phí của framework trên cùng chức năng và điều kiện vận hành."
date: 2026-04-18
category: Architecture
image: /prezet/img/ogimages/blogs-architecture-framework-tradeoffs.webp
tags: [architecture, mindset, system-design]
---

Một trang quản trị chậm khi tìm hóa đơn. Cùng lúc đó, worker tạo thumbnail không xử lý kịp ảnh chờ. Cả hai dùng Laravel, nhưng lựa chọn framework chỉ đáng xem lại nếu mình chỉ ra được thời gian hoặc tài nguyên mà nó thực sự chi phối.

## Tìm nút thắt theo từng workload

**Trang quản trị hóa đơn.** Giữ cùng route, kiểm quyền theo tài khoản, bộ lọc và số bản ghi. Đo thời gian truy vấn, số query và p95 toàn request ở cùng mức tải. Nếu trace chỉ ra phần lớn thời gian nằm trong một query, chạy lại sau khi sửa query plan rồi mới cân nhắc đổi framework. Nếu phiên bản Laravel đạt ngân sách sau khi sửa và team đang vận hành tốt kiểm quyền, migration và log, một bản PHP thuần cần cho thấy lợi ích đủ bù công sức thay thế các phần đó.

**Worker tạo thumbnail.** Dùng tập ảnh cố định, gồm tệp nhỏ, ảnh lớn và tệp lỗi. Đo riêng thời gian lấy job, tải ảnh, giải mã/nén và ghi kết quả. So worker hiện tại với worker PHP tối giản có cùng thư viện xử lý ảnh, số tiến trình, retry và hợp đồng ACK. Nếu CPU tập trung ở bước nén, thử giới hạn kích thước, điều chỉnh cấu hình nén hoặc cấp tài nguyên riêng cho worker rồi đo lại. Nếu phần khởi tạo nhiều lần chiếm tỷ trọng đáng kể, so thêm cách xử lý nhiều job trên mỗi tiến trình. Theo dõi RSS theo số job và cách khôi phục sau job lỗi khi dùng tiến trình sống lâu.

## Thiết kế phép so sánh trước khi viết bản thay thế

- Giữ cố định phiên bản PHP, cấu hình OPcache, runtime, CPU/RAM, dữ liệu, đường I/O và hợp đồng đầu ra. Nếu cần so hai runtime, đo thành một vòng riêng để xác định biến nào tạo chênh lệch.
- Đo riêng lúc khởi động mới và lúc chạy ổn định. Ghi số lượt có kết quả hợp lệ, p95/p99, tỷ lệ lỗi, CPU và RSS. Với worker, ghi thêm tuổi job chờ và số thumbnail hợp lệ mỗi phút.
- Đếm phần team phải tiếp quản, gồm kiểm quyền, cập nhật dependency, deploy, log, retry và rollback. So một lần thay đổi có thật, chẳng hạn thêm bộ lọc hóa đơn mà vẫn giữ phạm vi tài khoản, hoặc phục hồi job ảnh sau khi tiến trình dừng trước ACK.

Ví dụ, nhóm có thể chốt p95 trang hóa đơn dưới 250 ms tại tải mục tiêu và worker xử lý tối thiểu 120 thumbnail hợp lệ mỗi phút với giới hạn RAM đã quy định. Đặt thêm điều kiện cho bản thay thế, chẳng hạn đạt chỉ tiêu trên cùng ngân sách máy khi bản hiện tại vẫn hụt sau sửa nút thắt, và diễn tập rollback thành công. Các ngưỡng này là giả định để chuẩn bị benchmark. Cần ghi phiên bản, cấu hình và số đo của chính workload trước khi kết luận framework ảnh hưởng bao nhiêu.

Gói ổn định nhất để chạy thử song song thường là một worker có hợp đồng job rõ. Cho bản thử xử lý tập job kiểm chứng hoặc ghi vào vùng kết quả riêng. Chuyển một phần tải sau khi đầu ra khớp và có cách đưa job về worker cũ. Việc đặt quy tắc nghiệp vụ trong ứng dụng đã chọn Laravel thuộc [bài về ranh giới với Eloquent](/blogs/architecture/laravel-architect-mindset).
