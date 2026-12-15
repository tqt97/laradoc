---
title: "Chọn thuật toán cho backend: từ workload tới complexity"
excerpt: "Không tối ưu theo Big-O riêng lẻ: xác định data shape, memory budget, access pattern và điểm nghẽn DB/network trước khi chọn cấu trúc."
date: 2025-04-18
category: Algorithms
image: /prezet/img/ogimages/blogs-algorithms-thuat-toan-cho-web-dev.webp
tags: [algorithms, backend, php, performance]
---

Thuật toán chỉ có ý nghĩa trong một contract: kích thước/dạng input, số lần query, yêu cầu ordering/duplicate, memory budget và latency target. `O(1)` map lookup có thể kém hơn một scan nhỏ nếu set chỉ dùng một lần; `O(n log n)` sort trong DB có index có thể tốt hơn materialize toàn bộ record về PHP. Đo bottleneck trước khi đổi cấu trúc.

## Map workload với pattern phù hợp

| Workload backend | Pattern cần xem | Điều kiện/giới hạn |
| --- | --- | --- |
| Lặp lookup membership trên tập lớn | Hash set/map | Tính chi phí dựng map, key coercion PHP và memory |
| Truy vấn prefix/autocomplete | Trie/radix tree hoặc index tìm kiếm | Ranking, update, Unicode normalization và memory per worker |
| Lấy Top-K từ stream | Min-heap kích thước K | K nhỏ hơn N; tie policy và comparator rõ |
| Đếm subarray có tổng K | Prefix sum + frequency map | Hỗ trợ số âm; map giữ tần suất prefix |
| Đoạn liên tiếp có điều kiện monotonic | Sliding window | Thường cần non-negative input để co cửa sổ an toàn |
| Sort dữ liệu vượt RAM | External merge sort | Temporary storage, số pass, I/O và recovery |
| Tìm shortest path | BFS/Dijkstra tùy trọng số | BFS chỉ đúng shortest edge-count cho graph unweighted/equal weight |

Các bài chuyên sâu có link theo từng pattern: [Hash Map và B-Tree](/blogs/algorithms/hashmap-btree-internals), [Heap và K-way merge](/blogs/algorithms/heap-priority-queue), [Top-K](/blogs/algorithms/top-k-elements-heap), [Sliding Window](/blogs/algorithms/sliding-window-pattern), [Prefix Sum](/blogs/algorithms/subarray-sum-k), [External Sorting](/blogs/algorithms/external-sorting), [Graph Traversal](/blogs/algorithms/graph-bfs-dfs) và [Dijkstra](/blogs/algorithms/dijkstra-shortest-path).

## Phân tích trước khi đổi code

1. Xác định N, số lần lặp, distribution, duplicate ratio và worst-case input có thể bị attacker kiểm soát.
2. Tách CPU, allocation/GC, DB I/O, network latency và lock contention bằng profiling/metrics.
3. Ước lượng cả time và memory; Big-O không cho biết hệ số, object overhead hoặc cache locality.
4. Xác nhận semantic: ordering ổn định, equality strict/loose, tie behavior, null/empty input và concurrent updates.
5. So với baseline bằng workload đại diện; giữ implementation đơn giản nếu improvement không vượt noise hoặc tăng rủi ro vận hành.

Complexity amortized/expected cần ghi giả định: hash map expected O(1), dynamic array resize amortized, randomized selection expected linear. Worst-case adversarial input, key collision, memory exhaustion và query plan lệch có thể làm thực tế khác xa. Với dữ liệu đã nằm trong relational DB, tận dụng index/query plan trước khi đưa hàng triệu row qua PHP chỉ để chạy một thuật toán in-memory.
