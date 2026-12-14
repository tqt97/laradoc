---
title: "Prototype Pattern - Nhân bản đối tượng tức thì"
excerpt: "Tìm hiểu Prototype Pattern - cách tạo đối tượng mới bằng cách sao chép (clone) đối tượng có sẵn, tối ưu hóa hiệu năng khởi tạo nặng nề."
category: Design pattern
date: 2026-04-11
order: 35
image: /prezet/img/ogimages/series-design-pattern-prototype-pattern.webp
---

> Pattern thuộc nhóm **Creational Pattern (Khởi tạo)**

## 1. Problem & Motivation

Khởi tạo đối tượng tốn quá nhiều tài nguyên (truy vấn DB, load file nặng). Nhân bản (clone) nhanh hơn nhiều so với việc khởi tạo mới từ đầu (`new`).

## 2. Định nghĩa

**Prototype Pattern** tạo ra các đối tượng mới dựa trên việc sao chép (clone) một đối tượng đã tồn tại (đối tượng mẫu).

## 3. Implementation

Sử dụng từ khóa `clone` trong PHP:

```php
class Soldier {
    public function __clone() {
        // Xử lý deep copy các đối tượng con nếu cần
    }
}
$s1 = clone $original;
```

## 4. Liên hệ Laravel

`$model->replicate()` có nét tương đồng ở việc tạo model mới từ attributes hiện có, nhưng có semantics riêng (loại bỏ key/các thuộc tính được cấu hình); không đồng nhất nó với `clone` hay deep copy của object graph.

## 5. Kết luận

Dùng khi khởi tạo tốn kém, hoặc muốn giữ một "bản mẫu" để sinh ra các đối tượng con có trạng thái tương tự.

## Thực hành và giới hạn

Prototype hữu ích khi tạo object bằng cách clone cấu hình hoặc skeleton đã chuẩn bị, nhưng cần phân biệt shallow copy và deep copy. Object có nested mutable state dễ bị chia sẻ ngoài ý muốn.

Trong PHP, `clone` không tự clone sâu các property object; implement `__clone` khi invariant yêu cầu. Test mutation của bản sao không được làm thay đổi bản gốc.

## Clone PHP là clone nông trừ khi tự định nghĩa sâu

`clone` sao chép object nhưng các property object bên trong vẫn tham chiếu cùng instance cho tới khi xử lý trong `__clone()`. Vì vậy prototype chứa collection mutable, file handle hoặc service có thể chia sẻ state ngoài ý muốn. Không clone entity có identity/persistence state nếu hai instance mới không được phép đại diện cùng ID.

Prototype hữu ích khi cấu hình đối tượng phức tạp có thể copy an toàn và tạo mới đắt; nhưng trong PHP nhiều giá trị có thể dựng bằng factory/config object rõ ràng hơn. Xác định property nào được giữ, reset hoặc deep-clone; readonly property và resource handle cần quyết định cụ thể.

Test rằng sửa bản clone không làm thay đổi bản gốc ở các state phải độc lập, đồng thời test identity và lifecycle. Đừng tuyên bố `clone` luôn nhanh hơn khởi tạo; benchmark trên object graph thực.
