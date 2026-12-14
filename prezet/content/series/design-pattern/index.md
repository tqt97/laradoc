---
title: "Design Patterns & Architecture"
excerpt: "Tổng hợp các Design Pattern từ cơ bản đến nâng cao, hướng dẫn ứng dụng thực tế trong hệ sinh thái Laravel."
category: Design pattern
date: 2026-04-15
order: 1
image: /prezet/img/ogimages/series-design-pattern-index.webp
---

## 1. Design Pattern là gì?
Design Pattern (mẫu thiết kế) là các giải pháp đã được kiểm chứng cho các vấn đề thường gặp trong lập trình phần mềm. Chúng không phải là mã nguồn cụ thể, mà là các "chiến lược tổ chức code" giúp hệ thống trở nên dễ mở rộng, bảo trì và kiểm thử.

> **Tư duy cốt lõi:** Pattern là công cụ, không phải mục tiêu. Người kiến trúc sư giỏi là người dùng đúng pattern, đúng lúc.

## 2. Phân loại và phạm vi catalog

GoF chia 23 pattern kinh điển thành Creational, Structural và Behavioral. Series này có các pattern GoF cùng một số pattern enterprise/application thường dùng trong PHP; DI, DTO, Repository, Active Record, Data Mapper, Specification, Null Object và Unit of Work không thuộc bộ 23 GoF. “Factory” ở đây là Simple Factory (tên gọi thông dụng), khác Factory Method và Abstract Factory. Phân loại đúng giúp hiểu forces/trade-off thay vì coi mọi class có chữ `Factory` là cùng một pattern:

### 🏗️ Creational Patterns (Khởi tạo)
Tập trung vào cách tạo đối tượng một cách linh hoạt, giấu đi logic khởi tạo phức tạp.

- [Abstract Factory](abstract-factory-pattern): Tạo ra các họ đối tượng liên quan mà không cần chỉ định class cụ thể.
- [Builder](builder-pattern): Lắp ráp đối tượng phức tạp qua từng bước.
- [Factory Method](factory-method-pattern): Ủy quyền việc tạo đối tượng cho các lớp con.
- [Prototype](prototype-pattern): Nhân bản đối tượng bằng cơ chế clone.
- [Singleton](singleton-pattern): Đảm bảo một Class chỉ có duy nhất một thực thể.

### 🧱 Structural Patterns (Cấu trúc)
Tổ chức mối quan hệ giữa các class/object để tạo ra cấu trúc hệ thống linh hoạt.

- [Adapter](adapter-pattern): Bộ chuyển đổi Interface không tương thích.
- [Bridge](bridge-pattern): Tách biệt cấu trúc trừu tượng và triển khai.
- [Composite](composite-pattern): Xử lý cấu trúc cây (Menu, Filesystem).
- [Decorator](decorator-pattern): Thêm hành vi mới mà không dùng kế thừa.
- [Facade](facade-pattern): Giao diện đơn giản hóa cho hệ thống phức tạp.
- [Flyweight](flyweight-pattern): Tối ưu bộ nhớ bằng cách chia sẻ dữ liệu chung.
- [Proxy](proxy-pattern): Người đại diện kiểm soát truy cập đối tượng.

### 🔄 Behavioral Patterns (Hành vi)
Quản lý giao tiếp và luồng xử lý giữa các đối tượng. Series có đủ 11 behavioral patterns trong catalog GoF.

- [Chain of Responsibility](chain-of-responsibility-pattern): Truyền yêu cầu qua chuỗi xử lý (Middleware).
- [Command](command-pattern): Đóng gói yêu cầu thành đối tượng (Artisan, Job Queue).
- [Iterator](iterator-pattern): Duyệt tập hợp dữ liệu chuyên nghiệp (Collection).
- [Mediator](mediator-pattern): Trạm trung chuyển thông tin (Event Dispatcher).
- [Memento](memento-pattern): Cỗ máy thời gian (Undo/Redo).
- [Observer](observer-pattern): Theo dõi thay đổi (Events & Listeners).
- [State](state-pattern): Quản lý trạng thái đối tượng.
- [Strategy](strategy-pattern): Thay đổi thuật toán runtime.
- [Template Method](template-method-pattern): Khung xương quy trình (Base classes).
- [Visitor](visitor-pattern): Tách operation khỏi cấu trúc element ổn định.
- [Interpreter](interpreter-pattern): Biểu diễn và đánh giá grammar nhỏ, hữu hạn.


### 🧩 Enterprise & Application Patterns
Các mẫu dưới đây giải quyết vấn đề ở ranh giới ứng dụng, persistence và modeling; chúng không phải GoF patterns.

- [Active Record](active-record-pattern): Gắn persistence behavior vào object dữ liệu.
- [Dependency Injection](dependency-injection-pattern): Cung cấp dependency rõ ràng qua composition root.
- [DTO](dto-pattern): Định nghĩa contract dữ liệu qua boundary.
- [Factory](factory-pattern): Simple Factory để tập trung lựa chọn/khởi tạo product.
- [Data Mapper](data-mapper-pattern): Chuyển đổi giữa domain object và persistence model.
- [Repository](repository-pattern): Cung cấp collection/query theo ngôn ngữ domain.
- [Service Locator](service-locator-pattern): Tra cứu dependency động; cân nhắc hidden dependency và giới hạn phạm vi.
- [Specification](specification-pattern): Đóng gói predicate nghiệp vụ và composition.
- [Unit of Work](unit-of-work-pattern): Theo dõi object changes và phối hợp flush; khác với transaction.
- [Value Object](value-object-pattern): Mô hình hóa khái niệm bằng value equality và invariant.
- [Outbox](outbox-pattern): Ghi sự kiện cùng transaction DB để relay bền vững.
- [Null Object](null-object-pattern): Cung cấp behavior mặc định khi absence thực sự có nghĩa “no-op”.

---
*Lưu ý: Pattern là tên cho một trade-off, không phải huy hiệu chất lượng. Trước khi áp dụng, ghi rõ biến động nào đang tách, invariant nào được bảo vệ, chi phí abstraction nào thêm vào, và bằng chứng nào cho thấy cấu trúc hiện tại đang gây đau. Nếu một `match`, function thuần hoặc composition đơn giản đáp ứng yêu cầu tốt hơn, hãy giữ giải pháp đó.*
