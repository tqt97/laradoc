---
title: "Dijkstra: Shortest Path với Priority Queue và stale entry"
excerpt: "Triển khai Dijkstra cho trọng số không âm, hiểu lazy decrease-key, độ phức tạp và điều kiện khiến thuật toán không còn đúng."
date: 2026-03-18
category: Algorithms
image: /prezet/img/ogimages/blogs-algorithms-dijkstra-shortest-path.webp
tags: [algorithms, graph, dijkstra, optimization, routing]
---

Dijkstra tìm khoảng cách ngắn nhất từ một source đến các đỉnh reachable trong đồ thị có trọng số không âm. Thuật toán dựa trên invariant: khi lấy đỉnh chưa xử lý có tentative distance nhỏ nhất ra khỏi priority queue, distance của nó đã là tối ưu; trọng số âm phá vỡ lập luận này.

## Adjacency list và PHP `SplPriorityQueue`

`SplPriorityQueue` là max-heap. Để lấy distance nhỏ nhất, lưu priority `-$distance`. PHP SPL không cung cấp decrease-key tiện dụng cho một entry đã nằm trong heap; cách phổ biến là insert entry mới mỗi lần relax thành công rồi bỏ qua entry cũ khi extract.

```php
/**
 * @param array<int|string, array<int|string, int|float>> $graph
 * @return array<int|string, int|float>
 */
function dijkstra(array $graph, int|string $start): array
{
    if (!array_key_exists($start, $graph)) {
        throw new InvalidArgumentException('Start vertex is missing.');
    }

    // Validate all components, including vertices unreachable from the source.
    foreach ($graph as $edges) {
        foreach ($edges as $neighbor => $weight) {
            if (!array_key_exists($neighbor, $graph)) {
                throw new InvalidArgumentException('Every neighbor must be a graph key.');
            }
            if ((!is_int($weight) && !is_float($weight))
                || (is_float($weight) && !is_finite($weight))
                || $weight < 0) {
                throw new InvalidArgumentException('Weights must be finite non-negative numbers.');
            }
        }
    }

    $distance = array_fill_keys(array_keys($graph), INF);
    $distance[$start] = 0;

    $queue = new SplPriorityQueue();
    $queue->setExtractFlags(SplPriorityQueue::EXTR_DATA);
    $queue->insert([$start, 0], 0);

    while (!$queue->isEmpty()) {
        [$vertex, $queuedDistance] = $queue->extract();
        if ($queuedDistance > $distance[$vertex]) {
            continue; // entry cũ; đã có đường tốt hơn
        }

        foreach ($graph[$vertex] as $neighbor => $weight) {
            $candidate = $queuedDistance + $weight;
            if (is_float($candidate) && !is_finite($candidate)) {
                throw new OverflowException('Path distance is not finite.');
            }
            if ($candidate < $distance[$neighbor]) {
                $distance[$neighbor] = $candidate;
                $queue->insert([$neighbor, $candidate], -$candidate);
            }
        }
    }

    return $distance;
}
```

Graph dùng adjacency map `neighbor => weight`, có key cho mọi vertex kể cả vertex không có outgoing edge (`[]`); mỗi cặp vertex vì vậy chỉ biểu diễn một cạnh. Nếu input có cạnh song song, gộp thành cạnh có trọng số nhỏ nhất trước hoặc đổi sang list edge để giữ từng cạnh. Với đồ thị vô hướng, thêm cạnh theo cả hai chiều. `INF` chỉ ra vertex không reachable. Nếu cần đường đi, lưu `previous[$neighbor] = $vertex` khi relax và lần ngược từ destination; source bằng destination có đường rỗng. Dùng node ID có kiểu được chuẩn hóa vì PHP array có thể chuyển numeric string thành integer. Với số thực, sai số biểu diễn ảnh hưởng so sánh các đường gần bằng nhau; dùng đơn vị integer khi miền nghiệp vụ cho phép.

## Relaxation và ví dụ

Với `A → B (4)`, `A → C (1)`, `C → B (2)`, lần đầu B được đưa vào queue với 4; qua C tìm được 3 và insert B lần nữa. Entry B=4 trở thành stale, bị bỏ qua khi extract; distance đúng của B là 3.

Mỗi lần relax thành công có thể tạo một queue entry; lazy strategy có tối đa O(E+1) entry được insert. Với binary heap, thời gian là `O(V + (E+1) log(E+1))`, bộ nhớ queue/state là `O(V+E)`. Với simple graph, thường rút gọn thành `O((V+E) log V)`. Độ phức tạp cần nêu cùng cách biểu diễn graph và priority queue; không áp dụng bound của decrease-key heap cho implementation đang giữ stale entries.

## Khi nào cần thuật toán khác

- Có cạnh âm: dùng Bellman–Ford hoặc thuật toán phù hợp; nếu có chu trình âm reachable, “shortest path” hữu hạn có thể không tồn tại.
- Mọi cạnh cùng trọng số 1: BFS thường đơn giản hơn.
- Đồ thị DAG có trọng số âm nhưng không có cycle: topological relaxation có thể chạy tuyến tính O(V+E).
- Nhiều source-destination trên graph lớn: cân nhắc preprocessing, bidirectional search hoặc thuật toán theo cấu trúc/domain.

## Điều kiện kiểm chứng

Kiểm graph rỗng/start không tồn tại, source tới chính nó, đỉnh unreachable, cạnh song song theo contract biểu diễn, self-loop, weight 0, cạnh âm cả trong component unreachable và route có nhiều đường với distance khác nhau. Với mỗi cạnh `(u,v,w)`, kết quả phải thỏa `dist[v] <= dist[u] + w` khi `dist[u]` finite; đồng thời reconstruct path phải có tổng weight bằng distance. Đừng dùng “routing giữa datacenter” như ví dụ trực tiếp cho shortest path nếu chưa mô hình hóa metric, policy và cập nhật topology.
