---
title: "Refactor Feature Envy – Move Method theo ownership, không theo số lần gọi"
excerpt: "Nhận diện behavior phụ thuộc dữ liệu object khác và chuyển method đúng nơi sở hữu invariant; cân nhắc transaction, lazy loading, coupling và Laravel boundaries."
category: Refactoring
date: 2026-12-14
order: 11
image: /prezet/img/ogimages/series-refactoring-refactor-feature-envy.webp
---

Feature Envy là dấu hiệu method thường xuyên đọc dữ liệu hoặc gọi behavior của object khác hơn object chứa nó. Đây là heuristic để điều tra ownership; không phải quy tắc “đếm getter rồi chuyển method”. Application service có thể phối hợp nhiều aggregate đúng vai trò, còn domain rule dùng phần lớn state của một aggregate thường nên ở gần aggregate đó.

## 1. Phân biệt domain behavior với orchestration

Ví dụ một formatter bên ngoài biết quá nhiều cấu trúc `Order`:

```php
final class OrderSummaryFormatter
{
    public function totalMinorFor(Order $order): int
    {
        $total = 0;
        foreach ($order->lines as $line) {
            $total += $line->quantity * $line->unitPriceMinor;
        }

        return $total;
    }
}
```

Trước khi chuyển method, hỏi ai sở hữu invariant total. Nếu `unitPriceMinor` là snapshot đã chốt ở thời điểm mua, Order/OrderLine có thể sở hữu phép tính; truy `Product` để lấy giá hiện tại sẽ làm receipt lịch sử thay đổi khi catalog đổi. Presentation formatting lại thuộc presenter/view boundary, không phải domain entity.

Chuyển phần tính toán về owner khi nó thực thi invariant domain:

```php
final class Order
{
    /** @param list<OrderLine> $lines */
    public function __construct(private array $lines) {}

    public function totalMinor(): int
    {
        $total = 0;
        foreach ($this->lines as $line) {
            $total += $line->lineTotalMinor();
        }

        return $total;
    }
}
```

Formatter/presenter nhận con số đã tính và chịu trách nhiệm biểu diễn theo locale/currency policy. `OrderLine` cần giữ quantity và unit-price snapshot, đồng thời định nghĩa rounding theo currency/domain. Ví dụ minh họa entity thuần với `lines` đã nạp; nếu dùng Eloquent, getter có thể lazy-load và query count phải được đo.

## 2. Method Move an toàn cần giữ state boundary

1. Xác định rule/invariant và owner hiện tại, kể cả owner chỉ tồn tại ngầm.
2. Ghi contract bằng test trước khi di chuyển; chụp các case về rounding, null, order và exception.
3. Thêm method mới tại owner, dùng cùng dữ liệu và thứ tự phép tính.
4. Chuyển từng caller; giữ forwarding method tạm nếu API công khai cần compatibility.
5. Xóa method cũ sau khi tìm static/dynamic caller và hoàn tất migration.

Nếu method thao tác nhiều object độc lập, giữ orchestration ở application service. Việc đưa workflow qua một entity chỉ vì entity “có nhiều getter” có thể tạo aggregate quá lớn và transaction kéo dài.

## 3. Eloquent: tránh query ẩn và N+1

`$order->lines` có thể phát sinh query lazy-load; lặp `line->product` có thể phát sinh N+1. Move Method có thể biến eager-loaded caller thành query mới hoặc làm model tự truy cập DB ngoài transaction dự kiến. So sánh query count và kiểm tra `preventLazyLoading`/eager loading phù hợp.

Không đưa HTTP response, mail, filesystem hoặc provider call vào entity chỉ vì nó dùng entity data. Những side effect có lifecycle/retry riêng nên ở application/domain service boundary. Nếu model có observer, accessor, cast hay event, kiểm tra thứ tự và timing sau khi chuyển logic.

## 4. Khi không nên Move Method

- Method chỉ chuyển đổi presentation hoặc định dạng theo locale.
- Nó phối hợp nhiều aggregate/use case và không thuộc invariant của một owner.
- Owner đề xuất không sở hữu dữ liệu đáng tin cậy (ví dụ query stale hoặc external provider).
- Di chuyển làm nảy sinh dependency cycle, lazy query hoặc transaction lớn.
- Method là extension point/API công khai cần versioning riêng.

Trong những trường hợp này, giữ service nhưng đổi tên theo vai trò, thu hẹp input hoặc tạo query/command object có contract rõ. Không tạo “Manager” mới làm nơi tập trung mọi behavior bị chuyển đi.

## 5. Test và rollout

Test domain invariant tại owner; test service orchestration cho transaction, authorization và side effects; test query/persistence bằng integration test. Nếu method public, package API hoặc được gọi qua container binding, thêm deprecation/migration window thay vì xóa đột ngột. Queue worker cũ có thể tiếp tục gọi code cũ sau deploy.

Review Move Method theo câu hỏi: **object nào có đủ dữ liệu đáng tin cậy để bảo đảm invariant, và caller nào được phép khởi tạo side effect?** Ownership tốt giảm knowledge leakage; việc chỉ giảm số getter không chứng minh thiết kế tốt hơn.
