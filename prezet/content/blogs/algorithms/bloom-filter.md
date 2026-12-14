---
title: "Bloom Filter: Giảm lookup âm tính với giới hạn xác suất rõ ràng"
excerpt: "Thiết kế membership pre-check theo false-positive budget, capacity và consistency; hiểu vì sao filter không thay thế nguồn dữ liệu chuẩn."
date: 2026-02-18
category: Algorithms
image: /prezet/img/ogimages/blogs-algorithms-bloom-filter.webp
tags: [algorithms, bloom-filter, performance, big-data]
---

Bloom Filter là cấu trúc membership probabilistic dùng bit array và k hash positions cho mỗi key. Kết quả `definitely absent` là chính xác nếu filter được cập nhật đầy đủ; `possibly present` có false positive. Nó không trả về record, không chứng minh quyền sở hữu và không thay được unique constraint.

## Chi phí và false-positive rate

Với m bit, n item kỳ vọng và k hash functions, xác suất một bit chưa được set xấp xỉ `(1 - e^(-kn/m))`. False-positive rate gần bằng `(1 - e^(-kn/m))^k`. Với n và p mục tiêu, sizing gần đúng:

```text
m ≈ -n ln(p) / (ln 2)^2
k ≈ (m/n) ln 2
```

Ví dụ p=1% cần khoảng 9.6 bits/item và k≈7 hash positions. Đây là xấp xỉ dưới giả định hash phân bố tốt; budget bộ nhớ phải tính metadata, serialization và replication. Nếu số item vượt dự kiến, false-positive rate tăng; cần capacity planning, rebuild/scale strategy và metric theo thời gian.

## Dùng như pre-filter, không làm nguồn chân lý

Với cache penetration, filter âm tính có thể tránh một lookup DB cho key không tồn tại. Dương tính phải tiếp tục lookup nguồn chuẩn. Nếu dùng Bloom result để từ chối đăng ký username, false positive sẽ chặn user hợp lệ; nếu dùng để cấp quyền, false positive là sai correctness/security.

Luồng cần bảo đảm write: DB commit thành công nhưng Bloom update thất bại sẽ tạo false negative và lọt request lookup xuống DB. Đây thường là hiệu năng degradation, không được biến thành “không tồn tại” ở nghiệp vụ. Có thể cập nhật qua outbox/CDC và chấp nhận cửa sổ nhất quán có giới hạn, hoặc xây filter từ snapshot + change stream có watermark. Khi rebuild, publish filter mới nguyên tử sau khi catch up tới watermark; không thay filter đang phục vụ bằng bản build chưa đầy đủ.

## Xóa, sửa key và biến thể

Standard Bloom Filter không hỗ trợ xóa an toàn vì nhiều key có thể share bit. Counting Bloom Filter lưu counter thay bit nhưng tốn memory hơn và counter có thể overflow; Cuckoo Filter hỗ trợ delete trong một số workload nhưng có failure mode khi insert/occupancy cao. Nếu filter chỉ dùng negative cache, TTL/rebuild có thể đủ; chọn dựa trên update/delete rate.

## Hashing, concurrency và triển khai

Thường có thể tạo k vị trí từ hai hash độc lập qua double hashing thay vì chạy k thuật toán băm đắt tiền; chất lượng hash và input encoding phải nhất quán giữa writer/reader. Chuẩn hóa key trước hash (case, Unicode, tenant namespace), không đưa raw identifier nhạy cảm vào log. Concurrent set bits cần atomic operation hoặc backend operation đảm bảo update không mất; bitwise read-modify-write không atomic có thể xóa update của writer khác.

Filter phân tán cần cùng version, sizing, seed/hash semantics và trạng thái replication. Nếu các node có filter khác generation, dương tính/âm tính có thể không nhất quán; version stamp và rollout song song giúp tránh đọc nhầm. Không chia sẻ filter qua tenant nếu key namespace có thể gây cross-tenant behavior ngoài ý muốn.

## Khi nào đáng dùng

Đo tỷ lệ miss, cost của lookup âm tính, memory budget, write rate, false-positive impact và khả năng rebuild. Nếu DB index lookup rẻ, request volume thấp hoặc filter sync phức tạp hơn chi phí query, Bloom Filter không tạo lợi ích. Kiểm với generator xác suất: insert n keys không được false-negative; truy vấn key chưa insert đo false-positive rate gần mục tiêu; thử capacity vượt ngưỡng, delete/update và rebuild trong lúc có write.
