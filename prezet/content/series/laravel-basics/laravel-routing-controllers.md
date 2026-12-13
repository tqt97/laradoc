---
title: "Routing trong Laravel: Route, Controller và Model Binding"
excerpt: "Theo dõi request qua route đến controller; thiết kế URL, binding và kiểm thử mà không nhầm 404 với lỗi phân quyền."
date: 2026-11-01
order: 5
category: Laravel
tags: [laravel, routing, controller, model-binding, http]
---

Routing là ranh giới đầu tiên giữa HTTP và ứng dụng. Một route không chỉ ánh xạ URL sang hàm: nó chọn method, ràng buộc input, middleware, controller và cách tạo response. Bài này dùng Laravel 13 làm baseline.

## Đường đi từ request đến response

Laravel nhận request qua front controller, khởi động application, chạy middleware toàn cục rồi tìm route phù hợp với method và URI. Route middleware bao quanh action; action trả về response hoặc giá trị để framework chuyển thành response. Exception được chuyển tới lớp xử lý lỗi.

```php
use App\Http\Controllers\PostController;
use Illuminate\Support\Facades\Route;

Route::get('/posts/{post:slug}', [PostController::class, 'show'])
    ->where('post', '[a-z0-9-]+')
    ->name('posts.show');
```

Method là một phần của định danh route: `GET /posts/1` và `DELETE /posts/1` là hai hành vi khác nhau. Dùng `route('posts.show', $post)` để sinh URL theo tên; tránh ghép chuỗi URL rải rác vì đổi cấu trúc đường dẫn sẽ khó tìm hết nơi phụ thuộc.

## Khai báo route có chủ đích

Nhóm route gom middleware, prefix và tên có cùng chính sách. Constraint giới hạn dạng tham số ở biên HTTP; validation vẫn cần ở nơi nhận dữ liệu ghi. Route fallback hữu ích cho trang 404 tùy chỉnh, nhưng không nên dùng route catch-all để che lỗi khai báo.

```php
Route::middleware(['auth', 'verified'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('posts', PostController::class)
            ->only(['index', 'show', 'store', 'update', 'destroy']);
    });
```

Resource route tạo một tập hành động theo convention; `php artisan route:list -v` giúp kiểm tra method, URI, action và middleware thực tế. Nếu deploy dùng route cache, chạy `php artisan route:cache` trên artifact trong pipeline để framework xác minh route registration; tạo lại cache sau khi đổi route.

Thứ tự khai báo có thể ảnh hưởng route tĩnh và route có tham số: `/posts/create` không nên bị bắt thành `{post}` nếu route pattern rộng hơn được khai báo trước. Constraint (`whereNumber`, regex) làm hợp đồng URL rõ hơn và ngăn input sai đi sâu vào binding. Route name cũng là API nội bộ: đổi tên có thể phá Blade, redirect, notification link và test dù URL vẫn truy cập được.

Laravel 13 ưu tiên route có explicit domain trước non-domain route khi match. Với wildcard subdomain và catch-all route, kiểm thử thứ tự matching thay vì dựa duy nhất vào thứ tự khai báo cũ; thay đổi này có thể ảnh hưởng multi-tenant/subdomain app khi upgrade.

Route groups nên phản ánh policy chung thực sự. Prefix `api` không tự đảm bảo authentication; middleware phải được gắn đúng. Tránh middleware group quá rộng khiến route public vô tình đòi session hoặc route nhạy cảm thiếu throttling. Kiểm tra danh sách route sau khi cài package/starter kit vì chúng có thể đăng ký thêm route.

## Controller và dependency injection

Controller điều phối giao thức HTTP: lấy input đã được kiểm tra, gọi use case/service, rồi chọn redirect, view hoặc JSON response. Tránh biến controller thành nơi chứa toàn bộ quy tắc domain. Constructor hoặc method injection cho phép container cung cấp dependency.

```php
final class PublishPostController
{
    public function __invoke(PublishPost $publish, Post $post)
    {
        $publish->handle($post);

        return to_route('posts.show', $post);
    }
}
```

