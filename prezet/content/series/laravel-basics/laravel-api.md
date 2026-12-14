---
title: "Thiết kế API trong Laravel: HTTP Semantics, Validation và Compatibility"
excerpt: "Ôn thiết kế API Laravel qua ngữ nghĩa HTTP, hợp đồng response, pagination, validation, authorization, idempotency và kiểm thử tương thích."
date: 2026-06-14
category: Laravel
image: /prezet/img/ogimages/series-laravel-basics-laravel-api.webp
tags: [laravel, api, rest, design, backend]
order: 22
---

API là xương sống của hầu hết hệ thống hiện đại.

Nhưng rất nhiều developer:

* Thiết kế API không nhất quán
* Trả response lộn xộn
* Không chuẩn HTTP

Kết quả: khó maintain, khó scale.

## API Design là gì?

> Là cách bạn thiết kế endpoint, request và response của hệ thống.

Mục tiêu:

* Dễ hiểu
* Dễ sử dụng
* Dễ mở rộng

## RESTful API là gì?

REST là một architectural style; API dùng resource URL chưa tự động trở thành RESTful. Trong ứng dụng thông thường, mục tiêu thực tế là giữ HTTP semantics và hợp đồng rõ ràng.

### Ví dụ chuẩn REST

| Method | Endpoint    | Ý nghĩa       |
| ------ | ----------- | ------------- |
| GET    | /users      | Lấy danh sách |
| GET    | /users/{id} | Lấy chi tiết  |
| POST   | /users      | Tạo mới       |
| PUT    | /users/{id} | Thay thế representation (idempotent theo semantics) |
| PATCH  | /users/{id} | Cập nhật một phần (thiết kế sao cho retry không tạo side effect lặp) |
| DELETE | /users/{id} | Xóa           |

Rule:

* Dùng đúng HTTP method
* Endpoint là resource, không phải action

## Naming Convention

❌ Sai

```txt
/getUsers
/createUser
```

✅ Đúng

```txt
/users
```

HTTP method đã thể hiện action.

## Response contract

### Ví dụ chuẩn

```json
{
  "data": {"id": 42, "name": "Lan"},
  "meta": {"request_id": "req_123"}
}
```

Không bắt buộc API nào cũng cần envelope `message` và `errors: null`. Chọn một schema nhất quán có data, pagination metadata và error shape phù hợp; đừng bọc hai lần khi Laravel Resource đã trả `data`.

## HTTP Status Code

| Code | Ý nghĩa      |
| ---- | ------------ |
| 200  | OK           |
| 201  | Created      |
| 400  | Bad Request  |
| 401  | Unauthorized |
| 403  | Forbidden    |
| 404  | Not Found    |
| 500  | Server Error |

Không nên luôn trả 200 ❌

## Pagination

```php
User::paginate(10);
```

Response:

```json
{
  "data": [...],
  "meta": {
    "page": 1
  }
}
```

Phân trang giới hạn kích thước response nhưng `paginate()` thường cần đếm tổng số dòng. Với tập dữ liệu lớn hoặc thay đổi liên tục, cân nhắc `cursorPaginate()` cùng thứ tự ổn định, duy nhất (thêm khóa tie-breaker nếu cần) và index phù hợp. Đặt giới hạn page size phía server; không tin `per_page` tùy ý từ client.

## Filtering & Sorting

```php
/users?status=active&sort=created_at
```

Định nghĩa allowlist cho `status` và `sort`; validate enum/value, giới hạn page size và scope tenant trước khi filter. Không nội suy `sort` thẳng vào SQL identifier vì query binding chỉ bảo vệ value, không bảo vệ tên cột.

## API Versioning

### Cách phổ biến

```txt
/api/v1/users
/api/v2/users
```

Tránh breaking change.

## Error Handling

### Ví dụ

```json
{
  "message": "Validation failed",
  "errors": {
    "email": ["Email is required"]
  }
}
```

Rõ ràng, dễ debug.

## Authentication cho API

* Token-based (Sanctum)
* Bearer token

## Hợp đồng HTTP và failure cases

* `GET` đọc dữ liệu; không để endpoint GET thực hiện thao tác thay đổi trạng thái.
* Dùng status theo kết quả: `201` khi tạo tài nguyên, `204` khi thành công không có body, `401` khi chưa xác thực, `403` khi đã xác thực nhưng không được phép, `404` khi không tìm thấy hoặc cần che giấu sự tồn tại, `409` cho xung đột trạng thái phù hợp, `422` cho lỗi validation theo hợp đồng Laravel.
* `PUT` có thể retry với cùng representation mà không tạo thêm tài nguyên; `POST` tạo tài nguyên cần idempotency key nếu client có thể retry sau timeout và không biết server đã commit hay chưa.
* Cố định error schema có `code` máy đọc được, message an toàn và correlation ID; không gửi stack trace hay thông tin nhạy cảm.
* Validation không thay authorization: kiểm tra quyền trên tài nguyên ở mỗi request và scope danh sách theo actor/tenant.

## Query contract, resources và versioning

