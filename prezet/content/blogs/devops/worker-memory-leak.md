---
title: "PHP queue worker tăng bộ nhớ: phân biệt leak với workload lớn"
excerpt: "Đo memory theo process và từng job, tìm retained reference, đặt recycle budget và phối hợp timeout, retry cùng giới hạn container."
date: 2026-04-18
category: DevOps
image: /prezet/img/ogimages/blogs-devops-worker-memory-leak.webp
tags: [devops, php, memory, performance, queue, observability]
---

Queue worker lâu sống xử lý nhiều job trong cùng process. Vì vậy trạng thái có thể tồn tại giữa các lượt xử lý, và peak của một job lớn có thể làm RSS tăng dù PHP đã giải phóng phần lớn object. Thấy memory cao sau một job không đủ kết luận có leak; cần quan sát cùng process qua workload kiểm soát và tìm xem memory có tiếp tục tăng theo số job hay ổn định ở một high-water mark.

## 1. Phân biệt metric PHP và bộ nhớ process

- `memory_get_usage(false)` gần với lượng memory đang được allocator PHP dùng cho dữ liệu sống.
- `memory_get_usage(true)` phản ánh các page PHP đã yêu cầu từ hệ thống, gồm cả vùng chưa được dùng hết.
- `memory_get_peak_usage(true)` là peak kể từ khi process bắt đầu; nó không phải peak riêng job gần nhất nếu không đo trước/sau.
- RSS từ process/container bao gồm vùng native và mapping mà metric PHP không thể hiện đầy đủ; RSS cũng không nói toàn bộ page có thể thu hồi ngay hay không.

Ghi baseline trước khi xử lý job, mức sau job và thời gian job; lấy delta cùng job type, kích thước đầu vào, số record và số lần gọi dependency. Ghi thêm PID, release, worker age, số job đã xử lý, queue, retry count và container memory limit. `memory_get_peak_usage()` tăng không giảm theo từng job, nên muốn peak theo job phải tính chênh giữa peak trước/sau hoặc chạy process cô lập cho profile. Không log payload chứa dữ liệu nhạy cảm chỉ để chẩn đoán.

## 2. Đọc hình dạng đường memory

Chạy một worker mới với job đại diện lặp lại theo cùng thứ tự. So sánh ít nhất ba hình dạng:

| Quan sát | Giả thuyết cần kiểm tra | Bước tiếp theo |
|---|---|---|
| Tăng mạnh ở job đầu rồi ổn định | Warm-up, cache hoặc allocator high-water mark | Lặp cùng workload sau warm-up; kiểm object sống và RSS/container |
| Tăng theo số job giống nhau | Retained reference, registry tích lũy hoặc leak native | Profile heap theo mốc job; giảm workload để cô lập dependency |
| Chỉ tăng với một nhóm job | Dataset lớn, query buffering, payload/response quá lớn | So sánh kích thước và đường xử lý; kiểm streaming, batch, driver |
| PHP usage ổn định nhưng RSS tăng | Native extension, driver, allocator hoặc mmap | Quan sát OS/container metric và profile theo extension |

Đây là hướng điều tra, không phải kết luận tự động. Có thể phát lại dữ liệu giả lập đã loại thông tin nhạy cảm; đảm bảo test không gửi email, thanh toán hoặc side effect production. Heap profiler và tracing có overhead, nên lấy mẫu trong môi trường giới hạn trước khi bật rộng.

## 3. Nguồn giữ bộ nhớ

Các nguyên nhân phổ biến gồm static/global collection, singleton giữ object theo job, listener/callback registry, logger context, closure nắm reference, ORM identity map hoặc collection được tích lũy, và extension/DB client giữ buffer. Một job xử lý hàng trăm nghìn dòng có thể làm tăng bộ nhớ hợp lệ nhưng vượt budget, không phải leak theo nghĩa retained state tăng vô hạn.

`unset($value)` chỉ bỏ một reference; object còn được tham chiếu ở nơi khác vẫn sống, còn allocator không bắt buộc trả page cho OS ngay. `gc_collect_cycles()` chỉ giúp với chu kỳ tham chiếu mà garbage collector xử lý được, không giải phóng object còn reachable và không chữa native allocation. Dùng cursor/streaming cũng chưa chắc dùng O(1): DB driver có thể buffer kết quả, eager-loaded relation có thể giữ đồ thị object, hoặc consumer tự tích lũy đầu ra. Đo trên đúng driver và phiên bản triển khai.

Trong Laravel, kiểm tra lifecycle của service provider, singleton và scoped binding trên worker lâu sống; xác minh framework reset state nào giữa các job và state nào do ứng dụng tự giữ. Không dựa vào giả định mỗi job là một request PHP mới. Bài [Service Container](/blogs/laravel/laravel-service-container-deep-dive) giải thích khác biệt singleton/scoped; ở đây cần kiểm nghiệm bằng hai job liên tiếp trên cùng PID.

## 4. Khoanh vùng và sửa root cause

Tạo workload cố định gồm job nhỏ, job lớn và chuỗi job lặp lại; chạy trên worker mới, giữ nguyên concurrency và giới hạn container. Đo baseline sau warm-up, delta/job, RSS, peak, số record, thời gian và downstream calls. Nếu growth tuyến tính, chia đôi phạm vi xử lý hoặc tắt lần lượt observer, listener, cache và extension để tìm nơi object còn sống. Dùng heap snapshot ở các mốc tương đương để so retained object/class; xác nhận thay đổi bằng cùng workload trước/sau.

Ưu tiên sửa nơi giữ reference, chia batch có checkpoint, giới hạn kích thước payload, bỏ collection trung gian, đóng/reset client theo hợp đồng và đặt TTL/bound cho cache. Đảm bảo retry không làm lặp side effect khi job bị dừng giữa chừng. Nếu job thực sự cần bộ nhớ cao, phân loại queue riêng, cấp budget rõ và giới hạn concurrency thay vì nâng memory toàn cụm.

## 5. Recycle worker là containment có ngân sách

`--max-jobs`, `--max-time` và `--memory` (nếu runner/framework hỗ trợ đúng semantics đó) có thể giới hạn blast radius bằng cách thay process định kỳ. Chúng không thay root-cause fix. Xác nhận process manager hoặc orchestrator thực sự khởi tạo worker mới, xử lý exit code đúng và không tạo khoảng trống tiêu thụ queue. Chạy recycle quá thường xuyên tăng cold start, mất cache nóng và có thể làm throughput giảm.

Đặt ngưỡng dựa trên p95/p99 memory/job, job cực đại, baseline sau warm-up, overhead native và container limit. Nếu một job duy nhất vượt giới hạn, recycle sau job không cứu được process khỏi OOM kill giữa chừng. Hãy phối hợp PHP memory limit, container memory, concurrency, DB connection pool, queue visibility/`retry_after`, job timeout và graceful shutdown. Thời gian queue cho phép giao lại job phải lớn hơn thời gian xử lý tối đa theo cấu hình, nếu không có thể chạy trùng khi worker cũ vẫn hoạt động.

Sau khi thay đổi, xác nhận bằng thời gian đủ dài để xử lý số job đại diện, không chỉ một lần chạy thành công: memory sau warm-up ổn định trong budget, tỷ lệ retry/failure không tăng, queue age không xấu đi và worker được recycle đúng kế hoạch. `queue:listen` có thể khởi tạo lại ứng dụng thường xuyên hơn `queue:work` nhưng có chi phí; đó là trade-off vận hành, không phải biện pháp chẩn đoán leak.
