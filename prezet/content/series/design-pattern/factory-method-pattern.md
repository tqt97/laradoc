---
title: "Factory Method - Tạo đối tượng qua lớp con"
excerpt: "Tìm hiểu Factory Method Pattern - cách ủy quyền việc tạo đối tượng cho các lớp con, giúp hệ thống linh hoạt hơn khi thêm mới loại sản phẩm."
category: Design pattern
date: 2026-04-10
order: 34
image: /prezet/img/ogimages/series-design-pattern-factory-method-pattern.webp
---

> Pattern thuộc nhóm **Creational Pattern (Khởi tạo)**

## 1. Problem & Motivation

Bạn có một hệ thống Logistics hỗ trợ vận chuyển bằng **Truck**. Sau đó, bạn muốn mở rộng thêm **Ship** (tàu thủy). Nếu bạn viết cứng logic `new Truck()` trong class `Logistics`, khi thêm `Ship`, bạn sẽ phải sửa toàn bộ code cũ.

## 2. Định nghĩa

**Factory Method** định nghĩa một interface để tạo đối tượng, nhưng để các lớp con quyết định class nào sẽ được khởi tạo.

## 3. Implementation

```php
interface Transport
{
    public function deliver(string $cargo): void;
}

final class Truck implements Transport
{
    public function deliver(string $cargo): void
    {
        echo "Deliver by road: {$cargo}\n";
    }
}

final class Ship implements Transport
{
    public function deliver(string $cargo): void
    {
        echo "Deliver by sea: {$cargo}\n";
    }
}

abstract class Logistics
{
    final public function planDelivery(string $cargo): void
    {
        $this->createTransport()->deliver($cargo);
    }

    abstract protected function createTransport(): Transport;
}

final class RoadLogistics extends Logistics
{
    protected function createTransport(): Transport
    {
        return new Truck();
    }
}

final class SeaLogistics extends Logistics
{
    protected function createTransport(): Transport
    {
        return new Ship();
    }
}

(new RoadLogistics())->planDelivery('packages');
```

## 4. Liên hệ Laravel

Laravel Service Container là composition/wiring mechanism; việc resolve binding không mặc nhiên là GoF Factory Method. Đối chiếu creator subclass và product lifecycle trước khi gắn nhãn pattern.

## 5. Kết luận

Factory Method giúp bạn tuân thủ **Open/Closed Principle** – bạn có thể thêm các phương thức vận chuyển mới mà không cần chỉnh sửa logic xử lý Logistics hiện có.

## Factory Method cổ điển dùng kế thừa, nhưng không phải mọi factory đều là nó

GoF Factory Method đặt một method tạo product trong creator abstraction; subclass override method để chọn concrete product như ví dụ Logistics ở trên. `final` trên operation chính có thể giữ invariant của quy trình, còn subclass chỉ chọn product. Nếu một class `NotificationFactory::make($type)` dùng map/`match`, đó thường là Simple Factory hoặc registry, không phải Factory Method GoF.

Factory Method hữu ích khi subclass có trách nhiệm mở rộng lifecycle tạo product. Nó đổi chi phí runtime branching thành hierarchy; nếu chỉ có vài lựa chọn ổn định, injected callable/strategy map có thể đơn giản hơn. Product phải có contract thực, và factory cần xử lý type không hỗ trợ rõ ràng thay vì fallback âm thầm.
