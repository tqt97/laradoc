---
title: "Unit of Work - Quản lý giao dịch dữ liệu tập trung"
excerpt: "Tìm hiểu Unit of Work Pattern - cách đảm bảo tính toàn vẹn dữ liệu khi thực hiện nhiều thay đổi, giải mã cơ chế Database Transactions trong Laravel."
category: Design pattern
date: 2026-04-07
order: 31
image: /prezet/img/ogimages/series-design-pattern-unit-of-work-pattern.webp
---

> Pattern thuộc nhóm **Enterprise Pattern (Mẫu ứng dụng doanh nghiệp)**

## 1. Problem & Motivation

Hãy tưởng tượng bạn đang xử lý một quy trình chuyển tiền:

1. Trừ tiền từ tài khoản người gửi.
2. Cộng tiền vào tài khoản người nhận.
3. Lưu lịch sử giao dịch.

**Vấn đề:**
Nếu các câu lệnh chạy độc lập và không có transaction, lỗi ở bước sau có thể để lại trạng thái dở dang. Nếu mọi thay đổi nằm trên cùng một database transaction, DB có thể rollback; Unit of Work giải quyết thêm việc theo dõi và flush object changes.

**Naive Solution:** Thực hiện lưu từng Model một ngay khi thay đổi.
**Giới hạn:** Lưu từng object ngay khiến lifecycle và transaction boundary khó điều phối; số SQL statement không nhất thiết giảm khi dùng Unit of Work.

> Unit of Work là enterprise pattern; database transaction là cơ chế atomicity của resource và không đồng nghĩa với Unit of Work.

## 2. Định nghĩa

**Unit of Work** duy trì một danh sách các đối tượng bị ảnh hưởng bởi một giao dịch (transaction) và điều phối việc lưu trữ các thay đổi cũng như giải quyết các vấn đề về tính đồng nhất.

**Ý tưởng cốt lõi:** Theo dõi thay đổi trong một use case rồi flush theo một lifecycle xác định. Commit có thể vẫn gồm nhiều SQL statements, được bao trong transaction.

## 3. Implementation (Tư duy quy trình)

Unit of Work thường có 3 nhiệm vụ chính:

1. **Register Dirty:** Ghi lại những đối tượng bị thay đổi.
2. **Register New:** Ghi lại những đối tượng được thêm mới.
3. **Commit:** Thực hiện tất cả các thay đổi vào DB trong một Database Transaction duy nhất.

```php
// Giả lập Unit of Work
class UnitOfWork {
    private array $newEntities = [];
    private array $dirtyEntities = [];
    private array $removedEntities = [];

    public function commit(): void {
        DB::beginTransaction();
        try {
            foreach ($this->newEntities as $entity) { /* INSERT */ }
            foreach ($this->dirtyEntities as $entity) { /* UPDATE */ }
            foreach ($this->removedEntities as $entity) { /* DELETE */ }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
```

## 4. Liên hệ Laravel

Trong Laravel, `DB::transaction()` cung cấp **transaction boundary**. Nó không tự triển khai đầy đủ Unit of Work theo nghĩa theo dõi dirty/new/removed object graph:

```php
DB::transaction(function () use ($from, $to, $amount) {
    // Đây là transaction boundary cho các thao tác DB
    $from->decrement('balance', $amount);
    $to->increment('balance', $amount);
    Transaction::create([...]);
});
```

Nếu closure ném Throwable, Laravel rollback transaction trên connection đó; external side effects và các connection/resource khác không tự rollback.

## 5. Khi nào nên dùng

* Khi một quy trình nghiệp vụ yêu cầu thay đổi nhiều Model/Bảng cùng lúc.
* Khi bạn muốn tối ưu hiệu năng bằng cách gom các câu lệnh SQL lại (Batch processing).
* Khi tính toàn vẹn dữ liệu là ưu tiên hàng đầu (Tài chính, Kho vận).

## 6. Ưu & Nhược điểm

**Ưu điểm:**

* Có thể phối hợp nhiều persistence changes trong một flush lifecycle.
* Khi kết hợp transaction đúng cách, các ghi DB trong cùng resource có thể atomic.
* **Tổ chức persistence:** Có thể phối hợp flush object changes; không mặc nhiên giảm số kết nối hoặc round-trip.
* Có thể phối hợp persistence ordering/invariants nếu implementation và database constraints được thiết kế đúng; bản thân pattern không loại bỏ orphan data.

**Nhược điểm:**

* Làm tăng độ phức tạp của code xử lý.
* Nếu giao dịch quá lớn và tốn thời gian, nó có thể làm khóa (lock) các bảng trong Database, gây nghẽn hệ thống.

## 7. Câu hỏi phỏng vấn

1. **Unit of Work và Repository có quan hệ gì với nhau?** (Repository lo việc lấy và chứa đối tượng, Unit of Work lo việc quản lý các thay đổi trên các đối tượng đó và lưu vào DB).
2. **Tại sao không nên để logic Unit of Work trong Controller?** (Vì đây là logic hạ tầng và nghiệp vụ quan trọng, nên đưa vào Service hoặc dùng Transaction để đảm bảo tính tái sử dụng).
3. **Rollback trong Unit of Work là gì?** (Là hành động hủy bỏ toàn bộ các thay đổi tạm thời nếu có lỗi xảy ra, đảm bảo Database không bị lưu dữ liệu rác).

## Kết luận

Unit of Work phối hợp thay đổi object/persistence trong một lifecycle; transaction bảo đảm atomicity trong một resource có hỗ trợ transaction. Laravel `DB::transaction()` là công cụ transaction quan trọng, nhưng không tự biến một use case thành Unit of Work hoặc giải quyết side effect ngoài database.

## Transaction không đồng nghĩa Unit of Work

Database transaction cung cấp atomicity/isolation do database hỗ trợ. Unit of Work theo Fowler còn theo dõi thay đổi của object graph (new/dirty/removed), quyết định flush và phối hợp mapping/persistence. Một closure `DB::transaction()` bao quanh nhiều câu Eloquent là transaction boundary; tự nó chưa phải implementation đầy đủ của Unit of Work.

Transaction chỉ nguyên tử trong cùng transaction-capable resource. Gửi email, gọi payment API hoặc publish message bên trong transaction không rollback được khi DB rollback. Giữ transaction ngắn, không chờ network; dùng outbox/saga/compensation cho side effect ngoài DB. Khi nhiều request cùng cập nhật, dùng constraint và locking/version check chứ không chỉ rollback.

Nếu framework ORM đã quản lý dirty tracking, tự xây Unit of Work thường trùng lặp. Tạo abstraction riêng khi có identity map/flush semantics cụ thể; test rollback, nested transaction behavior theo driver, deadlock retry và idempotency.
