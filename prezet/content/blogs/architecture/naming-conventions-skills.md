---
title: "Từ báo cáo nhập CSV đến câu lệnh UPDATE: Đặt tên theo điều đã kiểm chứng"
excerpt: "Lần theo một import có dòng hợp lệ nhưng không cập nhật để phân biệt số dòng đọc, số dòng qua kiểm tra và số thay đổi đã commit."
date: 2026-04-18
category: Architecture
image: /prezet/img/ogimages/blogs-architecture-naming-conventions-skills.webp
tags: [architecture, clean-code, debugging, naming]
---

Người vận hành thấy trang import báo “2 đơn đã xử lý”, nhưng chỉ một đơn đổi trạng thái. Trước khi đổi thông báo hoặc sửa SQL, tách ba điều cụm “đã xử lý” đang gộp chung: dòng CSV đã đọc, dòng hợp lệ, và cập nhật thực sự nằm trong một transaction đã commit.

## Dựng lại lỗi với hai dòng và trạng thái DB cố định

Tạo fixture với hai đơn cùng tài khoản. Đơn 41 ở `pending`, đơn 42 đã ở `shipped`. Nhập CSV có yêu cầu chuyển cả hai sang `cancelled`. Cả hai dòng đúng schema. Quy tắc cho phép hủy đơn `pending`, còn đơn đã giao cần báo bỏ qua. Trong fixture mỗi cặp tài khoản và mã đơn xác định tối đa một bản ghi.

Giữ `account_id`, `order_id` và trạng thái mong đợi trong điều kiện UPDATE. Tại chỗ ghi, ghi nhận số dòng hàng dữ liệu DB báo bị tác động. Một UPDATE báo 0 cần xét cùng điều kiện và trạng thái thực tế; với fixture này, đơn 42 không khớp `pending`. Nếu dùng transaction cho cả batch, chỉ ghi nhận tổng “đã commit” sau khi transaction thành công. Ca lỗi ép rollback sau khi xử lý dòng 41 phải để cả hai đơn nguyên trạng.

## Lần từ phản hồi đến ranh giới ghi

Gắn một `import_id` sinh phía server khi tiếp nhận batch. Đưa cùng ID vào context lúc kiểm CSV, lúc thực hiện UPDATE và khi tổng hợp phản hồi. Khi import qua worker, chuyển ID trong payload công việc và gắn lại vào context phía worker. Tra trên kênh log thực tế của môi trường. Chỉ ghi mã đơn trong fixture, điều kiện trạng thái và số đếm cần thiết, tránh đưa nguyên dòng CSV hoặc thông tin cá nhân vào log.

Đây là trace kỳ vọng của fixture, đọc theo thứ tự quan sát:

```text
import=fixture-01 stage=validate rows_read=2 rows_valid=2
import=fixture-01 stage=update order=41 expected=pending affected=1
import=fixture-01 stage=update order=42 expected=pending affected=0
import=fixture-01 stage=commit orders_committed=1
import=fixture-01 stage=response updated=1 skipped=1
```

Nếu log validation chỉ có một dòng hợp lệ, điều tra parser hoặc validator trước. Nếu có hai dòng hợp lệ rồi mất dấu ở bước ghi, trace chưa đủ để kết luận DB lỗi. Xem exception và stack trace theo cùng ID. Nếu chưa có log ở ranh giới cần xem, đặt breakpoint Xdebug trong môi trường local ở bước chọn điều kiện UPDATE hoặc ghi thêm context ngắn hạn. HTTP 200 giúp tìm request tương ứng. Trạng thái DB sau commit mới xác nhận việc cập nhật.

## Đổi tên ở nơi số đếm đi qua ranh giới

`$processedOrders` dễ bị đọc thành số bản ghi đã ghi. Ở parser dùng `$rowsRead` và `$validRows`. Ở kết quả trả ra người vận hành dùng `$ordersCommitted` và `$ordersSkipped` với nghĩa đã chốt trong fixture. Nếu cùng một lệnh thử chạy hai lần, log lần hai cần có ID riêng để đếm đúng lần thực thi. Tên chỉ có nghĩa khi được gán tại ranh giới tương ứng.

Tiêu chí chấp nhận là **2 đọc, 2 hợp lệ, 1 commit, 1 bỏ qua** và chỉ đơn 41 đổi trạng thái. Ca rollback phải có **0 commit**. Mục tiêu của correlation ID là tìm đủ các mốc cho một import mà không gom nhầm batch khác. Với script local đọc một file và in kết quả ngay, ID xuyên tiến trình và nhiều dòng log theo từng đơn có thể khiến lỗi khó nhìn hơn; một test fixture và tổng đếm rõ nghĩa thường đủ.
