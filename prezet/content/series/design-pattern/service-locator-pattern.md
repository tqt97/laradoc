---
title: "Service Locator - Trạm tra cứu dịch vụ"
excerpt: "Tìm hiểu Service Locator Pattern - cách lấy đối tượng từ trung tâm điều phối, so sánh với Dependency Injection và ứng dụng trong Laravel."
category: Design pattern
date: 2026-04-05
order: 29
image: /prezet/img/ogimages/series-design-pattern-service-locator-pattern.webp
---

> Service Locator là application wiring pattern, không thuộc 23 GoF patterns.

## 1. Problem & Motivation

Khi constructor có quá nhiều dependency, đó thường là dấu hiệu object đang ôm nhiều trách nhiệm hoặc abstraction chưa đúng. Service Locator làm constructor ngắn bằng cách giấu việc resolve dependency ở bên trong method; số lượng dependency thật không biến mất.

**Naive Solution:** Khởi tạo mọi thứ khi cần thiết (`new Mailer()`). Nhưng chúng ta đã biết đây là Hard-coded dependency và cực kỳ khó test.

## 2. Định nghĩa

**Service Locator** là một đối tượng trung tâm đóng vai trò như một "danh bạ" hoặc "tổng đài". Khi một Class cần một dịch vụ, thay vì yêu cầu nó qua Constructor, Class đó sẽ hỏi Service Locator: "Cho tôi xin đối tượng xử lý Mail".

**Ý tưởng cốt lõi:** Một nơi duy nhất biết cách khởi tạo và cung cấp tất cả các dịch vụ trong hệ thống.

## 3. Implementation (PHP Clean Code)

### 3.1 Service Locator Class

```php
class ServiceLocator {
    private array $services = [];
    private array $instantiated = [];

    public function addService(string $name, callable $resolver) {
        $this->services[$name] = $resolver;
    }

    public function get(string $name) {
        if (!isset($this->instantiated[$name])) {
            $this->instantiated[$name] = ($this->services[$name])($this);
        }
        return $this->instantiated[$name];
    }
}
```

### 3.2 Sử dụng (Client)

```php
$locator = new ServiceLocator();
$locator->addService('mailer', fn() => new SmtpMailer());

class OrderService {
    public function process($locator) {
        // Chủ động đi tìm service thay vì được "tiêm" vào
        $mailer = $locator->get('mailer');
        $mailer->send("Thành công!");
    }
}
```

## 4. Liên hệ Laravel

Laravel Service Container hỗ trợ nhiều cách resolve dependency. Constructor injection là DI; gọi `app()`/`resolve()` trong business code là locator-style lookup:

**1. Hàm `app()` hoặc `resolve()`:**
Đây là service lookup tại call site; giới hạn cách dùng này ở composition/infrastructure boundary khi có thể.

```php
$mailer = app('mailer');
$service = resolve(OrderService::class);
```

**2. Facades:**
Laravel Facades proxy tới binding trong container và có thể tạo cảm giác locator-like; chúng là framework mechanism riêng, không đồng nghĩa mọi container usage là Service Locator.

## 5. So sánh: Service Locator vs Dependency Injection

| Đặc điểm | Service Locator | Dependency Injection |
| :--- | :--- | :--- |
| **Tính chủ động** | Class chủ động đi tìm phụ thuộc. | Class bị động nhận phụ thuộc. |
| **Tính minh bạch** | Phụ thuộc bị ẩn (Hidden dependencies). | Phụ thuộc hiện rõ ở Constructor. |
| **Độ linh hoạt** | Rất cao, có thể lấy service bất cứ lúc nào. | Phải định nghĩa ngay từ đầu. |
| **Testability** | Khó test hơn (phải mock cả locator). | Dễ test nhất. |

## 6. Ưu & Nhược điểm

**Ưu điểm:**

* Giảm bớt số lượng tham số trong Constructor.
* Phù hợp cho các ứng dụng có cấu trúc động, nơi các phụ thuộc không cố định.

**Nhược điểm:**

* **Hidden Dependencies:** Bạn không biết Class cần gì cho đến khi đọc hết code bên trong. Điều này vi phạm tính minh bạch của thiết kế.
* **Khó bảo trì:** Nếu Service Locator bị lỗi, toàn bộ app sẽ sụp đổ.
* **Anti-pattern:** Nhiều chuyên gia coi đây là một anti-pattern nếu lạm dụng để thay thế DI.

## 7. Câu hỏi phỏng vấn

1. **Tại sao DI thường được ưu tiên hơn Service Locator?** (Vì DI minh bạch hơn, giúp phát hiện sớm các vấn đề về thiết kế khi Constructor quá lớn).
2. **Trong trường hợp nào Service Locator lại tốt hơn DI?** (Khi bạn đang ở một môi trường không hỗ trợ DI, hoặc khi cần lấy một service một cách tùy chọn dựa trên logic runtime phức tạp).
3. **Laravel Service Container là DI hay Service Locator?** (Nó là cả hai. Nó đóng vai trò Locator khi bạn gọi `app()`, và đóng vai trò DI engine khi nó tự động inject vào Constructor).

## Kết luận

Dùng constructor injection cho dependency cố định. Giới hạn locator ở composition root hoặc plugin boundary có lựa chọn runtime thực sự; không dùng nó để che constructor dài.

## Container toàn cục là hidden dependency

Locator làm dependency xuất hiện tại call site `get(Service::class)` thay vì constructor, nên object có thể khởi tạo nhưng lỗi thiếu cấu hình chỉ lộ khi method chạy. Điều này làm static analysis, test setup và reasoning khó hơn. Laravel container dùng ở composition root khác với gọi `app()` rải rác trong domain/application code.

Có trường hợp locator hữu ích cho plugin registry hoặc tập service được chọn động, nhưng hãy giới hạn API: key có type, unknown key fail-fast, lifecycle rõ, không cho caller tự lấy mọi service. Với tập collaborator cố định, constructor injection tốt hơn.

Khi refactor locator, bắt đầu bằng liệt kê service được truy cập, chuyển thành constructor dependencies và kiểm tra circular dependency. Đừng nhầm giảm tham số constructor bằng cách giấu dependency với giảm coupling thực sự.
