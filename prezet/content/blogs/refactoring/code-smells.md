---
title: "Code Smells: Chẩn đoán trước khi chọn kỹ thuật refactor"
excerpt: "Nhận diện smell theo chi phí thay đổi và dependency thực tế; chọn refactoring có kiểm chứng thay vì áp dụng quy tắc số dòng hay thêm abstraction máy móc."
date: 2026-04-18
category: Refactoring
image: /prezet/img/ogimages/blogs-refactoring-code-smells.webp
tags: [architecture, clean-code, refactoring, legacy-code]
---

Code smell là tín hiệu một cấu trúc có thể làm thay đổi khó hoặc dễ gây lỗi. Nó không phải lỗi runtime và cũng không chứng minh code cần refactor. Cùng một dấu hiệu có thể hợp lý trong DTO, adapter hoặc một module nhỏ; quyết định dựa trên lần thay đổi thật, số caller bị ảnh hưởng, invariant và khả năng kiểm chứng.

## Chẩn đoán theo thay đổi gần nhất

Lấy một yêu cầu vừa hoàn thành và truy vết từ yêu cầu đến các file/module đã sửa. Hỏi:

1. Có nhiều lý do nghiệp vụ độc lập cùng buộc sửa một class không?
2. Logic ở một nơi có đọc sâu dữ liệu của owner khác không?
3. Một quy tắc bị lặp hay một chính sách giống cú pháp nhưng thuộc hai owner khác nhau?
4. Có thể tạo trạng thái không hợp lệ bằng cách truyền primitive tùy ý không?
5. Lớp abstraction có che một dependency thật hay chỉ chuyển tiếp method?
6. Có test/telemetry nào chứng minh chi phí của cấu trúc hiện tại?

Đừng dùng “hơn 300 dòng”, “constructor có 5 dependency” hay “method dài 20 dòng” làm ngưỡng phổ quát. Các số đó có thể giúp tìm nơi xem xét, nhưng không thay thế bằng chứng về thay đổi và ownership.

## Catalog: dấu hiệu, lựa chọn và cái giá

| Smell | Dấu hiệu có thể kiểm tra | Refactoring thường xem xét | Kiểm tra trước khi áp dụng |
| --- | --- | --- | --- |
| **Long Method** | Nhiều khối có invariant/phase riêng, biến tạm đi qua nhiều bước | Extract Method, rồi đặt tên theo decision/phase | Hàm con có contract thật hay chỉ đổi indentation? Giữ thứ tự side effect và transaction |
| **Large Class / God Object** | Nhiều nhóm thay đổi độc lập, test phải dựng nhiều dependency không liên quan | Extract Class theo ownership dữ liệu/policy | Class mới có caller và lifecycle rõ không? Tránh tạo `Manager`/`Service` chỉ vì số dòng |
| **Feature Envy** | Method đọc nhiều state của object khác để ra quyết định | Move Method, domain policy hoặc query/service ở owner phù hợp | Logic có thật sự thuộc entity hay là policy kết hợp nhiều entity/actor? Đừng biến model thành nơi chứa mọi quy tắc |
| **Data Clumps / Long Parameter List** | Cùng nhóm giá trị luôn được truyền, có invariant hoặc đơn vị chung | Value Object/parameter object | Nhóm có nghĩa nghiệp vụ ổn định không? Không gói các tham số không liên quan vào một DTO lớn |
| **Primitive Obsession** | String/int đại diện email, tiền, trạng thái hoặc ID có rule/đơn vị | Value Object/enum | Có invariant cần bảo vệ ở nhiều boundary không? Giữ primitive cho dữ liệu thuần, không có behavior riêng |
| **Data Class** | Class chỉ expose dữ liệu nhưng caller lặp logic diễn giải | Move Method hoặc giữ DTO nếu vai trò là transport | DTO serialization/schema thường phải dumb; chỉ chuyển behavior khi có owner nghiệp vụ rõ |
| **Shotgun Surgery** | Một policy đổi buộc sửa nhiều nơi không cùng trách nhiệm | Gom rule về owner chung hoặc tách module ownership | Nhiều file có thể là các adapter/boundary hợp lệ; đo caller và loại thay đổi trước khi gom |
| **Inappropriate Intimacy** | Hai class truy cập private/internal state của nhau hoặc đổi cùng nhau | Move Method, encapsulate, hoặc tạo contract hẹp | Có invariant phải cập nhật nguyên tử giữa hai owner không? Khi đó facade/transaction boundary có thể phù hợp hơn |
| **Message Chain** | Caller lần qua nhiều object để tự tìm collaborator (`a->b()->c()->d()`) | Hide Delegate, query method hoặc API theo use case | Thêm facade có tạo contract ổn định không, hay chỉ che một lần truy cập rõ ràng? |
| **Middle Man** | Lớp chuyển tiếp hầu hết method mà không thêm policy/lifecycle | Remove Middle Man hoặc làm rõ facade/port | Forwarding có đang bảo vệ boundary/anti-corruption layer không? Nếu có, không xóa chỉ vì ít logic |
| **Parallel Inheritance** | Thêm subclass ở cây A luôn buộc thêm subclass tương ứng ở cây B | Composition/Strategy hoặc gom variation vào một model | Ma trận combination có invariant nào cần kiểm? Một abstraction mới có giảm hay nhân trạng thái? |
| **Temporary Field** | Property chỉ hợp lệ trong vài method/phase, object khác có thể thấy trạng thái thiếu | Parameter object, local variable hoặc type riêng cho phase | Nếu lifecycle là workflow nhiều bước, biểu diễn state rõ thay vì nullable field không giải thích được |
| **Speculative Generality** | Hook/config/abstraction không có caller hoặc yêu cầu hiện tại | Inline/Remove Dead Code | Kiểm reflection, container binding, plugin entry point và consumer ngoài repo trước khi xóa |

