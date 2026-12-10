---
title: "Decision Framework: Khi nào dùng Service, Action, Trait, Interface?"
excerpt: Dùng ca CapturePayment và một endpoint CRUD để xác định chỗ nên tách Action, đặt interface và giữ code trực tiếp trong Laravel.
date: 2026-04-18
category: Architecture
image: /prezet/img/ogimages/blogs-architecture-decision-framework.webp
tags: [architecture, design-choices, solid, best-practices]
---

Khi cổng thanh toán trả timeout, hệ thống vẫn có thể đã thu tiền. Nếu controller bắt mọi lỗi rồi trả “thanh toán thất bại”, lần thử tiếp theo có thể tạo thêm một lần thu. Hãy bắt đầu từ hành vi cần bảo vệ và lần theo những chỗ chịu ảnh hưởng khi hành vi đó đổi. Tên thư mục hay số lượng method ít giúp trả lời câu hỏi này.

## CapturePayment có hai ranh giới thay đổi

Giả sử cửa hàng chỉ hỗ trợ thu toàn bộ khoản đã được cấp phép, đúng tiền tệ. Nhân viên khởi tạo qua HTTP và worker xử lý lần thử đã lưu. Cả hai gọi cùng một `CapturePayment` concrete class. Action nhận dữ liệu nghiệp vụ đã chuẩn hóa, còn controller xác thực người gọi và chuyển kết quả sang HTTP. Worker dùng cùng kết quả để quyết định đối soát hay kết thúc.

1. **Quy tắc của cửa hàng.** `CapturePayment` kiểm trạng thái và số tiền theo bản ghi đã cấp phép. Trong một transaction DB ngắn, nó dùng khóa hàng hoặc cập nhật có điều kiện để dành quyền gửi cho một tiến trình, rồi lưu lần thử với một mã ổn định. Tiến trình đến sau đọc lại lần thử đã lưu và trả trạng thái hiện tại.
2. **Giao tiếp với nhà cung cấp.** Sau commit, Action gọi `CaptureGateway`. Adapter chuyển mã lần thử và dữ liệu tiền sang định dạng của nhà cung cấp, rồi trả kết quả xác nhận, từ chối dứt khoát hoặc chưa xác định. Test use case có thể dùng fake ngay từ nhà cung cấp đầu tiên để mô phỏng ba kết quả này.
3. **Ghi kết quả.** Action ghi trạng thái đã xác nhận trong một transaction DB khác. Nếu timeout hoặc worker dừng sau khi gửi, giữ lần thử ở trạng thái chờ đối soát. Tra cứu qua thông tin đã lưu của nhà cung cấp. Chỉ gửi lại cùng mã lần thử khi adapter đã xác nhận cơ chế chống gửi trùng, thời hạn hiệu lực và yêu cầu giữ nguyên dữ liệu của lần gọi.

Hợp đồng dưới đây chỉ mô tả phần gọi cổng. Action vẫn sở hữu các bước lưu và chuyển trạng thái ở trên.

```php
enum CaptureOutcome
{
    case Confirmed;
    case Declined;
    case Unknown;
}

interface CaptureGateway
{
    public function capture(
        string $authorizationId,
        int $amountMinor,
        string $currency,
        string $attemptId,
    ): CaptureOutcome;
}
```

Mô phỏng một khoản đã cấp phép `120000 VND` với lần thử `cap-42` và kiểm tra cả kết quả lẫn side effect.

| Tình huống thử | Điều cần quan sát |
| --- | --- |
| Người gọi yêu cầu `100000 VND` | Từ chối theo quy tắc thu toàn bộ, fake ghi nhận 0 lần gọi. |
| Fake trả `Confirmed` cho `cap-42` | Lần thử chuyển sang đã thu. Gọi lại sau đó đọc kết quả đã lưu, tổng số lần gọi cổng vẫn là 1. |
| Fake trả `Declined` dứt khoát | Lần thử lưu trạng thái bị từ chối, khoản thanh toán chưa được đánh dấu đã thu. |
| Fake trả `Unknown` | Lần thử chờ đối soát. Request tiếp theo đọc trạng thái chờ và giữ nguyên `cap-42`. |

