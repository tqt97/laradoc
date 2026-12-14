---
title: "DTO và Action: Một hợp đồng đầu vào cho HTTP và import CSV"
excerpt: "Dùng ca sửa hạn thanh toán để chia validation theo nguồn, giữ một quy tắc ghi chung và quyết định khi nào controller hoặc service hiện có đã đủ."
date: 2026-04-18
category: Architecture
image: /prezet/img/ogimages/blogs-architecture-dto-action-pattern.webp
tags: [architecture, clean-code, laravel, action-pattern, dto]
---

Nhân viên sửa hạn thanh toán từ màn hình quản trị. Kế toán cần sửa hàng loạt từ CSV. Nếu mỗi đầu vào tự viết một câu cập nhật, dòng CSV có thể sửa cả hóa đơn đã chốt hoặc ghi đè chỉnh sửa mới hơn từ màn hình. Trước khi tạo một class Action, chốt dữ liệu nào đi qua hai đầu vào và thao tác nào phải cho cùng một kết quả.

## Parse ở nơi nhận dữ liệu, kiểm quy tắc tại chỗ ghi

HTTP đọc ID và version từ request rồi kiểm quyền của người đăng nhập. Importer đọc cột CSV, ghi lỗi kèm số dòng và xác định quyền từ tài khoản chạy import. Cả hai phải thống nhất ngày theo `YYYY-MM-DD`, từ chối giá trị lịch không tồn tại và chuyển số từ đầu vào sang kiểu đã kiểm. `accountId` đến từ phạm vi đã cấp quyền, ví dụ tenant của job import, nên giá trị cùng tên trong CSV không được dùng để mở rộng quyền.

Trên PHP 8.2 trở lên, một kiểu dữ liệu truyền giữa adapter và luồng ghi có thể trông như sau. Nó mang dữ liệu đã parse. Quy tắc hóa đơn còn được sửa hay không phải dựa trên bản ghi hiện hành.

```php
final readonly class ChangeInvoiceDueDateInput
{
    public function __construct(
        public int $accountId,
        public int $invoiceId,
        public string $dueDate,
        public int $expectedVersion,
    ) {}
}
```

Luồng ghi `ChangeInvoiceDueDate` giới hạn truy vấn trong tài khoản được cấp quyền. Giả sử quy tắc của ví dụ chỉ cho phép sửa hóa đơn `open`. Thao tác cập nhật phải so khớp tài khoản, ID, trạng thái `open` và `expectedVersion` ngay tại DB rồi tăng version. Các luồng khác sửa cùng hóa đơn cũng phải duy trì version. Nếu câu cập nhật tác động 0 dòng, trả kết quả từ chối và để caller tải lại. Chỉ hiện chi tiết hóa đơn trong phạm vi đã cấp quyền. Nếu cần ghi lịch sử cùng thay đổi, ghi bản ghi lịch sử trong cùng transaction sau khi cập nhật đúng một dòng.

| Thử với dữ liệu độc lập | Kỳ vọng ở ranh giới |
| --- | --- |
| Hóa đơn `open`, version 7, ngày hợp lệ qua HTTP hoặc CSV | Cả hai cùng chấp nhận. Ngày mới được ghi, version lên 8. |
| Gửi `2026-02-30` từ hai nguồn | Adapter từ chối trước thao tác ghi. HTTP hiện lỗi trường, importer ghi số dòng và cột lỗi. |
| Hóa đơn đã chốt hoặc request mang version 7 sau khi đã lên 8 | Giữ nguyên dữ liệu. Với hóa đơn đúng phạm vi, ví dụ HTTP trả `409`, importer đánh dấu dòng xung đột. |
| CSV đưa ID hóa đơn ngoài tài khoản được cấp quyền | Không cập nhật hàng nào và không trả thông tin của hóa đơn ngoài phạm vi. |

## Chọn hình thức nhỏ nhất đáp ứng hợp đồng

Một endpoint sửa ghi chú nháp, có validation và kiểm quyền sẵn, có thể giữ update ngay trong controller với một feature test. Một mảng đã validate đủ khi được tạo và tiêu thụ trong cùng adapter. DTO có ích khi nhiều adapter cần thống nhất tên, kiểu và nguồn cấp của các trường. Nếu `InvoiceService` đã sở hữu các thay đổi trạng thái hoặc thời hạn cùng loại, đặt use case ở đó để dùng chung transaction và các quy tắc ghi. Một Action riêng có ích khi sửa hạn thanh toán là use case có hợp đồng rõ và thay đổi độc lập. Xem [tiêu chí chọn Action hay Service](/blogs/architecture/decision-framework) khi ranh giới trách nhiệm chưa rõ.
