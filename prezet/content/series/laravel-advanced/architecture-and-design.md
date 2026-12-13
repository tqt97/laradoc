---
title: "Kiến trúc & Design Patterns Trong Laravel"
excerpt: "Bài viết chuyên sâu về kiến trúc trong Laravel dành cho Senior Developer: từ Service Layer, Repository, DDD đến Clean Architecture, kèm ví dụ code thực tế, kinh nghiệm triển khai và bộ câu hỏi interview chi tiết."
category: Laravel
date: 2026-10-26
image: /prezet/img/ogimages/series-laravel-advanced-architecture-and-design.webp
order: 2
---

Ở level junior/middle, Laravel thường được dùng theo kiểu "Controller → Model → View". Nhưng khi hệ thống lớn dần, cách tiếp cận này sẽ dẫn đến:

* Code khó maintain
* Logic bị dồn vào controller/model (fat controller, fat model)
* Khó test
* Khó scale

Vì vậy, kiến trúc là bước chuyển quan trọng nhất để lên Senior.

## I. Vấn đề thực tế

**Fat Controller + Hidden Coupling**

```php
class OrderController extends Controller
{
    public function store(Request $request)
    {
        DB::beginTransaction();

        try {
            $user = auth()->user();

            $order = Order::create([
                'user_id' => $user->id,
                'total' => 0
            ]);

            $total = 0;

            foreach ($request->items as $item) {
                $product = Product::lockForUpdate()->findOrFail($item['id']);

                if ($product->stock < $item['qty']) {
                    throw new \Exception('Out of stock');
                }

                $product->decrement('stock', $item['qty']);

                $total += $product->price * $item['qty'];

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'qty' => $item['qty']
                ]);
            }

            $order->update(['total' => $total]);

            DB::commit();

            return response()->json($order);
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
```

#### Vấn đề nâng cao

* Transaction logic nằm sai layer
* Concurrency handling bị lộ
* Business rule không reusable
* Vi phạm SRP + DIP

## II. Service Layer Pattern

**Refactor + Transaction + Domain logic**

```php
class OrderService
{
    public function __construct(private ProductService $productService) {}

    public function createOrder(User $user, array $items): Order
    {
        return DB::transaction(function () use ($user, $items) {
            $order = Order::create([
                'user_id' => $user->id,
                'total' => 0
            ]);

            $total = 0;

            foreach ($items as $item) {
                $product = $this->productService->getForUpdate($item['id']);

                $this->productService->decreaseStock($product, $item['qty']);

                $total += $product->price * $item['qty'];

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'qty' => $item['qty']
                ]);
            }

            $order->update(['total' => $total]);

            return $order;
        });
    }
}
```

**Best practices**

* Transaction nằm ở Service
* Tách logic stock riêng
* Có thể reuse / test độc lập

## III. Repository Pattern

**Khi nào nên dùng?**

* Multiple data source (DB + API)
* Query phức tạp
* Cần mock khi test

**Khi KHÔNG nên dùng**

* CRUD đơn giản
* Chỉ dùng Eloquent

**Advanced pitfall**

* Double abstraction (Repository + Service)
* Mất lợi thế của Eloquent ORM

## IV. Action Pattern

```php
class CreateOrderAction
{
    public function execute(User $user, array $items): Order
    {
        // chỉ 1 use case duy nhất
    }
}
```

**So sánh Service vs Action**

| Tiêu chí | Service         | Action          |
| -------- | --------------- | --------------- |
| Scope    | Business domain | Single use case |
| Test     | Medium          | Easy            |
| Scale    | OK              | Very high       |

Thực tế: kết hợp cả 2

## V. DDD (Domain-Driven Design)

**Concept nâng cao**

* Entity
* Value Object
* Aggregate Root
* Domain Service

**Ví dụ Value Object**

```php
class Money
{
    public function __construct(public int $amount) {}

    public function add(Money $money): self
    {
        return new self($this->amount + $money->amount);
    }
}
```

**Khi dùng DDD?**

* Domain phức tạp
* Nhiều rule
* Team lớn

## VI. Clean Architecture (Laravel context)

**Dependency Rule**

* Controller → UseCase → Domain
* Infrastructure không ảnh hưởng Domain

**Ví dụ interface**

```php
interface PaymentGateway
{
    public function charge(int $amount): bool;
}
```

