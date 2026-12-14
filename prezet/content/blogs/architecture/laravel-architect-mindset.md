---
title: "Laravel: Khi nào nên tách quy tắc nghiệp vụ khỏi Eloquent?"
excerpt: "So một màn chỉnh nhãn với quy tắc hoàn tiền dùng chung giữa HTTP và tác vụ nhập liệu để chọn mức cô lập vừa đủ."
date: 2026-04-18
category: Architecture
image: /prezet/img/ogimages/blogs-architecture-laravel-architect-mindset.webp
tags: [architecture, laravel, eloquent, value-object]
---

Trong một ứng dụng đã chọn Laravel, bạn đang review hai thay đổi. Màn quản trị sửa nhãn hiển thị của danh mục. Luồng hoàn tiền phải áp dụng cùng giới hạn cho một yêu cầu HTTP và một file nhập tay từ bộ phận vận hành. Chỗ nào dùng Eloquent trực tiếp, chỗ nào cần một quy tắc riêng có thể kiểm ngoài framework?

## Một cập nhật quản trị có một đường vào

Endpoint kiểm tra quyền, xác thực chiều dài nhãn, cập nhật model và trả redirect. Nếu thay đổi duy nhất là cho phép nhãn dài 80 thay vì 60 ký tự, xem field validation, giới hạn lưu trữ và các feature test liên quan. Một repository mà method duy nhất gọi lại `$category->save()` thêm một bước truy vết. Repository cũng không tự làm test tốt hơn nếu hành vi cần chứng minh là validation, quyền và bản ghi thực sự được lưu.

## Khi HTTP và import hiểu cùng một quy tắc khác nhau

Giả sử hệ thống lưu tiền bằng số nguyên ở đơn vị nhỏ nhất. Hoàn tiền cho một khoản phải dương, cùng đơn vị tiền tệ và không vượt phần còn có thể hoàn. Controller kiểm giới hạn nhưng tác vụ import gọi Eloquent trực tiếp. Khoản đã thu 10.000, đã hoàn 7.000, yêu cầu 4.000 bị HTTP từ chối nhưng có thể lọt qua import.

Bước đầu là dùng chung một quy tắc tính số còn có thể hoàn từ hai đường vào. Số đó bằng **số đã thu − số đã hoàn thành công − tổng số tiền đang giữ cho yêu cầu `pending`**. Bất biến cho từng khoản thu và mã tiền tệ là **số đã hoàn thành công + tổng số tiền đang giữ không vượt số đã thu**. Có thể biểu diễn số tiền bằng `Amount` để mã tiền tệ và số nguyên đi cùng nhau tại điểm gọi. `declare(strict_types=1)` giúp phát hiện một số trường hợp ép kiểu ở lời gọi PHP. Việc chuẩn hóa dữ liệu form và CSV, kiểm tiền tệ và kiểm giá trị dương vẫn thuộc trách nhiệm của ứng dụng.

Khi ứng dụng chấp nhận một yêu cầu hoàn ở trạng thái `pending`, kiểm hạn mức, giữ số tiền và ghi yêu cầu trong **cùng một transaction**. Có thể khóa bản ghi tổng hợp rồi tính lại dưới khóa, hoặc cập nhật có điều kiện trên bản ghi tổng hợp trước khi ghi yêu cầu. Nếu ghi yêu cầu thất bại, khoản giữ cũng rollback. Khi xác nhận hoàn thành công, chuyển khoản giữ sang số đã hoàn trong cùng transaction. Khi xác nhận thất bại, giải phóng khoản giữ. Timeout chưa rõ kết quả vẫn giữ tiền cho đến khi đối soát có kết quả. Nếu biểu diễn bằng `Amount`, phép kiểm tích hợp cần bao phủ cả mapping đơn vị từ DB và các đường import.

## So kết quả trước khi thêm lớp

Chạy từng ca độc lập qua HTTP và import. Với phần còn lại 3.000, cả hai đường vào phải chấp nhận 3.000, từ chối 3.001 và từ chối sai mã tiền tệ. Thêm hai ca cho A và B, mỗi yêu cầu 3.000 trên cùng khoản đã thu 10.000 và đã hoàn thành công 7.000:

- A và B đều đọc được 3.000 trước khi ghi. Chỉ một yêu cầu được chấp nhận và giữ tiền.
- A đã commit và vẫn `pending` khi B bắt đầu kiểm tra. Số đã hoàn thành công vẫn là 7.000, số đang giữ là 3.000 và phần còn lại là **0**. B bị từ chối vì không đủ hạn mức, không tạo yêu cầu `pending` thứ hai. Phần còn lại vẫn là **0**.

Sau đó đổi giới hạn và đếm số nơi định nghĩa phải sửa. Mục tiêu là **1 quy tắc dùng chung**. Nếu vẫn có một entry point và quy tắc chỉ kiểm độ dài một field, đo bằng số bước từ request đến nơi kiểm và test feature cần chạy. Phương án Eloquent trực tiếp có thể đầy đủ với ít bước hơn.

Ví dụ này chỉ xét việc bố trí quy tắc trong Laravel. Xem [chi phí chọn framework theo workload](/blogs/architecture/framework-tradeoffs) khi quyết định nằm ở runtime hoặc framework, và [ranh giới ports/adapters](/blogs/architecture/clean-architecture-basics) khi có thêm dependency cần cô lập.
