---
title: "Laravel Cache trong production: freshness, invalidation và stampede"
excerpt: "Thiết kế cache-aside có key đúng phạm vi, xử lý invalidation race và stampede, đặt failure policy theo yêu cầu nhất quán."
date: 2026-04-27
category: Laravel
image: /prezet/img/ogimages/blogs-laravel-index.webp
tags: [laravel, cache, redis, consistency, performance]
---

Cache chỉ hữu ích khi kết quả có thể tính lại, chi phí tính đủ lớn và hệ thống chấp nhận một freshness contract cụ thể. “Đọc nhiều, ghi ít” là tín hiệu để đo, không phải quyết định tự động. Cache hit vẫn có chi phí serialization, network và invalidation; cache miss vẫn phải chịu chi phí gốc.

## Bắt đầu bằng cache-aside và key đầy đủ

Trong cache-aside, ứng dụng đọc cache, tính từ nguồn chuẩn khi miss, rồi lưu kết quả. Key phải chứa mọi chiều làm thay đổi representation hoặc quyền nhìn thấy dữ liệu: resource ID, tenant, locale, filter, phiên bản schema và đôi khi cả principal/permission scope. Thiếu tenant hoặc quyền có thể biến tối ưu hiệu năng thành rò rỉ dữ liệu.

```php
use Illuminate\Support\Facades\Cache;

$key = "v3:tenant:{$tenantId}:catalog:{$catalogId}:locale:{$locale}";

$cached = Cache::get($key);
if ($cached !== null) {
    return $cached['value'];
}

$value = Cache::remember($key, now()->addMinutes(5), function () use ($catalogId) {
    return ['value' => CatalogView::query()
        ->whereKey($catalogId)
        ->first(['id', 'name', 'updated_at'])
        ?->toArray()];
});

return $value['value'];
```

Ví dụ dùng wrapper để phân biệt cache miss với giá trị nghiệp vụ null. Thiết kế key theo output, không theo tên bảng; cache DTO/array có contract rõ thay vì phụ thuộc object Eloquent đã serialize. TTL năm phút là policy minh họa, không phải giá trị mặc định an toàn. Chọn TTL theo stale window chấp nhận được và có invalidation khi dữ liệu đổi.

## Invalidation là một phần của write contract

Xóa cache trước khi transaction commit có thể khiến request khác nạp dữ liệu cũ từ DB rồi ghi lại cache. Xóa sau commit giảm race này nhưng vẫn có khoảng hở giữa commit và invalidate; nếu cần đảm bảo mạnh hơn, dùng version/generation hoặc outbox để phát tín hiệu invalidation bền vững. TTL là giới hạn cuối cho entry bị bỏ sót, không đồng nghĩa dữ liệu luôn mới.

Khi một write ảnh hưởng nhiều representation, liệt kê các key liên quan và chủ sở hữu invalidation. Tagging có thể hỗ trợ nhóm key nếu cache driver đáp ứng, nhưng không xóa được câu hỏi ai cập nhật tag và thời điểm nào. Với dữ liệu có quyền truy cập, invalidate khi role/ownership thay đổi hoặc version hóa scope quyền trong key. Đừng cache quyết định authorization lâu hơn freshness contract của quyền.

## Stampede và giới hạn của lock

Nhiều request cùng miss một hot key có thể cùng tải DB và dựng cùng giá trị. Atomic lock có thể giảm công việc trùng nếu driver dùng chung giữa các app instance. Sau khi lấy lock, đọc cache lại trước khi rebuild; các caller chờ quá deadline cần hành vi fallback rõ. Lock chỉ phối hợp công việc, không thay transaction, unique constraint hay bảo đảm correctness của dữ liệu nghiệp vụ. Nếu lock hết lease trong lúc builder còn chạy, hai builder vẫn có thể cùng hoạt động.

Đối với key cực nóng, cân nhắc stale-while-revalidate: trả bản cũ trong cửa sổ được chấp nhận và chỉ một worker refresh nền. Cần tách freshness tối đa khỏi TTL lưu trữ, theo dõi tuổi entry và tránh để stale response áp dụng cho dữ liệu nhạy cảm. Cache negative result có thể giảm truy vấn lặp cho ID không tồn tại, nhưng cần sentinel/contract rõ và TTL ngắn để bản ghi vừa tạo không bị che khuất.

## Chọn hành vi khi cache lỗi

Cache không nên là nguồn chuẩn cho trạng thái thanh toán, tồn kho hoặc quyền sở hữu. Khi Redis lỗi, fallback xuống DB chỉ an toàn nếu DB còn ngân sách tải; nếu mọi request chuyển sang DB cùng lúc, cơ chế fallback có thể gây sự cố lớn hơn. Chọn fail-open/fail-closed theo endpoint, giới hạn concurrency, deadline và chế độ degraded; phát metric/log có sampling, không ghi payload nhạy cảm.

Đo hit/miss, thời gian cache, thời gian rebuild, stale age, lock wait/timeout, eviction và lỗi backend theo nhóm key. Benchmark trên workload đại diện gồm kích thước payload, độ skew/hot key, concurrency và tỷ lệ write. So end-to-end p95/p99, DB load, memory/cost và freshness; con số ops/giây đơn lẻ không chứng minh ứng dụng nhanh hơn.

Trước khi đưa một cache mới vào production, ghi rõ nguồn chuẩn, key dimensions, TTL/stale window, invalidation owner, behavior khi backend lỗi và cách xóa/đổi version. Xem thêm [cache stampede](/blogs/experience/cache-stampede) cho luồng đồng thời và [ETag](/blogs/api/api-caching-etag) khi mục tiêu là giảm bytes HTTP thay vì giảm công việc đọc DB.
