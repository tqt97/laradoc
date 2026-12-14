---
title: "Modular Monolith: Chuyển quyền sở hữu dữ liệu trong cùng ứng dụng"
excerpt: "Dùng Billing và Accounts để thay truy cập bảng trực tiếp bằng hợp đồng giữa module, giữ nguyên dữ liệu và kiểm ranh giới trong CI."
date: 2026-04-18
category: Architecture
image: /prezet/img/ogimages/blogs-architecture-modular-monolith-transition.webp
tags: [architecture, monolith, microservices, refactoring]
---

Trang Accounts hiển thị tổng hóa đơn còn nợ. Controller đang đọc `invoices` trực tiếp. Khi Billing thêm trạng thái `void`, trang vẫn cộng hóa đơn đã hủy. Chuyển model sang `app/Modules/Billing` chỉ đổi chỗ file. Cần đưa phép tính về nơi sở hữu quy tắc rồi chuyển caller qua một hợp đồng có thể kiểm.

## Đặt quyền ghi và công khai dữ liệu cần đọc

- **Billing** sở hữu `invoices`, cập nhật trạng thái và phép tính số dư. Hợp đồng `outstandingBalance(AccountId, Currency)` trả số tiền theo đúng một loại tiền. Billing giữ model và mapper nội bộ.
- **Accounts** sở hữu hồ sơ tài khoản, kiểm quyền của người xem rồi gọi hợp đồng của Billing. Accounts giữ cách hiển thị số tiền và trạng thái lỗi của trang.
- Với báo cáo nhiều tài khoản, thiết kế một query theo lô hoặc read model có tên và người sở hữu. Đo số query để phát hiện gọi tuần tự cho từng tài khoản. Ghi rõ độ mới mà trang cần trước khi dùng read model bất đồng bộ.

Hai module có thể dùng chung DB và cùng bản phát hành. Nếu một quy tắc thực sự cần cập nhật cả hai bên một cách nguyên tử, định nghĩa use case điều phối, đi qua thao tác công khai của từng bên và chạy trên cùng transaction/connection phù hợp. Giữ test rollback. Việc đó cũng ghi lại một phụ thuộc cần giải quyết trước khi tách tiến trình.

## Chuyển từng caller và khóa đường truy cập cũ

1. Tìm chỗ đọc và ghi `invoices`, gồm model calls, query builder, raw SQL, job và báo cáo. Dựng fixture cho tài khoản A có hóa đơn `open` 120.000 VND, `void` 50.000 VND và một hóa đơn USD, cùng một hóa đơn VND của tài khoản B. Kết quả VND của A là 120.000. Ghi sai lệch của query cũ và xác nhận việc loại hóa đơn `void` với người sở hữu nghiệp vụ.
2. Đưa phép tính vào Billing trên schema hiện có, rồi chuyển trang Accounts sang gọi `outstandingBalance()`. Chạy lại fixture ở cấp hợp đồng Billing và cấp trang. Khi cần đổi schema, triển khai theo bước mở rộng, backfill và đối chiếu. Chỉ bỏ đường dữ liệu cũ khi các bản phát hành có thể còn chạy đã ngừng dùng nó và đã diễn tập đường lui.
3. Thêm quy tắc CI cho phụ thuộc giữa module. Cho phép `Accounts` tham chiếu API công khai của `Billing`, từ chối import model nội bộ như `Billing\Internal\Invoice`. Chạy thử cả hai ca để xác nhận rule bắt đúng chỗ. Rule import chưa kiểm được raw SQL. Nếu module có quyền query chung, cần rà caller SQL và có kiểm riêng cho các thao tác ghi mà Billing sở hữu.

Dừng sau khi đưa được toàn bộ caller đang hoạt động về một hợp đồng, fixture bảo vệ đúng số dư và thay schema Billing trong một lần thử không buộc Accounts sửa code. Có thể giữ cấu trúc này lâu dài khi deploy chung vẫn đáp ứng lịch phát hành và tải. Quyết định tách một tiến trình cần thêm bằng chứng về độc lập vận hành và khả năng phục hồi qua lỗi mạng. [Tiêu chí tách dịch vụ](/blogs/architecture/monolith-vs-microservices)
