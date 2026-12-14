---
title: "Refactor Data Clumps – Gom dữ liệu đi cùng nhau mà không tạo DTO vô nghĩa"
excerpt: "Nhận diện nhóm tham số/property có invariant chung, phân biệt Parameter Object với Value Object, và migrate API/storage mà giữ tương thích."
category: Refactoring
date: 2026-12-14
order: 12
image: /prezet/img/ogimages/series-refactoring-refactor-data-clumps.webp
---

Data Clumps là nhóm dữ liệu thường xuất hiện cùng nhau trong nhiều chữ ký hoặc cấu trúc. Việc nhóm lại có giá trị khi các phần tử cùng một concept, có rule chung hoặc luôn cần đồng bộ. Cùng xuất hiện vài lần chưa đủ lý do tạo class: hai giá trị có thể chỉ tình cờ đi cùng một use case.

## 1. Nhận diện bằng invariant và change history

Ví dụ `latitude`/`longitude` luôn được truyền cùng nhau, nhưng cần xem hệ thống có rule về range, coordinate reference system, ordering và serialization không. Một nhóm `page`, `perPage`, `sort` có thể là query options khác concept với tọa độ dù đều là scalar.

Dấu hiệu tốt:

- Call site thường đảo vị trí tham số cùng type.
- Một field được thêm/sửa kéo theo cập nhật các nơi còn lại.
- Có invariant xuyên field, chẳng hạn start ≤ end hoặc amount đi với currency.
- Các giá trị có cùng owner, lifecycle và serialization boundary.

Nếu chỉ muốn rút ngắn signature, Parameter Object có thể che sự thiếu rõ ràng thay vì cải thiện semantics.

## 2. Parameter Object và Value Object khác nhau

- **Parameter Object/DTO** nhóm input cho một operation; thường không sở hữu business identity và có thể cho phép shape riêng của use case.
- **Value Object** biểu diễn concept domain, equality theo value, bảo vệ invariant và có behavior/serialization policy ổn định.

```php
final readonly class DateRange
{
    public function __construct(
        public DateTimeImmutable $start,
        public DateTimeImmutable $end,
    ) {
        if ($end < $start) {
            throw new InvalidArgumentException('End must not precede start.');
        }
    }

    public function contains(DateTimeImmutable $date): bool
    {
        return $date >= $this->start && $date <= $this->end;
    }
}
```

Ví dụ dùng khoảng đóng `[start, end]`; booking thường hợp với khoảng nửa mở `[start, end)` để hai kỳ liên tiếp không overlap. Chọn semantics theo domain, timezone và độ chính xác lưu trữ; không copy class này mà bỏ qua boundary.

## 3. Tránh làm yếu invariant khi gom field

Không dùng `array $options` với key tùy ý thay cho typed contract. Tránh hàng loạt nullable property đại diện cho nhiều mode không hợp lệ. Nếu operation có mode khác nhau, cân nhắc type riêng hoặc constructor factory để chỉ tạo state hợp lệ.

DTO có thể mutable khi serializer/framework yêu cầu, nhưng đừng dùng nó làm domain type bất biến nếu caller có thể sửa field sau validation. `readonly` nông: object lồng nhau vẫn có thể mutable. Với PHP, kiểm tra version target trước khi dùng `readonly class`, intersection/union types hoặc enum trong thư viện dùng chung.

## 4. Migrate chữ ký theo compatibility window

Thay `search($lat, $lng, $radius)` bằng `search(GeoSearchArea $area)` là đổi API. Cập nhật caller đồng bộ nếu private/internal; với package/public API, thêm overload/facade tương thích (PHP không có overload theo signature như nhiều ngôn ngữ, nên có thể cần method mới hoặc named factory), deprecate API cũ và xóa theo version.

Kiểm kê request, CLI, queue payload, event, Eloquent cast, SQL query và cache key. DTO mới không tự biến payload cũ thành tương thích; message bền vững nên giữ scalar schema/version và map qua factory. Backfill hoặc dual-read chỉ khi persistence representation thay đổi thực sự.

## 5. Khi giữ nguyên primitives

Giữ scalar nếu concept chỉ xuất hiện ở một boundary, không có invariant và type rõ của function đã đủ. Các tham số số học đơn giản không cần wrapper cho từng giá trị. Mọi abstraction tăng API surface, autoloading, serialization và cognitive load; lợi ích phải là caller không thể tạo/nhầm state quan trọng.

## Checklist review

1. Nhóm dữ liệu có tên domain hay chỉ gom cho đẹp signature?
2. Invariant/value equality/normalization nằm ở đâu?
3. Optional/null combinations nào hợp lệ?
4. Dữ liệu có qua API, queue, cache hoặc DB schema không?
5. Có consumer bên ngoài cần migration/deprecation window không?
6. Type mới giảm lỗi cụ thể nào so với cost của mapping?

Data Clumps là lời nhắc tìm concept bị thiếu, không phải quy tắc biến mỗi nhóm tham số thành class. Gom khi invariant và lifecycle cùng nhau; giữ primitive khi chúng đơn giản và ranh giới đã rõ.
