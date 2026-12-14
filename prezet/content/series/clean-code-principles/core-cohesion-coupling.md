---
title: "Cohesion và Coupling – Thiết kế module gắn kết, phụ thuộc có chủ đích"
excerpt: "Phân tích cohesion và coupling ở cấp function, class và module; cách xác định boundary theo biến động, kiểm soát dependency direction và đo trade-off trong PHP/Laravel."
category: Clean Code Principles
date: 2026-12-14
order: 13
image: /prezet/img/ogimages/series-clean-code-principles-core-cohesion-coupling.webp
---

Cohesion và coupling thường được dạy như hai khẩu hiệu: “cohesion cao, coupling thấp”. Để dùng được trong thiết kế thật, cần trả lời cụ thể: những phần nào thay đổi cùng nhau, module nào biết chi tiết của module khác, dependency đi theo hướng nào, và chi phí thay đổi đang xuất hiện ở đâu?

Cohesion mô tả mức độ các trách nhiệm bên trong một module cùng phục vụ một mục tiêu có ý nghĩa. Coupling mô tả mức độ một module bị ảnh hưởng bởi contract, lifecycle hoặc quyết định nội bộ của module khác. Mục tiêu không phải loại bỏ mọi dependency — phần mềm cần cộng tác — mà là giữ dependency có chủ đích, ổn định và dễ kiểm chứng.

## 1. Cohesion: nhóm theo lý do nghiệp vụ cùng tiến hóa

Một `PricingPolicy` có thể chứa phép tính subtotal, điều kiện giảm giá và rounding nếu các quy tắc này tạo thành một khái niệm domain nhất quán. Một `CommonHelper` chứa normalize email, resize image, format tiền và gọi API lại có cohesion thấp dù từng method ngắn.

Cách hỏi hữu ích:

- Những method này cùng bảo vệ invariant hoặc hoàn thành use case nào?
- Chúng thường được thay đổi cùng nhau vì một quyết định domain, hay chỉ tình cờ ở gần nhau?
- Client có phải import phần lớn module, hay chỉ một method nhỏ?
- Nếu đổi một rule, có phần nào không liên quan bị buộc phải release/test cùng không?

SRP là một góc nhìn về cohesion ở cấp class: nhóm behavior theo trách nhiệm và nguồn thay đổi. Không suy ra rằng mỗi class chỉ có một method; cohesion phụ thuộc semantics, không phụ thuộc số dòng hoặc số method.

## 2. Coupling: quan tâm cả độ mạnh lẫn chiều phụ thuộc

Dependency qua interface vẫn có coupling — caller còn phụ thuộc contract — nhưng có thể ít phụ thuộc chi tiết hơn dependency vào concrete implementation. Coupling tăng mạnh khi module biết schema nội bộ, thứ tự gọi, loại exception riêng hoặc lifecycle của collaborator khác.

```php
// Coupling vào object graph và persistence details
$total = $order->customer->account->creditLimit;

// Coupling vào capability theo use case
if ($order->customerCanPlaceOrder($order->total())) {
    $order->place();
}
```

Ví dụ thứ hai không tự động tốt hơn: behavior phải nằm ở nơi sở hữu invariant, và method mới không được tạo hidden query hoặc che business policy. Thiết kế cần giữ dependency direction hợp lý: application policy gọi port ổn định; adapter cụ thể phụ thuộc port để cung cấp persistence/API. Interface đặt ở phía cần contract, không phải tạo interface cho từng class.

## 3. PHP/Laravel: tổ chức theo feature và boundary

Một cấu trúc kỹ thuật như `Controllers/Services/Repositories/Helpers` có thể dễ tìm file lúc đầu nhưng không bảo đảm cohesion. Khi một feature cần sửa nhiều thư mục và các thư mục đó đổi cùng nhau, tổ chức theo feature/domain có thể giảm coordination cost:

```text
Orders/
  PlaceOrder.php
  Order.php
  PricingPolicy.php
  OrderRepository.php
  EloquentOrderRepository.php

Payments/
  CapturePayment.php
  PaymentGateway.php
  StripePaymentGateway.php
```

