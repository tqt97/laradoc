---
title: "Dockerize Laravel cho production: image, runtime và trạng thái"
excerpt: "Thiết kế image Laravel tái lập và ít quyền: multi-stage build, PHP extensions, cấu hình runtime, storage, health check và vòng đời container."
date: 2026-04-18
category: DevOps
image: /prezet/img/ogimages/blogs-devops-dockerize-laravel-chuan-prod.webp
tags: [devops, docker, laravel, containers, security, deployment]
---

Docker giải quyết việc đóng gói runtime và phụ thuộc; nó không tự làm môi trường dev, staging, production giống nhau. Sự tương đương chỉ đạt được khi image, cấu hình, secret, dịch vụ ngoài, quyền filesystem và cách khởi động đều được xác định. Mục tiêu production là tạo image có thể truy nguyên về source, chạy với quyền tối thiểu, không chứa dữ liệu môi trường và có thể thay thế mà không mất state.

## 1. Xác định ranh giới image và runtime

Image nên chứa mã nguồn, `vendor/`, asset đã build, PHP runtime và extension cần thiết. Không chứa `.env`, khóa deploy, log, cache sinh ra theo môi trường, upload của người dùng hay dữ liệu cần tồn tại qua lần thay container. Cấp cấu hình qua environment/secret manager, còn upload và dữ liệu bền vững đặt ở object storage hoặc volume được thiết kế riêng.

Multi-stage build giúp tách compiler, Node.js, Composer và header thư viện khỏi runtime cuối. Nó không tự đảm bảo image nhỏ hoặc an toàn: dependency vẫn có thể bị cài sai, base image vẫn có CVE và source vẫn có thể vô tình mang secret. Pin base image theo digest khi yêu cầu tái lập; cập nhật digest qua quy trình review và rebuild định kỳ để nhận bản vá.

## 2. Mẫu Dockerfile và những điều phải thay theo ứng dụng

Ví dụ sau minh họa ranh giới các stage; danh sách extension, package hệ điều hành, PHP version, Node version và lệnh build phải khớp lock file cùng dependency thực tế của dự án. Không dùng `...` như một lệnh Docker có thể chạy.

```dockerfile
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
RUN npm run build

FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
COPY app bootstrap config database routes resources ./
COPY artisan .
RUN composer install --no-dev --no-interaction --prefer-dist \
    --no-progress --optimize-autoloader

FROM php:8.3-fpm-alpine AS runtime
WORKDIR /var/www/html
# Cài đúng extension và thư viện runtime mà composer.lock yêu cầu.
COPY --from=vendor /app/vendor ./vendor
COPY . .
COPY --from=assets /app/public/build ./public/build
RUN chown -R www-data:www-data storage bootstrap/cache
USER www-data
CMD ["php-fpm", "-F"]
```

Đây là khung để thảo luận, không phải Dockerfile dùng nguyên trạng cho mọi Laravel project. Composer scripts có thể cần các thư mục hoặc file khác; `--no-scripts` không phải cách chữa chung vì có thể bỏ qua bước tạo package discovery cần thiết. Ngược lại, chạy script lúc build cũng không được phụ thuộc secret production hay dịch vụ đang chạy. Hãy kiểm tra output image thực tế bằng cách khởi động ứng dụng và chạy lệnh cần thiết trong môi trường không có source mount từ máy phát triển.

Khóa package manager theo lock file (`npm ci`, `composer.lock`), đồng bộ PHP extensions giữa build và runtime, và chỉ cài shared library cần lúc chạy. `.dockerignore` nên loại `.git`, `node_modules`, `vendor` từ host, `.env*`, log, cache và dữ liệu local; không loại `tests` nếu pipeline dùng chúng trong một stage kiểm tra riêng. Điều chỉnh allowlist theo repo để không vô tình bỏ file cần thiết khỏi context.

## 3. PHP-FPM, web server và quyền tiến trình

PHP-FPM xử lý PHP; thường cần reverse proxy/web server riêng để phục vụ static asset, TLS, giới hạn request body và proxy header. Tách chúng thành container riêng giúp scale và cập nhật theo vòng đời khác nhau, nhưng yêu cầu cấu hình mạng, timeout và health check nhất quán. Nếu gộp nhiều tiến trình vào một container, phải có process supervisor xử lý tín hiệu và thoát khi tiến trình thiết yếu chết.

Chạy bằng user không đặc quyền là nguyên tắc tốt, nhưng cần cấp đúng quyền ghi cho `storage` và `bootstrap/cache`; không `chmod -R 777`. Container filesystem nên read-only khi ứng dụng cho phép, với writable path được khai báo rõ. Chuyển log ra stdout/stderr; không để log trong writable layer rồi mất khi thay container. Không bake `.env` hoặc secret vào build arg/layer vì chúng có thể còn trong image history/cache.

Alpine có footprint nhỏ trong một số trường hợp, nhưng không mặc định “ít lỗ hổng” hơn: điều đó phụ thuộc package, thời điểm scan, thư viện native và khả năng tương thích extension. Chọn base image theo tương thích, quy trình vá, khả năng tái lập và kết quả quét; đo kích thước/runtime thay vì suy từ tên distro.

## 4. State, migration và nhiều replica

Container có thể bị dừng hoặc thay bất cứ lúc nào. Session/cache cần backend dùng chung phù hợp; file upload cần object storage hoặc volume có semantics đã hiểu; không dựa vào local disk của một replica. Laravel scheduler chỉ nên có một cơ chế điều phối rõ ràng; queue worker là tiến trình riêng với concurrency, memory và shutdown policy riêng.

Không chạy `artisan migrate` trong Dockerfile: build cần độc lập với môi trường production và có thể được thực hiện nhiều lần. Cũng không để mọi replica migrate trong entrypoint, vì nhiều instance khởi động cùng lúc có thể đụng DDL, lock và thứ tự rollout. Dùng một migration job được điều phối riêng, có quyền DB cần thiết và log trạng thái. `flock` chỉ bảo vệ được khi các tiến trình cùng nhìn thấy lock trên filesystem có semantics phù hợp; nó không tự tạo distributed lock. Thay đổi schema nên theo expand-contract để code cũ/mới cùng chạy trong giai đoạn rollout.

## 5. Readiness, dừng mềm và khả năng phục hồi

Health check phải kiểm tra đúng điều kiện nhận traffic, không biến lỗi dependency tạm thời thành vòng lặp restart. Cấu hình thời gian khởi động, timeout và shutdown grace period theo thời gian boot thật. Khi nhận tín hiệu dừng, PHP-FPM/proxy cần ngừng nhận request mới và hoàn tất request đang xử lý trong giới hạn orchestrator; worker cần thoát sau job hiện tại hoặc để queue driver giao lại job theo visibility timeout. Cắt container ngay có thể gây request lỗi, job chạy trùng hoặc mất trạng thái chưa commit.

Đo image pull/startup time, memory limit, CPU throttling, số kết nối DB và tỷ lệ restart dưới tải đại diện. Giới hạn tài nguyên phải tương thích với PHP-FPM children, queue concurrency và pool kết nối; tăng số replica có thể làm cạn DB dù từng container vẫn “healthy”. Image immutable giúp biết chính xác thứ gì đang chạy, còn rollout an toàn vẫn cần migration tương thích, readiness, quan sát sau deploy và một đường phục hồi đã thử.
