---
title: "PHP queue worker tăng bộ nhớ: phân biệt leak với workload lớn"
excerpt: "Chẩn đoán RSS theo job, object retention và worker lifecycle; dùng recycle limit như containment chứ không thay root cause."
date: 2026-04-18
category: DevOps
image: /prezet/img/ogimages/blogs-devops-worker-memory-leak.webp
tags: [devops, php, memory, performance, queue]
---

Worker lâu sống giữ process/framework giữa các job nên không được giải phóng toàn bộ request state như PHP-FPM request mới. RSS tăng không tự chứng minh memory leak: allocator có thể giữ page đã cấp phát, một job có thể cần dataset lớn, hoặc cache chủ động giữ object. Phân biệt bằng cách đo baseline và delta memory theo job loại/count, đồng thời quan sát `memory_get_usage(true)`, `memory_get_peak_usage(true)` và RSS của process.

## Nguồn giữ bộ nhớ thường gặp

- Static/global arrays, singleton/scoped service lưu dữ liệu theo job mà không reset.
- Listener, callback, logger context hoặc registry giữ reference tới object graph cũ.
- Hydrate collection lớn, serialize payload lớn hoặc giữ kết quả trong closure/job property.
- Native extension/driver allocation không phản ánh đầy đủ trong PHP allocator metric.

`unset()` chỉ bỏ một reference; nó không đảm bảo RSS của process giảm ngay. Chuyển sang `cursor()` cũng không chứng minh O(1) memory nếu driver buffer kết quả, relations được giữ hoặc consumer tích lũy dữ liệu.

## Điều tra theo workload

Chạy cùng loại job lặp lại trên worker cô lập, ghi memory trước/sau mỗi job và theo dõi xu hướng sau khi hoàn tất cùng một workload. So sánh job nhỏ/lớn, kiểm tra container reset và tạo profile heap khi cần. Nếu RSS chỉ tăng tới high-water mark rồi ổn định, có thể là allocator/cache; tăng tuyến tính theo số job với workload cố định gợi ý retained references nhưng vẫn cần profile để xác nhận.

## Giới hạn worker và containment

`--max-jobs`, `--max-time` hoặc `--memory` có thể recycle worker, giảm blast radius và bảo vệ host; chúng không sửa nguyên nhân. Giám sát process manager phải khởi động worker mới, graceful shutdown phải chờ job hiện tại trong giới hạn timeout và số worker phải tương thích CPU, DB connections, queue visibility timeout và downstream capacity.

Đặt giới hạn dựa trên p95/p99 memory/job và budget container, có headroom cho job cực đại. Nếu recycle quá thường xuyên, tăng cold boot và làm giảm throughput. Laravel `queue:work` giữ worker giữa các job; `queue:listen` có chi phí khởi động lại worker để cách ly state tốt hơn nhưng vẫn không thay kiểm soát process/memory ở deployment. Xác nhận semantics theo framework/version và queue driver đang chạy.
