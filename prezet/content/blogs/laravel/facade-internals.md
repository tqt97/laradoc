---
title: "Laravel Facade: accessor, container root và test isolation"
excerpt: "Trace static-looking call qua accessor và container; hiểu root cache, swap/mock và giới hạn trong process lâu sống."
date: 2026-04-18
category: Laravel
image: /prezet/img/ogimages/blogs-laravel-facade-internals.webp
tags: [laravel, internals, facades, service-container]
---

Laravel Facade là proxy API cho object được resolve từ container. Lời gọi như `Cache::get()` trông static, nhưng class facade thường không chứa implementation cache. Nó cung cấp accessor; base Facade resolve service root rồi forward method call qua magic dispatch. Vì thế facade vẫn phụ thuộc vào application container và lifecycle của root object.

```php
class BillingFacade extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return BillingService::class;
    }
}
```

Binding phải tồn tại trong container và service được tạo với dependency đúng. Nếu accessor sai, lỗi xảy ra khi resolve/call; facade không tự đăng ký service. Concrete class/contract vẫn xem được qua accessor và binding, nên dùng IDE/source trace thay vì coi facade là “ma thuật” không thể kiểm soát.

## Root cache và state

Base Facade có thể cache resolved root theo accessor để tránh resolve lặp. `swap`, `shouldReceive`, `clearResolvedInstance(s)` và container rebinding ảnh hưởng root tùy framework version/testing context. Trong process lâu sống, đừng để facade root giữ mutable request/user state giữa các request; service stateless hoặc lifecycle được reset đúng sẽ an toàn hơn.

Trong test, facade mock thuận tiện khi boundary của test phù hợp, nhưng mock static-looking call có thể che dependency và tạo test gắn chặt vào implementation. Constructor injection làm collaborator lộ rõ; facade phù hợp với framework service conventions hoặc concise calls ở application boundary. Không cần thay mọi facade theo quy tắc cứng.

## Tự tạo facade có đáng không?

Tạo facade tùy chỉnh thêm alias/accessor/static API và hidden lookup. Chỉ làm khi có public convenience surface được dùng rộng và container binding có contract ổn định. Với một service nội bộ chỉ có vài consumer, inject interface/class trực tiếp thường ngắn và dễ tìm hơn.

Khi debug, kiểm accessor → container binding → concrete instance → lifecycle/cache root. Test resolve mới, rebind, mock/restore giữa test và hai request liên tiếp trên cùng worker nếu app persistent. Các chi tiết dispatch/cache nên được xác nhận theo Laravel version của repository trước khi dựa vào internal API.
