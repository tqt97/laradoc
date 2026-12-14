---
title: "Flyweight Pattern - Tối ưu bộ nhớ cho hệ thống lớn"
excerpt: "Tìm hiểu Flyweight Pattern - bí quyết chia sẻ dữ liệu để xử lý hàng triệu đối tượng, giải mã cách Laravel tối ưu bộ nhớ thông qua cơ chế Caching."
category: Design pattern
date: 2026-04-04
order: 28
image: /prezet/img/ogimages/series-design-pattern-flyweight-pattern.webp
---

> Pattern thuộc nhóm **Structural Pattern (Cấu trúc)**

## 1. Problem & Motivation

Hãy tưởng tượng bạn đang xây dựng một hệ thống hiển thị bản đồ với hàng triệu cái cây (`Tree`). Mỗi cái cây có:

* **Dữ liệu nặng:** Hình ảnh (mesh), texture, màu sắc (giống hệt nhau cho cùng một loại cây).
* **Dữ liệu nhẹ:** Tọa độ X, Y (khác nhau cho mỗi cây).

**Vấn đề:** Nếu bạn tạo ra 1 triệu đối tượng `new Tree()`, mỗi đối tượng đều chứa cả hình ảnh và tọa độ → App của bạn sẽ ngốn hàng chục GB RAM và "chết" ngay lập tức.

**Naive Solution:** Khởi tạo mọi thứ trong mỗi object.
**Hệ quả:** Bộ nhớ tăng theo số object dù nhiều object giữ cùng intrinsic state; đây là allocation growth, chưa chắc là memory leak.

## 2. Định nghĩa

**Flyweight Pattern** giúp giảm bớt lượng bộ nhớ tiêu thụ bằng cách chia sẻ càng nhiều dữ liệu càng tốt với các đối tượng tương tự khác.

**Ý tưởng cốt lõi:** Tách đối tượng thành 2 phần:

1. **Intrinsic State (Trạng thái nội tại):** Dữ liệu chung, không thay đổi (ví dụ: Hình ảnh cái cây). Phần này sẽ được chia sẻ.
2. **Extrinsic State (Trạng thái ngoại lai):** Dữ liệu riêng biệt, thay đổi theo ngữ cảnh (ví dụ: Tọa độ cây). Phần này sẽ được truyền vào khi cần.

## 3. Implementation (PHP Clean Code)

### 3.1 Flyweight (Phần chia sẻ - Nặng)

```php
class TreeType {
    public function __construct(
        protected string $name,
        protected string $color,
        protected string $texture
    ) {}

    public function draw(int $x, int $y): void {
        echo "Vẽ cây {$this->name} màu {$this->color} tại tọa độ ($x, $y)\n";
    }
}
```

### 3.2 Flyweight Factory (Quản lý chia sẻ)

```php
class TreeFactory {
    // Ví dụ đơn giản cho process ngắn; worker dài hạn cần giới hạn/eviction.
    private static array $treeTypes = [];

    public static function getTreeType(string $name, string $color, string $texture): TreeType {
        $key = hash('sha256', json_encode([$name, $color, $texture], JSON_THROW_ON_ERROR));
        if (!isset(self::$treeTypes[$key])) {
            self::$treeTypes[$key] = new TreeType($name, $color, $texture);
        }
        return self::$treeTypes[$key];
    }
}
```

### 3.3 Context (Phần riêng biệt - Nhẹ)

```php
class Tree {
    public function __construct(
        private int $x,
        private int $y,
        private TreeType $type // Tham chiếu đến phần chung
    ) {}

    public function draw(): void {
        $this->type->draw($this->x, $this->y);
    }
}
```

### 3.4 Sử dụng

```php
$forest = [];
$type = TreeFactory::getTreeType("Cổ thụ", "Xanh", "Sần sùi");

for ($i = 0; $i < 1000000; $i++) {
    // 1 triệu cây nhưng chỉ có DUY NHẤT 1 đối tượng TreeType trong RAM
    $forest[] = new Tree(rand(0, 100), rand(0, 100), $type);
}
```

