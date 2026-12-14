---
title: "Laravel Service Provider: Register, boot và chi phí khởi động"
excerpt: "Tách đăng ký binding, gắn tích hợp và kết nối dịch vụ bằng trace HTTP, console và lần resolve đầu tiên."
date: 2026-04-18
category: Laravel
image: /prezet/img/ogimages/blogs-laravel-laravel-service-provider-bootstrapping.webp
tags: [laravel, internals, bootstrapping, service-provider, architecture]
---

Một provider gọi API kho trong lúc khởi động để xác nhận cấu hình. Khi API kho chậm, cả trang không đọc tồn kho và lệnh kiểm tra route cũng có thể bị ảnh hưởng. Để khoanh vùng, gắn ba marker riêng cho provider được register, provider được boot và lệnh gọi mạng đầu tiên.

## Hai pha, ba thời điểm

Trong đường bootstrap HTTP của Laravel 12.56.0, cấu hình được nạp trước `RegisterProviders` và `BootProviders`. `register()` công bố binding. Bạn có thể khai báo factory để dời việc tạo object đến lần resolve đầu tiên. `boot()` gắn các thành phần đã đăng ký, chẳng hạn listener hoặc tài nguyên của package.

Nếu một provider khai báo `boot(InventoryPort $inventory)`, container resolve đúng interface đã bind ở ví dụ dưới. Nếu đây là lần resolve đầu, factory có thể tạo `InventoryClient` ngay trong bootstrap, kể cả khi request chưa dùng đến kho. Giữ constructor và bước setup chỉ đọc cấu hình hoặc gắn thành phần cục bộ. Gọi dịch vụ kho trong use case để lỗi mạng được xử lý tại nơi cần dữ liệu. Với chữ ký `boot(InventoryClient $client)`, container tìm binding cho chính concrete class. Trong ví dụ chỉ bind interface này, auto-wiring sẽ thiếu giá trị cho tham số `string $endpoint`.

Giả sử `ReportsProvider::register()` gọi ngay `$this->app->make(InventoryPort::class)` để chuẩn bị report. Nếu `InventoryProvider` còn chưa đăng ký binding, resolve interface sẽ thất bại. Cho provider đăng ký factory hoặc đăng ký use case trong `register()`, rồi để entry point resolve khi report thực sự chạy. Nếu cần gắn listener trong `boot()`, đăng ký listener theo class để việc gắn listener không tự mở kết nối. Kiểm thêm việc provider khác gọi use case trong pha bootstrap, vì chuyển lệnh gọi từ `register()` sang `boot()` vẫn có thể giữ nguyên I/O trên đường khởi động.

## Deferred giúp dời thời điểm đăng ký

Ví dụ cho một provider chuyên cung cấp binding, dùng cấu hình đã nạp và giả định `InventoryClient` chỉ đọc cấu hình trong constructor. HTTP được gọi khi use case gọi phương thức của client.

```php
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Support\DeferrableProvider;
use Illuminate\Support\ServiceProvider;

final class InventoryProvider extends ServiceProvider implements DeferrableProvider
{
    public function register(): void
    {
        $this->app->singleton(InventoryPort::class, function (Application $app) {
            return new InventoryClient($app['config']->get('services.inventory.url'));
        });
    }

    public function provides(): array
    {
        return [InventoryPort::class];
    }
}
```

Trong skeleton của repo, provider ứng dụng có thể khai báo trong `bootstrap/providers.php`. Manifest ghi các key được trả từ `provides()`. Trong ví dụ HTTP không cấu hình event kích hoạt, resolve `InventoryPort::class` sẽ nạp provider nếu cần. Nếu application đã boot, `Application::register()` boot provider mới ngay trong lần đăng ký. Với đường chạy console chuẩn, `Console\Kernel::bootstrap()` còn gọi `loadDeferredProviders()`. Vì vậy một command có thể register/boot provider này dù nó không gọi kho. Đặt HTTP trong phương thức của client giữ I/O ngoài các đường khởi động ấy. Chi phí và lỗi của lần gọi kho sẽ xuất hiện ở use case cần kho, nơi ta có timeout và cách trả lỗi phù hợp.

`DeferrableProvider` điều khiển thời điểm nạp provider. Nếu tính năng có cờ bật/tắt, cho entry point kiểm `config('services.inventory.enabled')` trước khi yêu cầu client, hoặc bind một implementation tắt tính năng theo hợp đồng của ứng dụng. Với config cache, đọc biến môi trường trong file cấu hình và kiểm giá trị nhận được qua `config()` trên artifact triển khai. `LoadEnvironmentVariables` bỏ qua bước đọc `.env` khi Laravel thấy cấu hình đã cache.

## Phép kiểm trước khi đổi thiết kế

Đếm I/O bằng fake transport hoặc query listener. Chạy từng ca trên application mới để tránh việc lần trước đã làm provider hoặc singleton sẵn sàng.

| Ca | Kết quả cần kiểm |
| --- | --- |
| Request tới route không đọc kho | 0 cuộc gọi mạng. Provider deferred của ví dụ còn chưa được register nếu không có consumer khác |
| Command không đọc kho | 0 cuộc gọi mạng. Provider có thể đã được nạp qua console bootstrap |
| Request có tính năng kho nhưng cờ tắt | Kết quả tắt tính năng theo hợp đồng, 0 cuộc gọi mạng |
| Request thực sự đọc kho, transport giả lập lỗi | Trace thấy I/O ở use case và trả lỗi đã định. Route đối chứng vẫn hoạt động |

Đối chiếu `ProviderRepository::load()`, `Application::loadDeferredProviderIfNeeded()` và hai HTTP/Console Kernel ở phiên bản đang triển khai. Bài [Request Lifecycle](/blogs/laravel/laravel-advanced-architecture) đặt các marker này vào toàn bộ request. Bài [Container Deep Dive](/blogs/laravel/laravel-service-container-deep-dive) giải thích thời gian sống của instance sau lần resolve.
