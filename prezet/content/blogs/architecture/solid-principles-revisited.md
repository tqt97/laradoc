---
title: "SOLID qua một thay đổi nghiệp vụ: Thêm cách giao hàng"
excerpt: "Dùng hợp đồng tính phí giao hàng và một yêu cầu thêm nhà vận chuyển để xem nguyên lý SOLID nào thực sự giảm số nơi phải sửa."
date: 2026-04-18
image: /prezet/img/ogimages/blogs-architecture-solid-principles-revisited.webp
tags: [solid, design-principles, architecture, oop, clean-code]
category: Architecture
---

Checkout đang tính phí cho hai hình thức giao hàng. Tính năng mới thêm một đối tác trả báo giá qua API. Bạn nên bổ sung một nhánh, hay tách một hợp đồng để giữ thay đổi trong phạm vi của đối tác mới? Bắt đầu bằng việc liệt kê caller và những gì chúng đang trông đợi.

## Trước thay đổi: Phí bằng 0 có hai nghĩa

Một storefront và một endpoint báo giá cho nhân viên đều gọi hàm tính phí. Hai cách cũ, lấy tại cửa hàng và giao nội thành, trả một số nguyên tính bằng đồng. Đối tác mới trả “ngoài vùng giao” hoặc có thể timeout. Nếu adapter nén cả hai kết quả thành `0`, màn checkout sẽ hiển thị một phương thức “miễn phí” mà cửa hàng chưa chắc thực hiện được. Nếu mỗi caller đọc trực tiếp mã lỗi của đối tác, lần đổi SDK tiếp theo sẽ lan đến cả hai nơi.

Chốt lại contract dựa trên cách caller dùng kết quả:

| Input hoặc sự cố trong fixture | Kết quả mà cả hai caller cần hiểu |
| --- | --- |
| Lấy tại cửa hàng miễn phí | `Quoted(0)`, được chọn phương thức |
| Đối tác báo 35.000 đồng | `Quoted(35000)`, cùng đơn vị với hai cách cũ |
| Địa chỉ hợp lệ nhưng ngoài vùng giao | `UnsupportedArea`, ẩn hoặc khóa lựa chọn |
| Đối tác timeout, cửa hàng vẫn nhận khách đến lấy | Giao qua đối tác trả `TemporarilyUnavailable`, có thể thử lại. Lấy tại cửa hàng vẫn trả `Quoted(0)` và được chọn |

Các trạng thái trong bảng là contract của ví dụ. Khi đưa vào tích hợp thật, cần đối chiếu mã lỗi, đơn vị tiền và quy tắc làm tròn của API đối tác.

## Sau thay đổi: Chỗ nào phải biết điều gì?

- **SRP — Single Responsibility.** Chính sách báo giá quyết định kết quả có nghĩa gì với checkout. Adapter của đối tác chịu các thay đổi về endpoint, xác thực và format phản hồi. Tương tự, một repository có thể có nhiều thao tác lưu và đọc mà vẫn phục vụ cùng một trách nhiệm. Gửi email thêm một lý do thay đổi thuộc luồng khác.
- **OCP — Open/Closed.** Với các đối tác có cách triển khai khác nhau, giữ việc chọn nhà cung cấp ở một nơi lắp ghép và giữ contract ổn định ở caller. Thêm đối tác có thể đổi registry và thêm adapter. Nếu nghiệp vụ phát sinh một trạng thái mà caller cần hiển thị, thay đổi contract là có chủ đích và client phải được cập nhật.
- **LSP — Liskov Substitution.** Nếu contract nhận địa chỉ đã chuẩn hóa, một adapter yêu cầu caller nhập thêm mã nội bộ của hãng đã siết điều kiện đầu vào. Nếu adapter trả `Quoted(0)` lúc timeout, nó phá cam kết về đầu ra. Chạy cùng bộ ca theo contract cho từng implementation. Fixture riêng của SDK kiểm bước dịch từ lỗi đối tác sang kết quả chung.
- **ISP — Interface Segregation.** Checkout cần lấy báo giá. In nhãn vận chuyển và yêu cầu lấy hàng thuộc bước giao nhận. Khi một caller chỉ dùng báo giá, cho caller phụ thuộc vào năng lực đó sẽ tránh kéo theo các method và lỗi chỉ có sau khi đã đặt đơn.
- **DIP — Dependency Inversion.** Luồng checkout sở hữu contract báo giá theo nghĩa nghiệp vụ. Adapter dịch API đối tác sang contract đó. Dependency Injection là cách truyền dependency cho caller, chẳng hạn qua constructor. Inject trực tiếp một SDK vẫn để kiểu và lỗi của SDK hiện diện trong use case.

## Bài kiểm để chọn mức tách

Đặt một nhánh `match` và một adapter cạnh nhau trên cùng yêu cầu. Ở lần đổi đầu tiên, cả hai phương án có thể phải mở rộng kết quả từ số nguyên sang ba trạng thái. Sau khi contract ổn định, mô phỏng đổi cấu trúc JSON của đối tác hoặc thêm đối tác cùng contract. Chạy lại hai bộ test của caller và ghi số caller, contract và module phải sửa. Mục tiêu của fixture là **0 caller và 0 contract thay đổi** khi chỉ đổi format API.

Chạy riêng ca timeout qua cả storefront và endpoint báo giá cho nhân viên. Ở mỗi caller, kiểm đồng thời hai phương thức: giao qua đối tác có trạng thái `TemporarilyUnavailable`, không có báo giá 0 đồng và không chọn được trong lần này. Lấy tại cửa hàng vẫn có `Quoted(0)`, hiển thị miễn phí và chọn được.

Nếu thay đổi chỉ thêm một mức phí cố định, một nhánh `match` hoặc một dòng trong bảng giá có thể đáp ứng cùng bộ test và dễ đọc hơn. Tạo class cho từng mức phí chỉ để tránh một nhánh sẽ tăng số điểm điều hướng. Khi đang cân nhắc hình thức Service, Action hoặc Interface cho phần thực sự cần tách, xem [cách chọn theo trách nhiệm](/blogs/architecture/decision-framework).