## 4. Liên hệ Laravel

Caching/shared instances có thể tạo hiệu ứng giống Flyweight khi tách và chia sẻ intrinsic state, nhưng không phải cứ cache hay singleton là Flyweight:

**1. Service Container (Singletons):**
Container singleton quản lý instance lifetime; nó chỉ là Flyweight nếu instance đại diện intrinsic state được chia sẻ giữa nhiều contextual objects.

**2. Translation (Đa ngôn ngữ):**
Các message/catalog có thể được cache và tái sử dụng trong một application lifecycle; cache đơn thuần là optimization, không đủ để kết luận Flyweight nếu không có intrinsic/extrinsic state split.

**3. Eloquent Metadata:**
Metadata cache có thể tránh lặp công việc, nhưng chi tiết caching phụ thuộc framework/version/driver; không xem đây là minh chứng mặc định cho Flyweight.

## 5. Khi nào nên dùng

* Khi ứng dụng cần tạo ra một số lượng khổng lồ các đối tượng tương tự nhau.
* Khi chi phí lưu trữ đối tượng quá cao làm cạn kiệt bộ nhớ.
* Khi hầu hết trạng thái của đối tượng có thể tách rời thành phần chung.

## 6. Ưu & Nhược điểm

**Ưu điểm:**

* Tiết kiệm RAM cực lớn.
* Tăng hiệu năng hệ thống khi xử lý dữ liệu quy mô lớn.

**Nhược điểm:**

* Code trở nên phức tạp hơn do phải tách biệt trạng thái và dùng Factory quản lý.
* Tốn thêm CPU để tính toán hoặc truyền trạng thái ngoại lai mỗi khi gọi hàm.

## 7. Câu hỏi phỏng vấn

1. **Tại sao không thể dùng Singleton thay cho Flyweight?** (Singleton đảm bảo 1 class chỉ có 1 instance. Flyweight cho phép nhiều instance khác nhau nhưng chia sẻ dữ liệu chung bên trong).
2. **Intrinsic State là gì?** (Là dữ liệu cố định, dùng chung giữa các đối tượng, ví dụ: định dạng, hình ảnh mẫu).
3. **Flyweight có giúp giảm thời gian chạy (Execution Time) không?** (Chủ yếu nó giúp giảm Memory. Thời gian chạy có thể tăng nhẹ do phải truyền tham số, nhưng tổng thể hệ thống sẽ mượt hơn vì không bị Swap RAM).

## Kết luận

Flyweight Pattern là bí quyết của những hệ thống "vô địch" về hiệu suất bộ nhớ. Hãy dùng nó khi bạn đang phải đối mặt với bài toán Big Data hoặc xử lý hàng triệu bản ghi trong một chu kỳ request.

## Chia sẻ state bất biến, giữ state riêng ở extrinsic context

Flyweight tách intrinsic state dùng chung (ví dụ font face, glyph shape) khỏi extrinsic state thay đổi theo occurrence (vị trí, màu riêng, owner). Chỉ cache object khi state dùng chung thực sự immutable hoặc được bảo vệ; nếu mutable shared state bị sửa, nhiều caller có thể bị ảnh hưởng chéo.

Trong PHP request ngắn, object allocation thường không phải bottleneck mặc định. Flyweight có thể thêm lookup, serialization complexity và contention nếu cache chia sẻ. Đo peak memory/CPU trên workload thật, xác định key canonicalization và eviction; cache không giới hạn sẽ biến tối ưu thành memory leak trong worker sống lâu.

Thường dùng interning/cache cho dữ liệu lặp lớn; phân biệt với object pool, vốn tái sử dụng object mutable và có nguy cơ state leakage. Test equality/canonicalization, eviction và isolation giữa hai context.