Chỉ cho phép filter/sort từ allowlist, giới hạn độ sâu quan hệ và kích thước trang. Không chuyển thẳng tên cột do client gửi vào `orderBy`. Dùng API Resources để kiểm soát field công khai, định dạng ngày và cách nạp relation; đây cũng là ranh giới chống lộ field nội bộ.

Thêm field tùy chọn thường tương thích hơn xóa hoặc đổi nghĩa field. Version chỉ tăng khi có breaking change thật; duy trì giai đoạn chuyển tiếp, đo consumer cũ, công bố thời hạn ngừng hỗ trợ và kiểm thử cả phiên bản đang chạy. Prefix `/v1` là một lựa chọn, không phải yêu cầu bắt buộc cho mọi API.

Laravel 13 có `JsonApiResource` cho representation tương thích JSON:API: resource object, relationships/includes, sparse fieldsets và media type được xử lý theo chuẩn. Đây là lựa chọn khi client contract yêu cầu JSON:API; `JsonResource` thông thường vẫn hợp API contract riêng. Include/fields query parameters cần giới hạn depth, authorization scope và query budget để client không yêu cầu graph quá lớn hoặc relation nhạy cảm.

Filter/sort nên parse thành query object: allowlist field và direction, giới hạn range ngày, từ chối filter không hỗ trợ thay vì bỏ qua âm thầm. Bảo vệ query cost bằng page size cap, include depth, DB timeout và rate limit. Cursor pagination cần thứ tự deterministic; cursor opaque không được dùng như cơ chế authorization.

Idempotency contract cần nêu scope key, TTL, behavior khi payload khác, trạng thái in-progress và cách replay response. Lưu fingerprint request + kết quả dưới unique constraint; cùng key/cùng payload nhận kết quả cũ, cùng key/payload khác trả conflict. Timeout sau khi server commit không giải quyết được bằng retry không key.

Error response nên có code ổn định, field errors, correlation ID và khả năng retry; client không nên parse message tự do. Rate limit có thể trả `Retry-After`; schema/OpenAPI cần tài liệu về giới hạn và phiên bản.

## Kiểm thử API

Feature test nên xác minh status, JSON schema, quyền sở hữu, validation, pagination boundary và side effect. Thêm contract test khi client/provider được phát hành độc lập. Với webhook hay tạo payment, kiểm tra request lặp, timeout sau commit và replay cùng idempotency key.

Test compatibility cần đảm bảo field cũ giữ type/meaning, cursor ổn định khi timestamp trùng, filter không bypass tenant scope và unknown field không mass assign. Test idempotency song song để constraint bảo vệ uniqueness; test rate limit theo identity. Contract test xác nhận consumer không phụ thuộc field nội bộ.

## Real Case Production

### Case: Mobile App

* API phải stable
* Response consistent

### Case: Microservices

* Phải có compatibility strategy giữa producer/consumer được deploy độc lập; URI versioning không phải lựa chọn bắt buộc duy nhất.
* Error rõ ràng và có thể phân biệt retryable/permanent

## Anti-pattern

* **Endpoint không nhất quán**: Khó maintain

* **Không dùng status code đúng**: Khó debug

* **Response lộn xộn**: Frontend khó xử lý

## Performance Tips

* Pagination
* Cache API
* Giảm payload

## Mindset Senior

Junior:

> API trả data là được

Senior:

> API phải ổn định, rõ ràng và dễ scale

## Câu hỏi thường gặp (Interview)

<details open>
<summary>1. RESTful API là gì?</summary>

REST là architectural style có nhiều constraint; dùng URL resource/method đúng mới là một phần. API JSON nên giữ HTTP semantics và contract nhất quán thay vì tuyên bố REST chỉ từ naming.

</details>

<details open>
<summary>2. Tại sao cần versioning API?</summary>

Versioning quản lý thay đổi không tương thích nhưng không thay deprecation policy. Xác định consumer, giai đoạn hỗ trợ, telemetry usage, migration guide và tiêu chí gỡ phiên bản cũ.

</details>

<details open>
<summary>3. HTTP status code quan trọng như thế nào?</summary>

Status phân loại kết quả và khả năng xử lý tiếp; body cần error code/field detail. Client không nên coi mọi 2xx giống nhau hoặc suy luận từ message tự do.

</details>

<details open>
<summary>4. Pagination là gì?</summary>

Pagination giới hạn payload/work; offset phù hợp page nhỏ cần nhảy trang, cursor phù hợp luồng lớn ổn định. Tổng count và sort/index có chi phí riêng cần đo.

</details>

<details open>
<summary>5. API nên trả response như thế nào?</summary>

Schema success/error nhất quán; không bắt buộc luôn có cả `message` và `error`. Tránh `errors: null`, double envelope, field đổi type và chi tiết nội bộ.

</details>

## Tài liệu tham khảo

* [Routing – Laravel 13](https://laravel.com/docs/13.x/routing)
* [API Resources – Laravel 13](https://laravel.com/docs/13.x/eloquent-resources)
* [Pagination – Laravel 13](https://laravel.com/docs/13.x/pagination)

## Kết luận

API design tốt giúp:

* Frontend dễ làm việc
* Hệ thống dễ scale
* Dễ maintain lâu dài

Đây là kỹ năng bắt buộc của backend developer.
