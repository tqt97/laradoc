---
title: "Blade và Form Web trong Laravel: Escaping, CSRF và Session"
excerpt: "Ôn Blade, form method spoofing, CSRF, flash session và old input; hiểu ranh giới giữa hiển thị an toàn và xử lý dữ liệu."
date: 2026-03-26
order: 7
category: Laravel
tags: [laravel, blade, forms, csrf, session, security]
---

Blade là lớp trình bày phía server. Template có thể dùng directive và component, nhưng dữ liệu vẫn phải được xem là không đáng tin cậy; giao diện cũng không thay thế validation hay authorization ở backend.

## Template, layout và component

Layout giữ khung trang; section/slot đưa nội dung vào vùng quy định. Component phù hợp mảnh giao diện có input rõ, có thể tái sử dụng và kiểm thử độc lập. Giữ logic trình bày trong Blade; quy tắc nghiệp vụ thuộc use case/domain.

```blade
{{-- resources/views/layouts/app.blade.php --}}
<main>
    @yield('content')
</main>

{{-- resources/views/posts/index.blade.php --}}
@extends('layouts.app')

@section('content')
    <h1>{{ $title }}</h1>
@endsection
```

Blade compile template thành PHP và cache bản biên dịch; không đồng nghĩa với cache dữ liệu. Khi thay file view, framework sẽ cập nhật bản compile theo cơ chế của nó; ở deploy có thể xóa/biên dịch lại view cache nếu pipeline yêu cầu.

## Escaping và nội dung HTML

`{{ $value }}` escape HTML qua cơ chế tương đương `htmlspecialchars`, giúp dữ liệu như tên người dùng không trở thành markup/script. `{!! $value !!}` xuất HTML không escape; chỉ dùng với nội dung được sanitize bằng quy trình đáng tin cậy. Tự escape thủ công rồi in bằng `{{ }}` có thể gây double-encoding.

Escaping output giảm nguy cơ XSS trong context HTML thông thường; nó không thay thế kiểm soát URL, JavaScript, CSS hay HTML được người dùng nhập. Ưu tiên đưa dữ liệu qua context-safe API và không nội suy dữ liệu tùy ý vào script inline.

## Form, method spoofing và CSRF

HTML form chỉ gửi GET hoặc POST theo chuẩn. Laravel cho phép mô phỏng `PUT`, `PATCH`, `DELETE` bằng hidden field `@method`; form thay đổi trạng thái cần `@csrf` để middleware kiểm tra token gắn với session.

```blade
<form method="POST" action="{{ route('posts.update', $post) }}">
    @csrf
    @method('PATCH')

    <label for="title">Tiêu đề</label>
    <input id="title" name="title" value="{{ old('title', $post->title) }}">
    @error('title') <p role="alert">{{ $message }}</p> @enderror

    <button type="submit">Lưu</button>
</form>
```

CSRF bảo vệ request dựa trên cookie session khỏi bị kích hoạt từ site khác; nó không chứng minh người dùng có quyền sửa model và không thay XSS protection. API dùng bearer token stateless có threat model/cấu hình khác; không thêm CSRF exemption rộng cho tiện lợi.

Laravel 13 dùng `PreventRequestForgery` thay cho tên middleware cũ `VerifyCsrfToken`/`ValidateCsrfToken` và kiểm tra thêm request origin qua `Sec-Fetch-Site`. Nếu test hoặc route trực tiếp tham chiếu class middleware để exclude, cập nhật reference theo v13; không tắt CSRF chỉ để làm test xanh. Với webhook provider, xác minh signature và replay theo tài liệu provider thay vì loại trừ path rộng.

## Redirect, flash data và old input

Web middleware khởi động session. Khi validation thất bại trong request web, Laravel thường redirect lại, flash error bag và old input vào session để form hiển thị lại. Dùng `old()` có chọn lọc; không đưa password, token hoặc dữ liệu nhạy cảm trở lại HTML.

Sau khi ghi thành công, redirect theo Post/Redirect/Get giúp refresh không gửi lại form. Flash message chỉ tồn tại ngắn hạn trong session; không dùng làm nơi lưu trạng thái nghiệp vụ bền vững.

Form là một state transition HTTP. GET hiển thị trạng thái hiện tại; POST/PATCH gửi intent; server xác thực actor, validate input, áp dụng use case, rồi redirect đến trang canonical. Hãy tránh sửa dữ liệu bằng GET vì link preview, crawler hoặc prefetch có thể gọi GET ngoài ý muốn. Hidden input cũng là input do client kiểm soát; `user_id`, `price`, `role` hay `is_admin` phải được suy ra từ actor/domain hoặc kiểm tra quyền, không tin vì field bị ẩn.

## Component, accessibility và form state

Blade component nên nhận dữ liệu rõ ràng qua props và giữ rendering nhất quán. Không biến component thành nơi query DB hoặc chứa policy. Form cần label gắn với `id`, thông báo lỗi gắn đúng field, giữ focus/error summary phù hợp và thể hiện trạng thái disabled/loading. UI thân thiện không thay validation phía server nhưng giúp người dùng khôi phục sau lỗi.

Validation redirect lưu input vào session; dùng `old('field', $model->field)` cho field an toàn. Với checkbox, select và nested form, xác định giá trị cũ theo đúng semantics; không dùng `old()` để phục hồi file upload vì browser không cho nạp lại file path. Password, token, payment data và dữ liệu nhạy cảm nên loại khỏi old input/session.

## Upload và response trong form web

Form upload phải có `enctype="multipart/form-data"`; server vẫn cần giới hạn kích thước, validate nội dung, quyền sở hữu và lưu file qua disk phù hợp. Đừng render raw exception khi storage fail. Với download private, route phải authorize trước khi trả stream; file public không cần đăng nhập thì mới nên phát URL trực tiếp.

HTTP middleware cho web thường bao gồm session và CSRF. Nếu form gửi sai token, request bị từ chối trước controller. Khi chuyển route sang API stateless, đừng bê nguyên giả định session/flash/redirect sang API; API thường trả lỗi JSON có cấu trúc và client giữ form state.

## Kiểm thử web form

Feature test cần gửi request như client thật, kiểm tra validation error, old input phù hợp, redirect và thay đổi DB. Kiểm tra user không có quyền bị từ chối dù gửi request thủ công. Khi test CSRF, nhớ middleware có thể bị tắt trong environment test; một test không chứng minh cấu hình production nếu không kiểm tra đúng pipeline.

```php
$this->actingAs($user)
    ->from(route('posts.edit', $post))
    ->patch(route('posts.update', $post), ['title' => ''])
    ->assertSessionHasErrors('title');
```

Một test thành công nên kiểm tra đúng actor sở hữu dữ liệu, DB thay đổi theo validated payload và field không cho phép (ví dụ `is_admin`) bị bỏ qua. Một test lỗi nên kiểm tra dữ liệu cũ an toàn được giữ, password không nằm trong session errors/old input và không có side effect một phần. Với response redirect, kiểm tra `assertRedirect()` cùng session state; chỉ kiểm tra status 302 là chưa chứng minh form behavior đúng.

## Checklist ôn tập

1. Chỉ ra dữ liệu nào được escape và vì sao `{!! !!}` nguy hiểm.
2. Viết form PATCH có CSRF, hiển thị validation error và old input an toàn.
3. Phân biệt CSRF, XSS, authentication và authorization.
4. Viết feature test cho thành công, input sai và user không có quyền.

Tham khảo: [Blade](https://laravel.com/docs/13.x/blade), [Requests](https://laravel.com/docs/13.x/requests), [CSRF Protection](https://laravel.com/docs/13.x/csrf).
