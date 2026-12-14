---
title: "Laravel Fundamentals: Viết endpoint tạo ghi chú đầu tiên"
excerpt: "Theo một POST /notes từ route qua Form Request, Eloquent và JSON, rồi kiểm trường hợp dữ liệu sai không được ghi."
date: 2026-03-12
category: Laravel
image: /prezet/img/ogimages/blogs-laravel-laravel-fundamentals-overview.webp
tags: [laravel, basics, mvc, request-lifecycle, middleware]
---

Viết một endpoint tạo ghi chú với hai kết quả rõ ràng. Gửi tiêu đề hợp lệ thì nhận `201` và DB thêm một hàng. Gửi tiêu đề rỗng với `Accept: application/json` thì nhận `422`, có lỗi của trường `title` và DB giữ nguyên. Ví dụ dùng môi trường học cục bộ với bảng `notes` đã migrate gồm `id`, `title` kiểu string và cặp timestamp.

## Khai báo những gì endpoint chấp nhận

Trong `app/Http/Requests/StoreNoteRequest.php`, khai báo Form Request sau. `authorize()` cho phép thao tác trong bản demo. Thêm kiểm tra quyền nếu ghi chú thuộc người dùng hoặc workspace.

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class StoreNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['title' => ['required', 'string', 'max:120']];
    }
}
```

Tạo model `App\Models\Note` kế thừa `Illuminate\Database\Eloquent\Model` và đặt `protected $fillable = ['title'];`. Trong `routes/web.php`, đặt route này trước wildcard nếu ứng dụng có route bắt mọi đường dẫn.

```php
use App\Http\Requests\StoreNoteRequest;
use App\Models\Note;
use Illuminate\Support\Facades\Route;

Route::post('/notes', function (StoreNoteRequest $request) {
    $note = Note::create($request->validated());

    return response()->json([
        'id' => $note->id,
        'title' => $note->title,
    ], 201);
});
```

Route chọn handler theo method và path. Laravel resolve `StoreNoteRequest` và chạy kiểm tra trước khi vào thân closure. Nếu hợp lệ, handler chuyển đúng dữ liệu đã validate vào model, ghi DB rồi chọn status và field trả về. Bài nhập môn dùng closure cho một endpoint nhỏ. Khi có thêm entry point hoặc cần dùng chung quy tắc, mới có lý do tách phần ghi thành use case riêng.

## Kiểm cả response lẫn dữ liệu

Trong Laravel feature test, dùng `postJson('/notes', ['title' => 'Đọc lại spec'])` và kiểm `assertCreated()`, `assertJsonPath('title', 'Đọc lại spec')` và bản ghi thật trong DB test. Gửi tiếp `postJson('/notes', ['title' => ''])` rồi kiểm `assertUnprocessable()`, `assertJsonValidationErrors('title')` và `assertDatabaseCount('notes', 1)`. Kiểm số hàng trước và sau ca lỗi quan trọng hơn việc chỉ thấy status. Một handler ghi trước rồi tự trả status lỗi vẫn có thể vượt qua bài kiểm chỉ nhìn HTTP.

Form Blade gửi qua web middleware cần `@csrf` và một trang trước đó để quay lại khi validation lỗi. Trong cấu hình web thông thường, khi request không mong JSON, Laravel có thể redirect về trang trước, flash lỗi và cho Blade hiển thị `@error('title')`. Một API client gửi `Accept: application/json` để yêu cầu response JSON. Dùng `post()` cùng `from()` để kiểm nhánh form và `postJson()` để kiểm nhánh JSON. Status, định dạng lỗi và đích redirect nêu trên dựa vào Laravel 12.56.0 với exception handler mặc định. Nếu dự án thay handler hoặc nhóm middleware, kiểm lại qua entry point thật.

Khi kết quả lệch, đọc `php artisan route:list --path=notes` để xác nhận method và đích, kiểm status rồi xem DB. Khi cần khoanh vùng request bị chặn ở đâu trước handler, chuyển sang [Request Lifecycle](/blogs/laravel/laravel-advanced-architecture).
