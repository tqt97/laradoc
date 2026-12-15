---
title: "External Merge Sort: sort dữ liệu lớn hơn RAM"
excerpt: "Tổ chức run generation và multi-pass merge với budget RAM, file descriptor, I/O, stable ordering và recovery khi job lỗi."
date: 2026-04-15
category: Algorithms
image: /prezet/img/ogimages/blogs-algorithms-external-sorting.webp
tags: [algorithms, sorting, big-data, performance, storage]
---

External sorting áp dụng khi dataset không thể giữ trong memory budget của process. Thuật toán không làm disk nhanh hơn; nó biến random/repeated work thành các lần đọc/ghi tuần tự, phù hợp khi storage throughput và temporary space đủ. “File 50GB trên máy 2GB RAM” cần tính buffer, runtime overhead, row width và giới hạn file descriptor, không chia chunk bằng đúng 1GB.

## Run generation

1. Đọc record tới khi memory budget an toàn đạt ngưỡng.
2. Sort run trong RAM bằng comparator đúng contract.
3. Ghi run ra temp storage theo format có thể parse, kèm key/sequence nếu cần stable ordering.
4. Lặp đến EOF; kiểm temp space và cleanup nếu job thất bại.

Chunk budget phải chừa headroom cho PHP array/object overhead, sort buffer, input/output buffer và process baseline. Serialize record có thể phình khác kích thước input; dùng streaming parser/packed representation nếu phù hợp. Nếu input có records cùng key và kết quả cần stable, gắn source sequence hoặc tie-breaker vào comparator.

## K-way merge và multi-pass

Giữ một head record từ mỗi sorted run trong min-priority queue. Pop nhỏ nhất, ghi output, đọc phần kế tiếp từ cùng run rồi đẩy vào heap. Với N records, K runs: comparison cost `O(N log K)`, heap state `O(K)` cộng buffers. K bị giới hạn bởi RAM dành cho buffers, file descriptor limit và storage concurrency. Nếu runs nhiều hơn safe fan-in, merge theo nhiều pass; mỗi pass đọc và ghi dataset, nên I/O volume chiếm phần lớn cost.

Priority queue phải là min-heap theo sort key và giữ run ID để biết file nào cần refill. Không dùng `SplPriorityQueue` mặc định rồi giả định nó pop min; PHP priority queue mặc định ưu tiên priority lớn hơn, cần comparator/priority encoding thích hợp. Nếu key có thể trùng, thêm deterministic tie-breaker.

## I/O, recovery và khi không nên dùng

Tính tổng temp bytes, số pass, read/write throughput, disk quota và chi phí encryption/compression. Ghi output vào file tạm cùng filesystem/storage lifecycle, flush/close, validate row count/checksum rồi publish atomically nếu backend hỗ trợ; không ghi đè artifact tốt trước khi job hoàn tất. Job retry cần run naming/isolation và cleanup để không trộn stale runs.

External sort hữu ích cho export/report, log pipeline hoặc merge nhiều nguồn sorted khi query/database không thể sort hiệu quả. Nếu dữ liệu đã ở relational DB, index/order by hoặc query spill-to-disk có thể tốt hơn tự kéo dữ liệu qua PHP; kiểm plan và resource limits trước. Với stream đã sorted, dùng bounded k-way merge mà không materialize toàn bộ input. Đo peak RSS, temporary storage, I/O bytes và elapsed time trên data shape đại diện.
