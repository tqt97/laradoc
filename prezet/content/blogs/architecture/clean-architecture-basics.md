---
title: "Clean Architecture trong Laravel: Tách ranh giới hủy đơn từ đâu?"
excerpt: "Tách một use case hủy đơn theo Dependency Rule, chỉ ra chi phí mapping và kiểm adapter ở ca cập nhật cạnh tranh."
date: 2026-04-18
category: Architecture
image: /prezet/img/ogimages/blogs-architecture-clean-architecture-basics.webp
tags: [architecture, clean-architecture, system-design, solid, laravel]
---

Cả HTTP và công cụ vận hành đều cần hủy lượt lấy hàng đang chờ. Hai luồng hiện kiểm trạng thái trên một Eloquent model rồi gọi `save()`. Bạn muốn kiểm quy tắc hủy một lần và cô lập kiểu dữ liệu của Laravel, nhưng phải giữ đúng hành vi khi dispatch và cancel chạy cạnh tranh. Ranh giới nào đáng tách trước?

## Từ phép đọc rồi ghi đến một hợp đồng cập nhật

Trong fixture, luồng hủy đọc trạng thái `reserved`. Luồng dispatch ghi `dispatched` ngay sau đó. Nếu luồng hủy lưu kết quả từ bản đọc cũ, nó có thể ghi đè trạng thái đã dispatch. Tách code sang một class mới vẫn để nguyên lỗi này nếu adapter tiếp tục đọc và lưu vô điều kiện.

Cho use case nói rõ điều kiện từ phía nghiệp vụ. Ví dụ, một port do use case sở hữu cung cấp thao tác chuyển trạng thái có điều kiện và trả `Applied` hoặc `Conflict` cho hai kết quả của thao tác. Bản ghi thiếu hoặc ngoài phạm vi truy cập có thể được xử lý trước ở một đường vào có authorization thích hợp. Tại đường ghi, adapter vẫn giữ điều kiện scope để phép cập nhật đúng đích. Một adapter SQL có thể hiện thực hóa phép chuyển bằng câu lệnh:

```sql
UPDATE pickups
SET status = 'cancelled', version = version + 1
WHERE account_id = :account_id
  AND id = :id
  AND status = 'reserved'
  AND version = :expected_version;
```

Với định danh duy nhất trong phạm vi tài khoản, một dòng bị cập nhật là thành công; 0 dòng là điều kiện ghi không còn khớp. Luồng dispatch cũng cần chuyển trạng thái có điều kiện trên cùng ràng buộc. Nếu hủy còn ghi lịch sử cùng DB, use case sở hữu yêu cầu “cập nhật và lịch sử cùng thành công”. Adapter có thể thực hiện cả hai trong một transaction rồi mới trả `Applied`. Mô phỏng insert lịch sử thất bại và kiểm trạng thái/version quay về giá trị ban đầu.

## Dependency Rule thể hiện trên kiểu và hướng import

Entity hoặc policy mô tả trạng thái và quy tắc nghiệp vụ. Use case điều phối thao tác hủy và định nghĩa contract cần phía lưu trữ cung cấp. Controller và lệnh vận hành chuyển input sang kiểu use case nhận. Adapter Eloquent hiện thực contract và chịu trách nhiệm dịch cột DB, phiên bản và kết quả ghi. Laravel container có thể bind port với adapter ở chỗ lắp ghép ứng dụng.

Khi use case gọi adapter lúc chạy, chiều gọi đi ra phía DB. Trong mã nguồn, use case tham chiếu contract của chính nó và adapter import contract đó. `Request`, `Model` và `Builder` thuộc phía ngoài ranh giới này. Một class policy có thể tồn tại mà chưa cần port; port hữu ích khi use case bắt đầu cần một thao tác I/O có ý nghĩa riêng cần giữ ổn định.

## Tách dần và kiểm chi phí

1. Chụp hành vi hiện tại bằng feature test cho lượt `reserved` và lượt đã `dispatched`. Sửa ghi có điều kiện ở adapter hiện tại để chặn bản đọc cũ.
2. Nếu HTTP và công cụ vận hành đã lặp quyết định, kéo phần quyết định chung về một use case. Giữ kiểu vào/ra theo những gì hai caller thực sự cần.
3. Khi kiểu lưu trữ bắt đầu lan vào use case hoặc cần kiểm hợp đồng mà không khởi động Laravel, tách port. Giữ fake để kiểm điều phối, thêm test tích hợp cho scope, version, chuyển trạng thái cạnh tranh và rollback của adapter thật.

Mapping thêm các điểm cần kiểm: trạng thái lạ khi đọc DB, kiểu ID, version, lỗi ghi và mã lỗi ở caller. Đếm số caller phải sửa nếu tên cột hoặc format DB đổi. Với hai đường vào trong bài, mục tiêu là **0 caller phải đổi theo tên cột** và một điểm mapping chịu thay đổi đó. Cho hai lệnh dùng cùng một snapshot cũ và chạy bài kiểm tích hợp: chỉ một phép chuyển được ghi. Nếu tính đến adapter DB khác, kiểm lại isolation, khóa, constraint và kiểu dữ liệu trên engine đó trước khi kết luận contract giữ nguyên.

Màn CRUD chỉ sửa nhãn với một đường ghi có thể kiểm quyền, validation và persistence qua một feature test. Thêm port, mapper và một bản model thứ hai cho ca đó làm tăng số vị trí đổi khi thêm một field và đem lại ít bảo vệ cho hành vi đang có.
