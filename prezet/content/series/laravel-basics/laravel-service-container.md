---
title: "Laravel Service Container: Resolution, Binding và Object Lifetime"
excerpt: "Hiểu autowiring, binding, contextual dependency, lifecycle của bind/singleton/scoped và lỗi state leak trong worker dài hạn."
date: 2026-08-02
category: Laravel
image: /prezet/img/ogimages/series-laravel-basics-laravel-service-container.webp
tags: [laravel, service container, dependency injection, architecture]
order: 3
---

Nếu bạn từng viết Laravel như sau:

```php
$userService = new UserService();
```

Direct construction phù hợp với object nhỏ, độc lập. Container hữu ích khi framework cần ghép dependency hoặc application cần thay implementation tại một composition root.

Container quản lý việc tạo dependency và ghép implementation; constructor injection giúp nhìn thấy dependency ngay tại class.

## Service Container là gì?

**Service Container** là một công cụ quản lý dependency.

Hiểu đơn giản:

Nó phân giải abstraction thành object graph theo binding/configuration, thường dùng reflection để tự dựng concrete class.

Thay vì:

```php
$service = new UserService(new UserRepository());
```

Laravel sẽ tự resolve:

```php
public function __construct(UserService $service)
```

Không cần new, không cần wiring.

## Dependency Injection (DI) trong Laravel

Laravel có thể inject dependency vào constructor và nhiều method do framework gọi (controller action, job `handle`, command). Tự gọi `new UserController()` thì container không tự inject phần còn lại.

```php
class UserController
{
    public function __construct(UserService $service)
    {
        $this->service = $service;
    }
}
```

Container sẽ:

* Tạo UserService
* Inject vào controller

## Container hoạt động như thế nào?

Flow:

```txt
Controller cần UserService
    ↓
Container kiểm tra binding
    ↓
Nếu có → resolve
Nếu không → auto resolve (reflection)
    ↓
Inject dependency
```

Laravel dùng **Reflection** để tự động resolve class.

## Binding trong Service Container

### Bind cơ bản

```php
app()->bind(UserRepositoryInterface::class, UserRepository::class);
```

Mỗi lần resolve binding tạo instance mới (trừ khi consumer giữ reference cũ).

### Singleton

```php
app()->singleton(UserService::class, function () {
    return new UserService();
});
```

Một instance cho lifetime của application/container hiện tại; trong worker dài hạn nó có thể tồn tại qua nhiều job.

### Bind instance

```php
app()->instance('config.custom', $config);
```

### Scoped binding

```php
$this->app->scoped(CurrentTenant::class, function () {
    return new CurrentTenant();
});
```

`scoped` giữ một instance trong một request/job lifecycle và được flush giữa các lifecycle được Laravel quản lý. Chọn scope phù hợp: singleton có thể giữ user/tenant/request state ngoài ý muốn trong Octane hoặc queue worker.

## Service Provider – nơi bind container

```php
public function register()
{
    $this->app->bind(
        UserRepositoryInterface::class,
        UserRepository::class
    );
}
```

Rule quan trọng:

* `register()` → đăng ký bindings.
* `boot()` → cấu hình cần các provider khác đã register (ví dụ listener); tránh side effect nghiệp vụ khi ứng dụng khởi động.

## Auto Resolution (Laravel cực mạnh)

Laravel thường tự resolve concrete class nếu constructor chỉ có dependency mà container biết cách dựng:

* Class không có dependency phức tạp
* Hoặc dependency cũng resolve được

```php
public function index(UserService $service)
```

Không cần bind vẫn chạy

Interface không tự cho Laravel biết implementation. Cần bind interface, primitive/config value, hoặc dùng contextual binding khi hai consumer cùng cần interface nhưng cần implementation khác nhau.

## Contextual binding

```php
$this->app->when(PhotoController::class)
    ->needs(Filesystem::class)
    ->give(fn () => Storage::disk('photos'));
```

Contextual binding có ích khi nhu cầu thật sự khác theo consumer; nếu mọi class cùng dùng một adapter thì một binding chung dễ đọc hơn.

## Real Case Production

* **Bind abstraction ở composition root**

```php
app()->bind(PaymentInterface::class, StripePayment::class);
```

Khi cần adapter khác, thay binding tại provider/configuration. Đừng rải lệnh bind trong request.

* **Testing**

```php
app()->bind(UserService::class, FakeUserService::class);
```

Thay dependency tại application container; thay test binding trước khi object được resolve.

* **Multi environment**

```php
if (app()->environment('local')) {
    app()->bind(CacheService::class, FakeCache::class);
} else {
    app()->bind(CacheService::class, RedisCache::class);
}
```

## Anti-pattern (rất nhiều dev mắc phải)

**Lạm dụng container**

```php
app(UserService::class)->doSomething();
```

Sai vì:

* Hidden dependency
* Khó test

✅ Đúng:

```php
public function __construct(UserService $service)
```

**Over abstraction**

* Interface cho mọi thứ
* Không cần thiết vẫn abstraction

Dẫn đến:

* Code phức tạp
* Khó maintain

**Logic trong Service Provider**

```php
public function boot()
{
    // xử lý logic business
}
```

Tránh khởi tạo công việc nghiệp vụ hoặc gửi side effect ở đây; provider nên đăng ký/cấu hình dịch vụ trong lúc bootstrap.

## Resolution hooks và debugging

`resolving`/`afterResolving` hooks hữu ích cho cấu hình cross-cutting của object được container tạo. Chúng không thay constructor injection và có thể khiến khởi tạo có side effect khó thấy. Khi resolve lỗi, lần theo exception chain, binding hiện hành và constructor graph; kiểm tra circular dependency, primitive thiếu binding và provider chưa đăng ký.

## Worker dài hạn

Trong PHP-FPM cổ điển, process thường kết thúc sau request; queue worker/Octane giữ process. Không lưu mutable per-request state trong singleton/static property. Kiểm tra hai actor liên tiếp trên cùng worker để phát hiện rò tenant/user context.

## Performance & Optimization

* Không chọn singleton chỉ vì nghĩ nó luôn giảm memory; singleton tăng thời gian sống của object và state.
* Resolve graph lớn/circular có thể tốn chi phí; profile trước khi tối ưu.
* `config:cache`/`route:cache` cache artifact tương ứng, không phải cache toàn bộ object container.

```bash
php artisan config:cache
php artisan route:cache
```

## Tài liệu tham khảo

* [Service Container – Laravel 13](https://laravel.com/docs/13.x/container)
* [Service Providers – Laravel 13](https://laravel.com/docs/13.x/providers)

## Mindset

Junior:

> DI để code đẹp hơn

Senior:

> DI để giảm coupling, tăng testability và scale system

## Khi nào nên dùng Service Container?

### Nên dùng

* Service layer
* Repository
* External integration

### Không cần dùng

* Class đơn giản
* Logic nhỏ

## Kết luận

Service Container là:

> Nền tảng kiến trúc của Laravel

Hiểu nó giúp bạn:

* Viết code clean
* Dễ test
* Dễ scale
