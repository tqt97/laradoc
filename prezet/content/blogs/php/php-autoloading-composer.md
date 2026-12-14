---
title: "Composer Autoloading: PSR-4, classmap và production trade-off"
excerpt: "Theo một class từ namespace đến file được include; hiểu optimized/classmap authoritative, case sensitivity và cách debug autoload lỗi."
date: 2026-04-18
category: PHP
image: /prezet/img/ogimages/blogs-php-php-autoloading-composer.webp
tags: [php, composer, internals, autoloading, psr-4]
---

PHP gọi các callback đã đăng ký bằng `spl_autoload_register()` khi code tham chiếu class/interface/trait/enum chưa được load. Composer sinh một SPL autoloader từ `composer.json`; nó map namespace/class name tới file, rồi `include` file đó. Autoloading tránh `require_once` thủ công ở call site, nhưng không tải mọi class upfront.

## PSR-4 mapping

```json
{
  "autoload": {
    "psr-4": {
      "App\\": "app/"
    }
  }
}
```

`App\\Models\\Invoice` được map tương đối thành `app/Models/Invoice.php`. Tên namespace/class phải khớp đường dẫn và case trên filesystem phân biệt chữ hoa/thường. Composer chọn prefix phù hợp, kiểm file và include; mismatch namespace/path thường chỉ lộ khi class lần đầu được resolve.

`autoload-dev` dành cho code phát triển/test; `composer install --no-dev` không nạp các mapping đó. `classmap` phù hợp code legacy không tuân PSR-4 hoặc file có class names đặc biệt, nhưng cần regenerate map khi classes đổi.

## Optimized autoloader không “bỏ mọi filesystem I/O”

`composer dump-autoload -o` scan PSR-4 directories và sinh classmap cho classes tìm thấy để giảm lookup runtime. File class vẫn phải được include khi cần; OPcache có thể cache bytecode riêng. `--classmap-authoritative` chỉ cho phép classmap trả lời class có tồn tại, nên class được sinh động sau build hoặc không nằm trong map sẽ không được phát hiện qua PSR-4 fallback. Dùng khi deployment artifact bất biến và mọi generated class đã có trước khi dump autoload.

APCu autoloader cache lookup/miss theo cơ chế Composer/APCu extension; đây là cache lookup, không phải class loader khác. Không bật authoritative chỉ vì “production nhanh hơn”: kiểm plugin/generated proxy/discovery flow và đo bootstrap/first resolve trong deployment thật.

## Debug một class không resolve

1. Kiểm namespace, class name, file path và case đúng trên Linux.
2. Kiểm mapping trong `composer.json` và thư mục thực có được artifact deploy không.
3. Chạy `composer dump-autoload` đúng môi trường; production flag có thể loại dev classes.
4. Kiểm class có được sinh sau build hoặc load bằng cơ chế đặc biệt không.
5. Dùng `class_exists()` chỉ khi muốn trigger autoload; nếu `$autoload=false`, nó chỉ kiểm class đã load.

Autoloading giải quyết tìm và include file; nó không giải quyết dependency injection, lifecycle hay thứ tự side effect. Khi một file định nghĩa nhiều class hoặc chạy code khi include, classmap vẫn có thể load file đó nhưng thiết kế/autoload side effect cần được xem riêng.
