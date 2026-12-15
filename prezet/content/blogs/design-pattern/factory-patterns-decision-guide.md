---
title: "Factory Method và Abstract Factory trong PHP: chọn đúng ranh giới tạo object"
excerpt: "So sánh creator subclass với factory tạo một họ collaborator; phân tích trục biến thể, chi phí mở rộng và khi container hoặc composition đã đủ."
date: 2026-04-18
category: Design pattern
image: /prezet/img/ogimages/blogs-design-pattern-factory-method-pattern.webp
tags: [design-patterns, php, creational, architecture]
---

Factory Method và Abstract Factory đều tách caller khỏi concrete class, nhưng giải quyết hai hình dạng biến thể khác nhau. Chọn theo thứ gì thay đổi: **một product trong workflow ổn định**, hay **nhiều product phải cùng thuộc một family**. Nếu chỉ muốn tránh viết `new` trong controller, dependency injection có thể đã đủ.

## Factory Method: subclass chọn một product

GoF Factory Method đặt operation tạo product trong creator; subclass override factory method, còn creator giữ workflow chung. Nó hữu ích khi thêm một loại creator/product là extension point có chủ đích.

```php
interface Exporter
{
    public function export(Report $report): string;
}

abstract class ExportJob
{
    final public function run(Report $report): string
    {
        return $this->createExporter()->export($report);
    }

    abstract protected function createExporter(): Exporter;
}

final class CsvExportJob extends ExportJob
{
    protected function createExporter(): Exporter
    {
        return new CsvExporter();
    }
}
```

`run()` giữ trình tự xử lý chung; subclass chỉ chọn một `Exporter`. Đổi lại, mỗi biến thể có thể cần một subclass. Nếu lựa chọn phụ thuộc tenant hoặc runtime config, hierarchy có thể biến thành tổ hợp lớp; registry được validate hoặc constructor injection thường diễn đạt lựa chọn đó đơn giản hơn.

## Abstract Factory: tạo một family tương thích

Abstract Factory định nghĩa các operation tạo nhiều collaborator có quan hệ tương thích. Một client cần storage và lock store của cùng backend có thể nhận một factory đại diện cho family:

```php
interface Storage { public function put(string $key, string $body): void; }
interface LockStore { public function acquire(string $key): bool; }

interface InfrastructureFactory
{
    public function storage(): Storage;
    public function locks(): LockStore;
}

final class AwsFactory implements InfrastructureFactory
{
    public function __construct(private AwsClient $client) {}

    public function storage(): Storage { return new S3Storage($this->client); }
    public function locks(): LockStore { return new DynamoLockStore($this->client); }
}
```

Factory làm rõ rằng hai collaborator được chọn cùng variant và có thể chia sẻ dependency/lifecycle. Nó **không** tự bảo đảm transaction xuyên nhiều dịch vụ là atomic, cũng không xác nhận timeout, retry hay durability tương thích; các điều kiện đó phải nằm trong contract và integration test. Thêm family mới tương đối thuận tiện, nhưng thêm loại product mới buộc mọi factory triển khai operation tương ứng.

## Ma trận quyết định

| Câu hỏi | Factory Method | Abstract Factory |
| --- | --- | --- |
| Trục biến thể | Một product được subclass chọn trong workflow | Một family gồm nhiều product tương thích |
| Cách mở rộng chính | Thêm creator subclass | Thêm factory cho family mới |
| Khi thêm loại product | Có thể thêm factory method/đổi creator hierarchy | Mọi factory phải triển khai product mới |
| Rủi ro cấu trúc | Nhiều subclass và kế thừa để chọn dependency | Factory interface phình khi family có nhiều product |
| Hợp với | Framework/plugin có workflow cho subclass mở rộng | Nhiều backend/theme/provider cần bộ collaborator đồng bộ |

## Khi không cần pattern

- Một implementation cố định: inject trực tiếp interface qua constructor/container.
- Một interface có vài implementation được chọn bằng config: map hữu hạn, validate key và inject implementation phù hợp.
- Một object có nhiều field cần xây theo bước hoặc invariant: cân nhắc Builder.
- Cần tạo object từ bản mẫu có customization: cân nhắc Prototype.

Static `make($type)` dùng `match` thường là Simple Factory/registry, không tự động là Factory Method GoF. Laravel model factory chủ yếu dựng dữ liệu test; Laravel service container là cơ chế wiring và resolution. Gọi tên pattern chính xác giúp đánh giá đúng chi phí thay đổi thay vì áp dụng chỉ vì class có chữ `Factory`.

Trước khi thêm factory, liệt kê các trục biến thể hiện có và dự kiến: product, family, runtime selection, lifecycle, error mapping. Viết contract test cho từng implementation/family, bao gồm dependency lỗi và resource cleanup. Nếu factory chỉ bọc `new`, thêm một indirection nhưng không tạo ranh giới có ý nghĩa.