## Ví dụ: tách theo policy và side effect

Một controller vừa đọc request, vừa quyết định mức giảm theo hạng thành viên, vừa ghi invoice và gửi email. Tách nguyên trạng thành `InvoiceService` chỉ chuyển khối code sang file khác. Hãy xác định ranh giới:

- Controller/Form Request chịu HTTP parsing/validation và authorization tại entry point.
- `DiscountPolicy` quyết định mức giảm từ customer tier và subtotal; có thể test với bảng đầu vào/đầu ra.
- Use case điều phối transaction lưu invoice/line items và kết quả tính toán.
- Email là side effect sau commit hoặc outbox/queue theo yêu cầu delivery; retry không được tạo invoice thứ hai.

Tách class chỉ khi ranh giới sở hữu rule hoặc lifecycle có ích cho caller/test. Giữ các bước trong một use case nếu transaction phải bao quanh chúng và việc chia lớp làm ranh giới lỗi khó nhìn hơn.

## Ưu tiên smell theo rủi ro

Ưu tiên nơi thường xuyên thay đổi, gây defect, chậm review hoặc làm rollback khó. Không refactor module ổn định chỉ để đạt style đồng nhất. Trước khi đổi, ghi một fixture tối thiểu và một invariant; sau đổi, so output, persistence, event và lỗi. Với code không có test, dùng [characterization testing](/blogs/refactoring/characterization-testing) để ghi nhận hiện trạng rồi tách hiện trạng khỏi behavior mong muốn.

## Chuỗi thao tác an toàn

1. Đổi tên/Extract Method không đổi behavior.
2. Thêm test ở boundary cho invariant và side effect.
3. Di chuyển behavior/data tới owner mới, giữ adapter tương thích nếu cần deploy nhiều phiên bản.
4. Chạy test và kiểm diff theo từng bước; không gộp refactor cấu trúc với thay đổi nghiệp vụ khó phân biệt.
5. Xóa abstraction/dead code sau khi kiểm caller, reflection, config, plugin và telemetry đủ thời gian.

Refactoring nên giảm chi phí thay đổi hoặc rủi ro cụ thể. Nếu sau refactor cần nhiều lớp hơn nhưng không giảm caller bị ảnh hưởng, trạng thái không hợp lệ hay độ khó kiểm chứng, hãy cân nhắc quay lại cấu trúc đơn giản.
