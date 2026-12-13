---
title: "Artisan và cấu hình Laravel: Lệnh, Environment và Config Cache"
excerpt: "Dùng Artisan để quan sát và vận hành ứng dụng; phân biệt environment với config, quản lý secret và tránh lỗi khi cache cấu hình."
date: 2026-11-08
order: 4
category: Laravel
tags: [laravel, artisan, configuration, environment, cli]
---

Artisan là CLI đi cùng Laravel, dùng để tạo mã, chạy tác vụ ứng dụng và kiểm tra cấu hình. Lệnh thành công không đảm bảo ứng dụng production hoạt động đúng: cần hiểu command chạy trong environment nào, cấu hình được nạp từ đâu và tác dụng phụ của lệnh.

## Khám phá command trước khi chạy

`php artisan list` liệt kê command; `php artisan help migrate` giải thích đối số và option; `php artisan about` cho cái nhìn tổng quan về môi trường và thành phần đang bật. Khi không rõ route hay middleware nào được đăng ký, dùng `route:list -v`; với queue, kiểm tra worker và backend đang dùng.

Artisan command có thể đọc/ghi DB, xóa cache, phát file hoặc gửi side effect. Xem `--help`, xác nhận environment/connection, rồi mới chạy command có khả năng phá hủy dữ liệu. Command custom nên khai báo input rõ, validate option, trả exit code phù hợp và được gọi lại an toàn nếu pipeline có thể retry.

## Environment và config là hai lớp khác nhau

`.env` cung cấp giá trị theo môi trường chạy. Các file trong `config/` chuyển những giá trị đó thành cấu hình ứng dụng; code nên đọc qua `config('services.payment.key')`, không gọi `env()` tùy tiện ở controller hay job.

```php
// config/services.php
'payment' => [
    'base_url' => env('PAYMENT_BASE_URL', 'https://sandbox.example.test'),
    'key' => env('PAYMENT_KEY'),
],

// Application code
$key = config('services.payment.key');
```

Sau `config:cache`, Laravel nạp cache cấu hình và không đọc `.env` theo cách dev thường kỳ vọng; `env()` ngoài file config có thể không trả giá trị dự kiến. Do đó: khai báo biến trong `.env.example`, inject secret qua môi trường triển khai/secret manager, ánh xạ ở `config/`, rồi chỉ truy cập cấu hình qua `config()`.

Không commit `.env` thật, không đưa secret vào log hoặc `about` output lưu công khai. `APP_DEBUG` phải tắt ở production vì exception có thể tiết lộ cấu hình và thông tin nội bộ.

## Config cache và lifecycle deploy

`config:cache` gộp config thành artifact cache; `config:clear` xóa cache này. Nếu đổi environment variable mà process/container hoặc config cache chưa được làm mới, ứng dụng có thể tiếp tục dùng giá trị cũ. Deploy cần một thứ tự thống nhất: cung cấp secret/config, tạo cache, khởi động/reload process và kiểm tra health.

Không chạy `config:cache` trong lúc local cần thay `.env` liên tục. Với worker dài hạn, reload worker sau deploy để code và config mới được nạp. Khi chẩn đoán “local đúng, production sai”, so sánh `php artisan about`, cache state, process environment và config thực tế mà app đọc; tránh in secret ra terminal log.

## Viết command ứng dụng có thể vận hành

Command custom phù hợp tác vụ theo lô, đồng bộ dữ liệu hoặc công việc cần chạy thủ công/có lịch. Đưa orchestration vào action/service có thể tái dùng; command làm adapter CLI: parse input, gọi use case, báo tiến độ và trả status.

Với tác vụ lâu, chia batch, có checkpoint và log số bản ghi; thiết kế idempotent để chạy lại sau timeout. Không giữ toàn bộ dataset trong memory và không giả định command chỉ được thực thi một lần. Những command ghi dữ liệu production nên có `--dry-run` khi phù hợp, giới hạn phạm vi rõ ràng và xác nhận trước thao tác phá hủy.

Một command nên biến input thành một hợp đồng rõ ràng: option có kiểu/giá trị mặc định, argument bắt buộc, giới hạn batch, và exit code khác 0 khi tác vụ không hoàn tất. Đừng dùng `$this->info()` như log vận hành duy nhất; scheduler/CI có thể redirect output, nên ghi structured log với run ID khi cần điều tra. Tác vụ lớn nên lưu checkpoint (ví dụ last processed ID) để tiếp tục sau timeout. Checkpoint phải cập nhật sau side effect thành công; nếu cập nhật trước, crash có thể làm bỏ sót bản ghi.

```php
protected $signature = 'billing:reconcile {--since=} {--dry-run} {--chunk=500}';

public function handle(ReconcileBilling $reconcile): int
{
    $chunk = max(1, min((int) $this->option('chunk'), 2000));
    $result = $reconcile->run(
        since: $this->option('since'),
        chunkSize: $chunk,
        dryRun: (bool) $this->option('dry-run'),
    );

    $this->info("Checked {$result->checked}; changed {$result->changed}.");

    return self::SUCCESS;
}
```

Command chỉ nên chứa parsing/formatting CLI; use case được inject sẽ dễ gọi từ HTTP/queue và test mà không dựng Artisan. Trước khi chạy command ghi dữ liệu, hỗ trợ giới hạn theo tenant/date/ID, in kế hoạch ở dry-run và yêu cầu `--force` cho hành động phá hủy. Tránh default không giới hạn khiến một lỗi nhập option tác động toàn bộ production.

## Chẩn đoán config sai theo lớp

Khi app đọc sai endpoint, kiểm tra lần lượt: biến có được cấp trong process/container không; config key đã ánh xạ đúng file chưa; config cache có cũ không; queue worker có được reload không; URL/credentials có bị override bởi environment ở platform không. Đừng dump toàn bộ `config()` để tìm lỗi vì có thể làm lộ secret. Thay vào đó log tên cấu hình, driver và một fingerprint không thể đảo ngược nếu thực sự cần so sánh secret giữa process.

Test đơn vị/service nên đọc cấu hình qua repository hoặc `config()` và set giá trị trong test. Test deploy/runbook cần kiểm tra config đã cache và worker đã reload. `config:clear` trên production có thể làm ứng dụng nạp file/config khác dự kiến; nên coi thao tác cache là một phần release có thứ tự, không phải nút “thử xem sao”.

## Checklist ôn tập

1. Tạo config key mới theo luồng `.env.example` → `.env` của môi trường → `config/` → `config()`.
2. Giải thích vì sao `env()` trong controller có thể lỗi sau config cache.
3. Chẩn đoán một worker đang dùng config cũ sau deploy.
4. Thiết kế command backfill có dry-run, batch, checkpoint và hành vi retry an toàn.

Tham khảo: [Artisan Console](https://laravel.com/docs/13.x/artisan), [Configuration](https://laravel.com/docs/13.x/configuration), [Deployment](https://laravel.com/docs/13.x/deployment).