Đây chỉ là một cách bố trí. Với ứng dụng nhỏ, Laravel conventions và một module đơn giản có thể rõ hơn. Không tạo bounded context/module chỉ vì folder mới trông sạch; boundary cần ownership, contract và lý do thay đổi khác nhau.

Controller có thể phụ thuộc request, authorization và application use case; model/aggregate giữ invariant phù hợp; Eloquent adapter thực thi query. Tuy nhiên không có luật rằng mọi business logic phải rời model hoặc mọi query phải đi qua repository. Chọn boundary theo chỗ framework coupling gây cản trở test, thay đổi hoặc bảo vệ rule.

## 4. Coupling giữa module và chi phí thay đổi

Thống kê import/call graph, số consumer của contract, thay đổi cùng nhau qua lịch sử PR và số module cần release là tín hiệu hữu ích hơn việc đếm số dependency đơn lẻ. Metrics như fan-in/fan-out hoặc instability có thể gợi ý nơi cần xem xét, nhưng không đo trực tiếp chất lượng domain boundary.

Dependency cycle giữa module làm thứ tự build/test khó hơn và khiến thay đổi lan hai chiều. Phá cycle bằng cách chuyển contract về phía policy cần dùng, thêm event khi giao tiếp bất đồng bộ thật sự cần, hoặc hợp nhất hai module nếu chúng luôn thay đổi cùng nhau. Event không phải cách né mọi dependency: nó thêm eventual consistency, retry và quan sát khó hơn.

## 5. Trade-off: coupling thấp không phải mục tiêu tuyệt đối

Muốn coupling thấp hơn thường cần thêm interface, mapping, serialization, network hop hoặc orchestration. Một abstraction có thể giảm compile-time coupling nhưng tăng runtime coupling và số failure modes. Chia service thành nhiều process giảm shared release nhưng tăng latency, retry, schema compatibility và vận hành.

Đánh giá bằng change scenario cụ thể: “nếu đổi provider thanh toán, những file/module/test nào phải thay đổi?”, “nếu thay schema, domain rule có đổi theo không?”, “nếu listener lỗi, transaction chính có phải rollback không?”. Một thiết kế tốt giới hạn blast radius mà vẫn giữ flow có thể theo dõi.

## 6. Quy trình refactor có thể kiểm chứng

1. Chọn change gần đây khiến nhiều file cùng sửa; tìm quyết định nghiệp vụ thực sự thay đổi.
2. Liệt kê caller, dữ liệu, side effect và invariant ở boundary hiện tại.
3. Viết characterization/contract tests trước khi chuyển trách nhiệm.
4. Tạo interface hoặc module chỉ khi có contract/use case rõ; chuyển một caller trước.
5. So sánh số nơi phải đổi, query/latency, lỗi và độ khó test sau refactor.
6. Gỡ abstraction cũ khi không còn consumer; tránh giữ hai nguồn chân lý.

## 7. Checklist review

- Trách nhiệm trong module có cùng mục tiêu và thay đổi cùng lý do không?
- Contract public có lộ cấu trúc ORM/vendor/config nội bộ không?
- Dependency direction có đi từ policy sang chi tiết hay ngược lại?
- Có cycle, hidden lookup, shared mutable state hoặc side effect không rõ không?
- Tách boundary có thực sự giảm blast radius, hay chỉ thêm file/điểm gián tiếp?
- Test nào chứng minh contract, và integration nào cần để kiểm tra adapter thật?

## Kết luận

Cohesion giúp quyết định điều gì nên ở cùng nhau; coupling giúp nhìn thấy giá phải trả khi một phần đổi. Thiết kế tốt không tối đa hóa số interface hoặc tối thiểu hóa mọi dependency. Nó gom những thứ cùng thay đổi, tách những quyết định có chủ sở hữu khác nhau, và làm rõ contract để thay đổi có thể được dự đoán và kiểm chứng.