## VII. Kinh nghiệm thực chiến

* 70–80% project: Service + Eloquent là đủ
* Action pattern rất hợp micro logic
* Repository chỉ dùng khi cần abstraction thật sự
* DDD = chi phí cao → chỉ dùng khi đáng
* Clean Architecture giúp test cực tốt

## VIII. Interview Questions

<details open>
<summary>1. Service Layer là gì?</summary>

**Summary:** Tách business logic khỏi controller

**Detail:**

* Giảm coupling
* Dễ test
* Dễ maintain
* Đặt transaction đúng nơi

</details>

<details open>
<summary>2. Khi nào KHÔNG nên dùng Repository?</summary>

**Summary:** Khi Eloquent đã đủ

**Detail:**

* CRUD đơn giản
* Không cần abstraction
* Tránh over-engineering

</details>

<details open>
<summary>3. So sánh Service vs Action?</summary>

**Summary:** Service = nhiều logic, Action = 1 use case

**Detail:**

* Action dễ test hơn
* Service phù hợp orchestration
* Kết hợp là tối ưu nhất

</details>

<details open>
<summary>4. DDD có cần thiết không?</summary>

**Summary:** Không phải lúc nào cũng cần

**Detail:**

* Small project → không cần
* Complex domain → rất cần

</details>

<details open>
<summary>5. Clean Architecture khác gì MVC?</summary>

**Summary:** MVC = structure, Clean = rule dependency

**Detail:**

* MVC không enforce dependency
* Clean kiểm soát direction dependency

</details>

## IX. Tổng kết

* Biết khi nào dùng pattern
* Tránh over-engineering
* Hiểu trade-off
* Thiết kế dựa trên context

Kiến trúc tốt = hệ thống sống lâu + scale được + dễ maintain

## 10. Ranh giới use case, domain và infrastructure

Không có một thư mục `Services/` đúng cho mọi ứng dụng. Bắt đầu từ luồng thay đổi nghiệp vụ: HTTP controller chuyển input thành command/DTO, application use case điều phối transaction và ports, domain object bảo vệ invariant, infrastructure adapter hiện thực DB/gateway. Eloquent model có thể là domain model nếu độ phức tạp phù hợp; tách persistence model chỉ khi mapping thực sự đem lại lợi ích. Mục tiêu là dependency đi theo chính sách nghiệp vụ, không phải tạo nhiều class.

```php
final class PlaceOrder
{
    public function __construct(private OrderRepository $orders) {}

    public function handle(PlaceOrderData $data): OrderId
    {
        return DB::transaction(function () use ($data) {
            $order = Order::place($data->customerId, $data->lines);
            $this->orders->save($order);
            return $order->id();
        }, attempts: 3);
    }
}
```

Transaction belongs at the consistency boundary: the use case that changes multiple records. Avoid network calls inside it; write an outbox row in the same transaction for reliable side effects. Laravel retry may execute the closure again, so only retry-safe database work belongs inside.

## 11. Value objects, aggregates và invariant

Dùng `Money` với integer minor units và currency, không dùng float; kiểm tra currency khi cộng. Aggregate gom các thay đổi cần nhất quán đồng thời, nhưng không biến mọi relation thành một aggregate khổng lồ. Ví dụ đặt hàng phải bảo toàn `quantity > 0`, giá chốt tại thời điểm mua, và tổng tiền bằng tổng line; DB constraint bảo vệ những invariant có thể biểu đạt, domain code bảo vệ quy tắc giàu ngữ nghĩa. Phân biệt entity identity với value equality.

## 12. Quyết định kiến trúc bằng dấu hiệu

* Controller mỏng nhưng service god object: chia use case theo thay đổi nghiệp vụ.
* Repository bọc nguyên `Model::find()` không tạo abstraction có giá trị. Dùng khi domain cần query port ổn định hoặc adapter thay thế thực sự.
* Interface cho mỗi class concrete làm tăng indirection; đặt interface ở boundary có nhiều implementation hoặc cần đảo dependency.
* Architecture test/static rule có thể chặn import từ `Domain` sang `Infrastructure`; tài liệu naming một mình không enforce boundary.

Bài tập: thiết kế hoàn tiền một phần. Liệt kê invariant, transaction boundary, provider timeout và side effect; chọn một abstraction và giải thích lý do.