Invokable controller phù hợp một hành động; resource controller hữu ích cho CRUD chuẩn. Chọn theo độ rõ ràng của use case, không theo số lượng file. Response của web và API có semantics khác nhau: redirect kèm flash message thường hợp với form web, còn API cần status code và payload ổn định.

## Route model binding

Implicit binding khớp tên tham số route với kiểu model được type-hint trong action. Không tìm thấy model sẽ tạo 404 trước khi action chạy.

```php
Route::get('/posts/{post}', [PostController::class, 'show']);

public function show(Post $post)
{
    return view('posts.show', compact('post'));
}
```

`{post:slug}` tra cứu theo cột slug. Với quan hệ cha-con, scoped binding đảm bảo bài viết thuộc đúng người dùng hoặc workspace trên URL; không dựa vào ID khó đoán để bảo vệ dữ liệu. Binding trả 404 khi không tìm thấy đối tượng, nhưng không thay authorization: người dùng có thể nhìn thấy URL hợp lệ mà vẫn không được phép sửa tài nguyên.

```php
Route::get('/users/{user}/posts/{post}', [UserPostController::class, 'show'])
    ->scopeBindings();
```

Sau khi resolve model, gọi policy hoặc `authorize()` cho thao tác cụ thể. Luôn kiểm tra ownership/tenant scope ở server, kể cả khi giao diện không đưa liên kết tới tài nguyên.

Implicit binding lấy model theo route key mặc định (`id` trừ khi model đổi `getRouteKeyName()`); cú pháp `{post:slug}` cho phép chọn key theo route. Explicit binding phù hợp khi cần lookup có quy tắc riêng, nhưng đừng dùng nó để âm thầm bỏ qua tenant scope. Với soft-deleted record, hành vi thường là không resolve trừ khi route được cấu hình cho phép; xác định rõ endpoint có cần khôi phục/hiển thị thùng rác hay không.

Binding resolution chạy trước controller action; middleware route vẫn quyết định ai được vào route. Vì vậy phân biệt: route không tồn tại (404), model không resolve (404), actor chưa xác thực (401/redirect) và actor không được phép (403 hoặc 404 theo chính sách che giấu tài nguyên). Dùng 404 để che resource có thể hợp lý, nhưng phải nhất quán và không thay thế kiểm soát policy.

## Kiểm thử route như hợp đồng HTTP

Feature test nên kiểm tra status, redirect hoặc JSON, dữ liệu được trả và quyền truy cập. Bao phủ ít nhất: route hợp lệ, tham số không tồn tại, người chưa đăng nhập, người đã đăng nhập nhưng không có quyền, và route thuộc tenant khác.

```php
$this->actingAs($user)
    ->get(route('posts.show', $post))
    ->assertOk()
    ->assertSeeText($post->title);
```

Dùng `route:list` khi URL không khớp hoặc middleware bất ngờ; dùng test để khóa behavior mong muốn. Với skeleton Laravel mới, file route API có thể chưa được cài/đăng ký cho đến khi bật API support; kiểm tra bootstrap và cấu hình hiện tại trước khi giả định route API đã tồn tại.

Route test tốt xác minh contract công khai (verb, route name, status, payload/redirect) và policy, không khẳng định implementation private bằng mock chi tiết. Thêm test cho method không hỗ trợ, malformed parameter, custom route key, nested binding sai parent và rate limit nếu route nhạy cảm. Với route cache, chạy `route:cache` trong kiểm tra build/deploy để lỗi closure hoặc registration xuất hiện trước khi release.

## Checklist ôn tập

1. Vẽ thứ tự middleware toàn cục, middleware route và action.
2. Giải thích vì sao binding 404 không thay thế authorization.
3. Thêm nested route có scoped binding và policy; viết test truy cập chéo tenant.
4. Kiểm tra tên route, constraint, middleware và action bằng `route:list -v`.

Tham khảo: [Routing](https://laravel.com/docs/13.x/routing), [Controllers](https://laravel.com/docs/13.x/controllers), [Middleware](https://laravel.com/docs/13.x/middleware).
