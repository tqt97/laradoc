---
title: Kiểm thử Laravel: Ranh giới, dữ liệu và tình huống lỗi
excerpt: Chọn unit, feature và integration test theo ranh giới cần bảo vệ; kiểm tra cả kết quả, side effect, lỗi và giới hạn của fake/mock.
date: 2026-06-19
category: Laravel
image: /prezet/img/ogimages/series-laravel-basics-laravel-testing.webp
tags: [laravel, testing, unit test, feature test, tdd]
order: 12
---

Rất nhiều developer:

* Không viết test
* Hoặc viết test cho có

Nhưng trong production:

> Không có test = hệ thống không an toàn

## Testing là gì?

> Là quá trình kiểm tra code hoạt động đúng như mong đợi

Mục tiêu:

* Tránh bug
* Đảm bảo chất lượng
* Refactor an toàn

## Các loại test trong Laravel

### Unit Test

> Test một class/function riêng lẻ

```php
public function test_add()
{
    $this->assertEquals(2, 1 + 1);
}
```

Nhanh, không phụ thuộc DB

### Feature Test

> Test flow của hệ thống

```php
$response = $this->get('/login');
$response->assertStatus(200);
```

Test gần với thực tế

### Integration Test

> Test nhiều component cùng nhau

Ví dụ: controller + service + DB

## Database Testing

Trait `RefreshDatabase` tổ chức trạng thái database cho test theo cấu hình và driver; nó không thay thế kiểm thử trên database tương thích production khi phụ thuộc locking, isolation, JSON, full-text hoặc DDL.

Laravel hỗ trợ:

```php
use RefreshDatabase;
```

Reset DB mỗi test

## Mock & Fake

Mock chủ yếu xác minh tương tác với collaborator; fake thay thế một integration (ví dụ mail hoặc queue) và thường cho phép assertion về những gì đã ghi nhận. Dùng chúng khi boundary đó quan trọng, nhưng đừng mock từng method nội bộ: test sẽ khóa chặt implementation và khó refactor.

### Mock

```php
$this->mock(UserService::class, function ($mock) {
    $mock->shouldReceive('create')->once();
});
```

Giả lập dependency

### Fake

```php
Mail::fake();
Queue::fake();
```

Không thực thi thật

## HTTP Testing

```php
$this->post('/login', [
    'email' => 'test@example.com'
]);
```

Test API / form

## Real Case Production

**Case: Register User**

* Validate input
* Create user
* Send email

Test full flow bằng feature test

**Case: Service logic**

Test bằng unit test

## Test Strategy

* Unit test cho logic
* Feature test cho flow
* Không cần test mọi thứ

Chọn test theo rủi ro: unit cho quy tắc domain cô lập; feature cho contract HTTP, authorization và validation; integration cho database/queue/cache khi hành vi phụ thuộc driver. Contract test hữu ích ở ranh giới với provider hoặc consumer độc lập.

## Kiểm thử failure boundary

Với một luồng tạo đơn hàng, ngoài happy path, xác minh ít nhất:

* Input không hợp lệ hoặc actor không được phép không tạo dữ liệu.
* Lỗi khi ghi một phần không để dữ liệu nửa vời nếu thao tác thuộc cùng transaction.
* Retry cùng idempotency key không tạo đơn hoặc side effect trùng.
* Job gửi mail chỉ được dispatch sau commit nếu cần thấy dữ liệu đã commit.
* Lỗi provider được chuyển thành kết quả/retry dự kiến, không bị nuốt.

Tách assertion trạng thái cuối khỏi assertion tương tác. Một test “đã gọi method một lần” chưa chứng minh dữ liệu đúng; một status 200 cũng chưa chứng minh authorization hay side effect đúng.

## Giữ test đáng tin cậy

* Mỗi test tự tạo fixture tối thiểu và không phụ thuộc thứ tự chạy.
* Dùng factory state có tên theo tình huống thay vì fixture toàn cục khó hiểu.
* Tránh thời gian ngẫu nhiên, sleep và gọi network thật; dùng clock/transport giả ở boundary phù hợp.
* Chạy test quan trọng trên database cùng họ với production; SQLite không mô phỏng đầy đủ hành vi MySQL/PostgreSQL.
* Đưa test nhanh và test tích hợp chậm vào CI có mục tiêu rõ; coverage là tín hiệu, không phải tiêu chuẩn đúng sai.

Focus vào:

* Business logic
* Critical path

## Anti-pattern

* **Không viết test**: Rất nguy hiểm

* **Test quá nhiều UI**: Chậm, không cần thiết

* **Test phụ thuộc môi trường**: Không ổn định

## Performance Tips

* Dùng SQLite in-memory
* Tách test nhanh/chậm

## Mindset

Junior:

> Test để pass CI

Senior:

> Test để bảo vệ hệ thống và refactor an toàn

## Câu hỏi thường gặp (Interview)

<details open>
<summary>1. Unit test là gì?</summary>

Test một đơn vị code nhỏ, không phụ thuộc bên ngoài

</details>

<details open>
<summary>2. Feature test là gì?</summary>

Test flow của hệ thống từ request đến response

</details>

<details open>
<summary>3. Khi nào dùng mock?</summary>

Khi cần giả lập dependency

</details>

<details open>
<summary>4. Fake trong Laravel là gì?</summary>

Là cách giả lập service như Mail, Queue mà không chạy thật

</details>

<details open>
<summary>5. Có cần test 100% coverage không?</summary>

Không, chỉ cần test phần quan trọng

</details>

## Kết luận

Testing không phải optional.

> Nó là bắt buộc nếu bạn muốn build hệ thống lớn.

Test tốt giúp:

* Tự tin deploy
* Giảm bug
* Dễ refactor

## Tài liệu tham khảo

* [Testing – Laravel 12](https://laravel.com/docs/12.x/testing)
