---
title: "Pipeline nghiệp vụ: Khi nào danh sách bước đáng dùng?"
excerpt: So một service tính báo giá với pipeline cấu hình theo kênh, kiểm thứ tự tính phí và hành vi khi một bước dừng luồng.
date: 2026-04-18
category: Architecture
image: /prezet/img/ogimages/blogs-architecture-pipeline-pattern.webp
tags: [architecture, laravel, middleware, pipeline, design-pattern]
---

Web và kênh đại lý cùng tính báo giá. Ví dụ giả định web được giảm 10.000 đồng trước khi tính phụ phí 10%, còn đại lý có bảng giá riêng và không áp dụng khuyến mãi web. Với một báo giá 100.000 đồng trên web, đổi thứ tự khuyến mãi và phụ phí làm kết quả tăng từ 99.000 lên 100.000 đồng. Thứ tự các bước là một phần của chính sách giá.

## Chọn nơi đọc được thứ tự và kết quả

Với một endpoint chỉ đọc giá đã công bố và kiểm quyền, controller có thể trả kết quả trực tiếp sau khi gọi query có sẵn. Với một quy trình tính giá cố định, dùng service gọi rõ `validate → discount → surcharge`. Người đọc nhìn thấy thứ tự và có thể kiểm toàn bộ phép tính ở một chỗ. Một nhánh chọn giữa hai chính sách ổn định cũng có thể đủ.

Pipeline có ích khi nhiều cấu hình thực sự dùng lại các bước với đầu vào và đầu ra thống nhất. Ví dụ thêm kênh kiosk dùng bước kiểm đơn và tính phụ phí giống web nhưng có danh sách khuyến mãi riêng. Mỗi pipe nhận một `QuoteDraft` rồi gọi bước tiếp theo hoặc trả kết quả từ chối. Cả chuỗi trả một kết quả báo giá hoặc một lý do từ chối theo hợp đồng chung. Chốt thứ tự của từng kênh ở một nơi, quy định field nào đã sẵn sàng trước mỗi bước và kiểm cả tổng tiền cuối. Nếu mỗi bước phải đoán kênh hay trạng thái do bước trước sửa âm thầm, service gọi tường minh sẽ dễ theo dõi hơn.

| Fixture trên cùng báo giá gốc 100.000 đồng | Điều cần thấy |
| --- | --- |
| Web giảm 10.000 đồng rồi tính phụ phí 10% trên số còn lại | 90.000 + 9.000 = 99.000 đồng. |
| Vô tình tính phụ phí trên giá gốc rồi mới giảm | 100.000 đồng. Test thứ tự phải báo sai so với hợp đồng web. |
| Đại lý với cùng giá gốc, có phụ phí và không dùng khuyến mãi web | 110.000 đồng. Cấu hình web không ảnh hưởng kênh đại lý. |
| Dữ liệu bị từ chối ở bước kiểm đơn | Kết quả có lý do từ chối. Các bước tính tiền tiếp theo và đích cuối có 0 lần gọi. |

## Vì sao bước đứng đầu có thể chạy thêm đoạn cuối

Trong `Illuminate\Pipeline\Pipeline::then()` của Laravel dùng ở repo này, `array_reduce` nhận danh sách từ `array_reverse($this->pipes())` và khởi đầu bằng closure đích. Với `[A, B]`, Laravel bọc B quanh đích rồi bọc A quanh B. Nếu cả hai gọi `$next`, trace là `A vào → B vào → đích → B ra → A ra`. Nếu B trả kết quả ngay, đích không chạy. A vẫn thực hiện đoạn sau `$next` nếu nhận được kết quả bình thường. Bài [Laravel Pipeline](/blogs/laravel/pipeline-pattern) đi sâu vào API và middleware của framework.

Giữ phép tính báo giá có thể chạy lại trên cùng dữ liệu. Nếu bước tiếp theo cần giữ tồn kho, gọi cổng thanh toán hoặc thử lại qua nhiều lần chạy, dùng một use case công khai trạng thái, ranh giới transaction và cách xử lý kết quả chưa xác định. Khi đó việc ghi thêm một pipe vào danh sách có thể che khuất chi phí và ý nghĩa của thao tác ghi.
