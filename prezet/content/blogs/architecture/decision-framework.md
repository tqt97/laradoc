---
title: "Decision Framework: Khi nào dùng Service, Action, Trait, Interface?"
excerpt: "Dùng ca CapturePayment và một endpoint CRUD để xác định chỗ nên tách Action, đặt interface và giữ code trực tiếp trong Laravel."
date: 2026-04-18
category: Architecture
image: /prezet/img/ogimages/blogs-architecture-decision-framework.webp
tags: [architecture, design-choices, solid, best-practices]
---

Khi cổng thanh toán trả timeout, hệ thống vẫn có thể đã thu tiền. Nếu controller bắt mọi lỗi rồi trả “thanh toán thất bại”, lần thử tiếp theo có thể tạo thêm một lần thu. Hãy bắt đầu từ hành vi cần bảo vệ và lần theo những chỗ chịu ảnh hưởng khi hành vi đó đổi. Tên thư mục hay số lượng method ít giúp trả lời câu hỏi này.

## CapturePayment có hai ranh giới thay đổi

Giả sử cửa hàng chỉ hỗ trợ thu toàn bộ khoản đã được cấp phép, đúng tiền tệ. Nhân viên khởi tạo qua HTTP và worker xử lý lần thử đã lưu. Cả hai gọi cùng một `CapturePayment` concrete class. Action nhận dữ liệu nghiệp vụ đã chuẩn hóa, còn controller xác thực người gọi và chuyển kết quả sang HTTP. Worker dùng cùng kết quả để quyết định đối soát hay kết thúc.

1. **Giữ quyền xử lý.** `CapturePayment` kiểm trạng thái, tiền tệ và số tiền theo bản ghi đã cấp phép. Trong một transaction DB ngắn, nó giữ quyền xử lý trên bản ghi thanh toán và lưu lần thử ở trạng thái `claimed`, gồm payload, idempotency key cố định, `lease_version` và `lease_until`. Request đến sau đọc trạng thái của lần thử hiện tại.
2. **Đánh dấu trước khi gọi cổng.** Sau commit, tiến trình đang giữ quyền cập nhật `claimed → sending` nếu version vẫn khớp và lease còn đủ cho toàn bộ deadline của lời gọi. Chỉ tiến trình cập nhật được đúng một dòng mới commit bước này rồi gọi `CaptureGateway`. Ví dụ dùng deadline tổng 10 giây cho lời gọi và lease 30 giây, tính theo đồng hồ DB khi kiểm lease.
3. **Ghi kết quả theo version.** Action mở transaction khác, kiểm trạng thái `sending` và version hiện tại trước khi cập nhật lần thử và bản ghi thanh toán. Kết quả rõ ràng chuyển sang `confirmed` hoặc `declined`. Timeout chuyển sang `needs_reconciliation`. Kết quả đến từ version đã bị thay thế được bỏ qua để tiến trình đối soát xử lý.

### Tiếp quản khi lease hết hạn

Một tác vụ định kỳ quét các lần thử `claimed` và `sending` hết lease, ví dụ mỗi 5 giây. Tác vụ đọc các bản ghi đã commit nên vẫn phát hiện lần thử dù tiến trình cũ dừng trước khi gửi job hoặc gọi cổng.

- **Hết lease ở `claimed`.** Worker tiếp quản bằng một lệnh cập nhật có điều kiện theo ID, trạng thái `claimed`, version vừa đọc và `lease_until <= now` theo đồng hồ DB. Lệnh tăng version và cấp lease 30 giây mới trong cùng lần cập nhật. Hai worker có thể đọc cùng bản ghi, nhưng chỉ một worker cập nhật được một dòng. Worker thắng tiếp tục bước `claimed → sending` với payload và idempotency key đã lưu. Tiến trình cũ tỉnh lại sẽ trượt điều kiện version.
- **Hết lease ở `sending`.** Tác vụ quét dùng cùng điều kiện trạng thái, version và thời hạn để tăng version và chuyển sang `needs_reconciliation`. Worker đối soát tra cứu kết quả theo dữ liệu đã lưu. Nếu cần gửi lại, worker phải giành lease mới bằng cập nhật có điều kiện và dùng nguyên payload, idempotency key và phạm vi tài khoản của lần gọi trước. Chỉ gửi lại khi adapter đã xác nhận cổng chống trùng cả với request đang xử lý và key còn hiệu lực trong suốt deadline. Nếu thiếu bảo đảm này, tiếp tục đối soát hoặc chuyển xử lý thủ công. Version chỉ phân quyền ghi trong DB. Cơ chế chống trùng của cổng mới bảo vệ trường hợp request cũ vẫn đang được xử lý ở phía nhà cung cấp.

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

Để thử khoảng trống trước khi gọi cổng, dùng đồng hồ giả và dừng worker A ngay sau commit lưu `cap-42` ở `claimed`, version 1, hết lease tại giây 30. Tại giây 29, lượt quét chưa nhận bản ghi và fake có 0 lần gọi. Tại giây 30, cho B và C cùng thử tiếp quản từ bản ghi version 1 mà cả hai đã đọc. Kỳ vọng đúng một lệnh cập nhật thành công, version lên 2 và lease mới hết tại giây 60. Cho A tiếp tục bước `claimed → sending` bằng version 1 và kiểm tra lệnh bị từ chối. Fake phải nhận đúng một lời gọi từ worker thắng với key `cap-42`, khoản `120000 VND` và payload ban đầu. Khi fake trả `Confirmed`, kiểm tra lần thử và khoản thanh toán cùng được ghi nhận thành công.

Đổi SDK hoặc cách biểu diễn timeout thì sửa adapter và test tích hợp với nhà cung cấp. Đổi chính sách để cho phép thu một phần thì phải sửa Action, trạng thái lưu và kỳ vọng của caller. Fake kiểm được quyết định của use case. Khả năng chống gửi trùng của cổng và tranh chấp giữa hai transaction cần test riêng ở adapter và DB.

## Khi nào để code ở nguyên chỗ

Ví dụ trang quản trị đổi tên hiển thị của một nhãn. Nếu chỉ có một endpoint, Form Request đã validate, policy đã kiểm quyền và thao tác chỉ cập nhật một bản ghi, giữ lệnh cập nhật Eloquent trong controller. Một feature test kiểm được phản hồi và tên lưu vào DB. Việc thêm `RenameLabelAction` bọc đúng lệnh đó chưa tạo ranh giới kiểm thử hay thay đổi có ích.

Nếu import CSV cần dùng cùng quy tắc đổi tên, tách quy tắc vào một use case để HTTP và trình import cùng gọi. Kiểm tra cả hai đầu vào với cùng một tên không hợp lệ.

Nếu endpoint chỉ có một caller nhưng yêu cầu thêm lịch sử đổi tên, ghi tên mới và bản ghi lịch sử trong cùng một transaction. Kiểm tra lỗi khi ghi lịch sử khiến tên cũ được giữ nguyên. Đây là thay đổi về tính nhất quán của dữ liệu. Có thể giữ transaction trong luồng hiện tại khi thao tác vẫn dễ đọc và dễ kiểm thử.

Nếu `UserService` chứa đăng ký, reset mật khẩu và export, hãy xem từng thao tác theo quyền truy cập, dữ liệu và transaction mà nó sở hữu. Các thao tác thay đổi độc lập có thể dùng các lớp riêng dù mỗi thao tác chỉ vài dòng.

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
