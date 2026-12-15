---
title: "SQL Injection: ranh giới giữa SQL syntax và dữ liệu"
excerpt: "Parameter binding bảo vệ value, allowlist bảo vệ identifier; rà soát raw query, ORM và quyền database theo threat model."
date: 2026-04-18
category: Security
image: /prezet/img/ogimages/blogs-security-sql-injection-deep-dive.webp
tags: [security, sql-injection, database, laravel]
---

SQL injection xảy ra khi input không tin cậy được diễn giải như một phần cú pháp SQL. Biện pháp cốt lõi là tách query structure khỏi giá trị bằng parameterized query. ORM không tự bảo vệ mọi đường query: raw expression, dynamic identifier, stored procedure và query builder vẫn cần review theo cách chúng ghép câu lệnh.

## Bind value, không bind tên cột

```php
$user = DB::select(
    'SELECT id, email FROM users WHERE email = ? AND tenant_id = ?',
    [$email, $tenantId],
);
```

Parameter binding áp dụng cho value, không áp dụng cho tên table/column, keyword hoặc chiều sort. Nếu client chọn sort field, ánh xạ qua allowlist cố định:

```php
$columns = [
    'created' => 'created_at',
    'email' => 'email',
];

$column = $columns[$request->string('sort')->toString()] ?? 'created_at';
$direction = $request->string('direction')->lower()->toString() === 'asc' ? 'asc' : 'desc';

$users = DB::table('users')->orderBy($column, $direction)->get();
```

`whereRaw('id = ?', [$id])` bind giá trị; `whereRaw("id = $id")` nối dữ liệu vào syntax và không an toàn. Validation giúp kiểm tra shape/domain của input nhưng không thay parameterization. Authorization cũng là việc riêng: query an toàn vẫn có thể cho user đọc nhầm tenant nếu thiếu scope.

Với filter nhiều lựa chọn, dùng placeholder cho từng phần tử hoặc API `whereIn` của query builder; không biến cả mảng thành một chuỗi SQL. Với sort, map cả tên trường lẫn direction sang tập giá trị server kiểm soát. Nếu API hỗ trợ sort lồng nhau, giới hạn số trường và quy định thứ tự ổn định để tránh query planner bị yêu cầu tạo truy vấn tùy ý.

```php
$sorts = ['created' => 'created_at', 'email' => 'email'];
$sortKey = $request->input('sort');
$column = is_string($sortKey) ? ($sorts[$sortKey] ?? 'created_at') : 'created_at';
$requestedDirection = $request->input('direction');
$direction = match ($requestedDirection) {
    'asc' => 'asc',
    'desc' => 'desc',
    default => 'desc',
};

$users = DB::table('users')
    ->where('tenant_id', $tenantId)
    ->orderBy($column, $direction)
    ->orderBy('id')
    ->limit(100)
    ->get();
```

Thứ tự phụ `id` làm kết quả ổn định hơn khi nhiều hàng trùng `created_at`; nó không thay cursor pagination nếu dataset lớn. Giới hạn page size và timeout cũng cần thiết vì query hợp lệ vẫn có thể bị lạm dụng để tiêu thụ tài nguyên.

## Vùng cần audit

- `selectRaw`, `whereRaw`, `havingRaw`, `orderByRaw`, `DB::statement` và SQL được ghép từ template.
- Tên cột/table, sort direction, toán tử hoặc phần `IN (...)` được tạo động.
- Stored procedure/dynamic SQL và báo cáo export có filter tùy chọn.
- Query chạy dưới DB role có quyền quá rộng hoặc thiếu tenant/ownership predicate.

Prepared statement ngăn value được parse thành SQL syntax, nhưng không ngăn lạm dụng quyền hợp lệ, query quá tốn tài nguyên, authorization bypass hay injection ở tầng khác. Blind SQLi là một dạng khai thác khi response không trả dữ liệu trực tiếp; timing là một kênh có thể có, không phải dấu hiệu duy nhất. Error-based/union-based là kỹ thuật tùy DB/query context, không nên dựa vào việc giấu lỗi như biện pháp phòng thủ.

## Quy trình audit theo luồng dữ liệu

Lần theo input từ route/request, queue, import hoặc webhook tới nơi tạo query; kiểm tra cả helper dùng chung và nhánh chỉ chạy khi filter có mặt. Với mỗi dynamic fragment, phân loại nó là **value** (phải bind) hay **SQL structure** (phải chọn từ allowlist). Sau đó kiểm quyền truy cập ở cùng truy vấn hoặc service boundary: binding đúng không chứng minh tenant/owner predicate đúng.

Trong review, tạo ca cho quote, comment marker, wildcard, Unicode và kiểu dữ liệu bất ngờ; tiêu chí là chúng vẫn được xử lý như dữ liệu hoặc bị từ chối ở validation, không làm đổi cấu trúc query. Kiểm log không ghi raw secret, và dùng database test cùng engine khi cú pháp/driver khác nhau. Test bằng SQLite không chứng minh hành vi binding/escape tương đương mọi DB production.

## Defense in depth và kiểm chứng

Dùng DB account tối thiểu quyền, tách migration credential khỏi runtime, không trả SQL/stack trace ra client và log lỗi có kiểm soát để điều tra. WAF có thể giảm một số request độc hại nhưng không thay parameterization. Với query builder abstraction, kiểm generated SQL/bindings và test input chứa quote/operator như dữ liệu literal; test allowlist với identifier lạ; kiểm authorization giữa tenant. Mục tiêu là chứng minh input không đổi query structure và caller chỉ truy cập dữ liệu được phép.
