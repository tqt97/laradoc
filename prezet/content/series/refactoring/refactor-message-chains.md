---
title: "Refactor Message Chains và Middle Man – Ẩn cấu trúc mà không che domain"
excerpt: "Giảm caller phải biết đường đi nội bộ bằng Tell, query/projection hoặc facade có ý nghĩa; tránh Law of Demeter máy móc và giữ transaction/query semantics."
category: Refactoring
date: 2026-12-14
order: 15
image: /prezet/img/ogimages/series-refactoring-refactor-message-chains.webp
---

Message Chain là caller lần qua nhiều object để lấy dữ liệu/thực hiện hành động (`$order->customer()->address()->country()`). Middle Man là object chủ yếu chuyển tiếp lời gọi mà không thêm policy hoặc boundary có ích. Hai smell thường cùng xuất hiện: thêm middleman có thể che chain nhưng cũng thêm một lớp forwarding không sở hữu behavior.

Law of Demeter là heuristic giảm coupling đến cấu trúc object; không phải lệnh cấm mọi dấu chấm hoặc mọi access lồng nhau. DTO, immutable value object và query projection có thể được đọc theo đường dẫn hợp lý. Vấn đề là caller phụ thuộc vào cấu trúc thay đổi thường xuyên hoặc phải phối hợp behavior qua nhiều owner.

## 1. Phân biệt navigation, query và command

```php
$order->customer()->address()->country()->taxRate();
```

Đoạn này khiến caller biết cấu trúc Order → Customer → Address → Country và nơi tính tax. Trước khi refactor, xác định nhu cầu:

- Chỉ cần dữ liệu để hiển thị/report: query projection/DTO có thể đúng hơn entity traversal.
- Cần áp dụng invariant: gửi command tới owner có khả năng bảo vệ invariant.
- Cần phối hợp nhiều aggregate/provider: application service điều phối; không giả vờ một entity sở hữu toàn bộ workflow.

## 2. Tell, don't ask — nhưng chỉ khi object sở hữu policy

Thay vì lấy nhiều field rồi quyết định bên ngoài, gọi operation domain có tên:

```php
if ($order->canBeCancelledBy($actor)) {
    $order->cancel($actor, $clock->now());
}
```

Điều này chỉ tốt nếu `Order` thực sự sở hữu invariant và `cancel()` xử lý transition nhất quán. Authorization có thể cần policy/service riêng; gửi actor vào entity không tự chứng minh quyền đã được kiểm tra. Tránh method kiểu `order->doEverything()` hoặc entity gọi mail/payment/network bên trong.

## 3. Dùng projection cho read path

Nếu màn hình cần tên người mua, tổng tiền và trạng thái shipping, query service có thể đọc các field cần thiết và trả `OrderSummary` thay vì cấp cho template quyền đi qua toàn bộ ORM graph. Projection giảm N+1 và coupling tới model shape, nhưng phải giữ authorization scope, tenant filter, null behavior và consistency semantics.

```php
final readonly class OrderSummary
{
    public function __construct(
        public int $orderId,
        public string $customerName,
        public int $totalMinor,
        public string $status,
    ) {}
}
```

DTO này là read model, không phải domain aggregate và không nên được dùng để ghi state. Query có thể trả projection trực tiếp; không cần tạo repository abstraction mới nếu một query cụ thể đã đủ rõ.

## 4. Nhận diện Middle Man và xóa forwarding thừa

Một method forwarding có thể giữ compatibility, áp dụng authorization, transaction, metrics, retry hoặc chuyển đổi schema — khi đó nó có trách nhiệm thật. Nếu `A::save()` chỉ gọi `B::save()` mãi mãi, không có contract riêng và không có external caller cần nó, cân nhắc inline/remove layer.

Xóa public forwarding API cần kiểm tra package consumers, container bindings, reflection, route/model binding, queued payloads và worker cũ. Deprecation shim có thể cần tồn tại qua version window; đừng giữ vô hạn khi không còn caller.

## 5. Laravel/Eloquent: query behavior là contract

Navigation qua relation có thể trigger lazy loading, N+1, soft-delete/global scope hoặc query dưới tenant context. Chuyển chain thành method trên model không tự giảm query; thậm chí method mới có thể giấu query đắt hơn. Đo query count, eager-load/projection phù hợp và kiểm tra policies/scopes.

Read path và write path có thể cần model khác nhau. Read projection tối ưu truy vấn; write aggregate giữ invariant/transaction. Không ép CQRS đầy đủ cho màn hình đơn giản, nhưng cũng đừng dùng entity traversal làm query language mặc định.

## 6. Refactor an toàn

1. Ghi nhận output, errors, authorization, query count và lazy-load behavior hiện tại.
2. Xác định caller cần data hay yêu cầu thay đổi state.
3. Tạo method/projection tại boundary có owner rõ.
4. Chuyển caller từng phần và so sánh SQL/output.
5. Gỡ forwarding method sau khi static và dynamic consumers đã migrate.

Test query projection cho tenant/security scope; test command cho invariant/state transition; test orchestration cho transaction và side effect. Snapshot HTML đơn lẻ không đảm bảo query authorization đúng.

## Checklist

1. Caller phụ thuộc vào cấu trúc object hay vào contract ổn định?
2. Cần query data hay command domain behavior?
3. Object đề xuất có thực sự sở hữu invariant không?
4. Method trung gian có policy, boundary hoặc compatibility responsibility nào?
5. ORM traversal gây query/authorization side effect gì?
6. API/queue/worker cũ còn gọi đường cũ không?

Giảm message chain có ích khi caller bớt biết chi tiết nội bộ mà contract vẫn rõ. Tạo facade chỉ để bỏ dấu chấm là thay hình thức; mục tiêu là đặt query, invariant và orchestration ở boundary phù hợp.
