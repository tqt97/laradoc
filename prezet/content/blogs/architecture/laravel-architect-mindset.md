---
title: "Laravel: Khi nào nên tách quy tắc nghiệp vụ khỏi Eloquent?"
excerpt: So một màn chỉnh nhãn với quy tắc hoàn tiền dùng chung giữa HTTP và tác vụ nhập liệu để chọn mức cô lập vừa đủ.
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

Bước đầu là gom phần tính đã hoàn và phép chọn giới hạn về cùng một quy tắc dùng từ hai đường vào. Có thể biểu diễn số tiền bằng `Amount` nếu việc đó buộc mã tiền tệ và số nguyên đi cùng nhau ở các điểm gọi. Giới hạn hoàn vẫn là quy tắc của một yêu cầu hoàn cụ thể, vì nó còn phụ thuộc số đã thu, số đã hoàn và trạng thái đơn. `declare(strict_types=1)` giúp phát hiện một số trường hợp ép kiểu ở lời gọi PHP. Việc chuẩn hóa dữ liệu form và CSV, kiểm tiền tệ và kiểm giá trị dương vẫn thuộc trách nhiệm của ứng dụng.

Đọc số đã hoàn và ghi yêu cầu mới cần một ranh giới nhất quán. Hai yêu cầu 3.000 có thể cùng nhìn thấy số dư 3.000 và đều qua phép kiểm thuần PHP. Chạy phép kiểm trong thao tác ghi có khóa trên cùng bản ghi tổng hợp, hoặc dùng cập nhật có điều kiện phù hợp với schema. Nếu biểu diễn bằng `Amount`, phép kiểm tích hợp cần bao phủ cả mapping đơn vị từ DB và các đường import.

## So kết quả trước khi thêm lớp

Chạy cùng dữ liệu qua HTTP và import. Với phần còn lại 3.000, cả hai phải chấp nhận 3.000, từ chối 3.001 và từ chối sai mã tiền tệ. Trong ca hai yêu cầu cạnh tranh cùng 3.000, chỉ một yêu cầu được ghi thành công. Đổi giới hạn rồi đếm số nơi định nghĩa phải sửa: mục tiêu là **1 quy tắc dùng chung**. Nếu vẫn có một entry point và quy tắc chỉ kiểm độ dài một field, đo bằng số bước từ request đến nơi kiểm và test feature cần chạy. Phương án Eloquent trực tiếp có thể đầy đủ với ít bước hơn.

Ví dụ này chỉ xét việc bố trí quy tắc trong Laravel. Xem [chi phí chọn framework theo workload](/blogs/architecture/framework-tradeoffs) khi quyết định nằm ở runtime hoặc framework, và [ranh giới ports/adapters](/blogs/architecture/clean-architecture-basics) khi có thêm dependency cần cô lập.
