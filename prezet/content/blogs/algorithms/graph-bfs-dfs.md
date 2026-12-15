---
title: "BFS và DFS: traversal, shortest path và cycle detection"
excerpt: "Chọn queue hay stack theo invariant của đồ thị; tính complexity theo V/E và xử lý component, cycle, path reconstruction."
date: 2026-02-18
category: Algorithms
image: /prezet/img/ogimages/blogs-algorithms-graph-bfs-dfs.webp
tags: [algorithms, graph, bfs, dfs, traversal]
---

BFS và DFS là graph traversal, không phải algorithm giải mọi bài toán đồ thị. Với adjacency list, mỗi đỉnh được enqueue/push tối đa hữu hạn lần và mỗi cạnh được xét một/hai lần: `O(V+E)` thời gian, `O(V)` state ngoài graph. Adjacency matrix thường tốn `O(V²)` memory và quét neighbors `O(V)` mỗi đỉnh.

## BFS: khoảng cách không trọng số

BFS dùng FIFO queue để duyệt theo tầng. Trong unweighted graph (hoặc mọi cạnh cùng cost), lần đầu gặp đỉnh là số cạnh ít nhất từ source. Đánh dấu visited lúc enqueue, không đợi dequeue, để tránh đưa cùng node vào queue nhiều lần.

```php
function bfs(array $graph, int $start): array
{
    $queue = new SplQueue();
    $queue->enqueue($start);
    $distance = [$start => 0];

    while (!$queue->isEmpty()) {
        $node = $queue->dequeue();
        foreach ($graph[$node] ?? [] as $next) {
            if (array_key_exists($next, $distance)) continue;
            $distance[$next] = $distance[$node] + 1;
            $queue->enqueue($next);
        }
    }
    return $distance;
}
```

Map `distance` vừa biểu diễn visited vừa cho shortest distance; để reconstruct path, lưu `parent[next] = node`. Dijkstra cần cạnh trọng số không âm; BFS không thay thế nó khi edge costs khác nhau.

## DFS: reachability và structure

DFS dùng stack/recursion để đi sâu rồi backtrack; hữu ích cho reachability, connected components, topological ordering và cycle detection. Với directed graph, cycle detection cần phân biệt node unseen/active/completed; một boolean visited không đủ để phân biệt back-edge tới ancestor với edge tới node đã hoàn tất. Recursion depth có thể O(V), nên graph sâu/không tin cậy dùng iterative stack.

Ba màu diễn đạt invariant này: `white` chưa thăm, `gray` đang nằm trên DFS path, `black` đã hoàn tất. Cạnh tới `gray` chứng minh có directed cycle; cạnh tới `black` tự nó không chứng minh cycle. Với undirected graph, bỏ cạnh quay lại parent hoặc dùng edge ID; graph có cạnh song song mà chỉ bỏ theo parent vertex có thể phân loại sai.

Traversal từ một source chỉ thăm component reachable đó. Muốn xử lý toàn graph, lặp qua mọi vertex chưa thăm và khởi chạy traversal; complexity vẫn O(V+E) nếu state dùng chung.

## Model và failure cases

Xác định directed/undirected, duplicate edge, self-loop, isolated vertex và key type. Undirected edge thường lưu hai adjacency entries. Kiểm tra start không có key, graph rỗng, cycle, disconnected components, self-loop và diamond nhiều path. Đừng dùng category tree assumption nếu data thực chất là graph có shared child/cycle. BFS friend-of-friend chỉ tạo candidate theo hop count; ranking/recommendation cần domain filters, permissions và scoring riêng.