Đổi SDK hoặc cách biểu diễn timeout thì sửa adapter và test tích hợp với nhà cung cấp. Đổi chính sách để cho phép thu một phần thì phải sửa Action, trạng thái lưu và kỳ vọng của caller. Fake kiểm được quyết định của use case. Khả năng chống gửi trùng của cổng và tranh chấp giữa hai transaction cần test riêng ở adapter và DB.

## Khi nào để code ở nguyên chỗ

Ví dụ trang quản trị đổi tên hiển thị của một nhãn. Nếu chỉ có một endpoint, Form Request đã validate, policy đã kiểm quyền và thao tác chỉ cập nhật một bản ghi, giữ lệnh cập nhật Eloquent trong controller. Một feature test kiểm được phản hồi và tên lưu vào DB. Việc thêm `RenameLabelAction` bọc đúng lệnh đó chưa tạo ranh giới kiểm thử hay thay đổi có ích.

Xem lại lựa chọn khi import CSV cần dùng cùng quy tắc đổi tên hoặc khi cập nhật phải đi cùng bản ghi lịch sử trong một transaction. Lúc đó, tách quy tắc và transaction chung vào use case để hai entry point xử lý nhất quán. Tương tự, nếu `UserService` chứa đăng ký, reset mật khẩu và export, hãy xem từng thao tác theo quyền truy cập, dữ liệu và transaction mà nó sở hữu. Các thao tác thay đổi độc lập có thể dùng các lớp riêng dù mỗi thao tác chỉ vài dòng.

## Chọn cấu trúc theo phần cần giữ ổn định

| Công cụ | Khi nào dùng | Kiểm tra trước khi chọn |
| --- | --- | --- |
| **Action** | Đặt tên cho một use case có đầu vào, kết quả và quy tắc riêng, như `CapturePayment`. | Có test cho hành vi của use case qua entry point phù hợp. `__invoke` là lựa chọn cú pháp. |
| **Service** | Gom nhóm thao tác cùng sở hữu một quy tắc hoặc một tập trạng thái thay đổi cùng nhau. | Xem `capture()` và `refund()` có thật sự dùng chung quy tắc và dữ liệu hay chỉ cùng gọi một SDK. |
| **Interface** | Giữ contract của caller ổn định trước một phụ thuộc thay đổi độc lập hoặc khó điều khiển trong test. | Viết được kỳ vọng của caller bằng kiểu dữ liệu của ứng dụng. Nếu phải giả lập cả chuỗi gọi SDK, ranh giới đang đặt sai chỗ. |
| **Abstract class** | Các lớp con thực sự chia sẻ một vòng đời, với các bước biến thể có chủ đích. | Dùng composition nếu chỉ cần tái sử dụng bước nhỏ hoặc các lớp con thường xuyên phải ghi đè trình tự của lớp cha. |
| **Trait** | Chia sẻ hành vi gắn với host, như `HasApiTokens` hoặc `SoftDeletes` trên model phù hợp. | Kiểm tra host cần những method và dữ liệu nào. Hai trait cùng khai báo một method cần giải quyết xung đột, chẳng hạn chọn implementation bằng `insteadof`. Nếu hành vi cần dependency hoặc test riêng, cân nhắc một collaborator được inject. |
| **Config** | Khai báo tham số triển khai như credential hoặc timeout của nhà cung cấp. | Đọc `env()` trong file config và `config()` ở nơi sử dụng để tương thích config cache. Quy tắc thu đủ hay thu một phần thuộc nghiệp vụ và có test riêng. |
| **Helper** | Dùng cho phép biến đổi nhỏ với đầu vào và kết quả rõ ràng, như format số tiền với tiền tệ và locale truyền vào. | Một helper thuần có thể test trực tiếp. Nếu nó tự đọc request, config hoặc gọi DB, caller sẽ khó chỉ ra dữ liệu nào chi phối kết quả. |
| **Local scope** | Đặt tên cho điều kiện truy vấn tái sử dụng, như lấy các bài đã xuất bản. | Scope nhận và bổ sung query. Việc chuyển trạng thái hay phát sinh side effect nên đi qua chỗ sở hữu nghiệp vụ đó. |
